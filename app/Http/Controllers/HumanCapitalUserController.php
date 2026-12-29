<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Team;
use App\Models\User;
use App\Support\BranchData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Jetstream\Actions\ValidateTeamDeletion;
use Laravel\Jetstream\Contracts\DeletesTeams;
use Spatie\Permission\Models\Role;

class HumanCapitalUserController extends Controller
{
    private const EMPLOYEE_USERNAME_RANGES = [
        'Power Admin' => [1, 10],
        'Admin' => [20, 29],
        'Finance' => [30, 49],
        'Operations' => [50, 69],
        'Warehouse' => [70, 79],
        'Salesman' => [80, 199],
        'User' => [200, 300],
        'Driver' => [301, 399],
        'HC' => [400, 499],
    ];

    public function index(Request $request): View
    {
        $this->authorizeAccess($request);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cabang_id' => ['nullable', 'integer', Rule::exists('cabang', 'id')->whereNull('deleted_at')],
        ]);
        $search = $filters['q'] ?? '';
        $selectedBranch = $filters['cabang_id'] ?? '';
        $branches = $this->branches();
        $users = BranchData::scope(User::query(), 'users')->with(['appRole', 'officeBranch', 'teams', 'ownedTeams'])
            ->when($selectedBranch !== '', fn ($query) => $query->where('cabang_id', $selectedBranch))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))->orderBy('name')->paginate(15)->withQueryString();
        $teams = Team::query()->with('owner')->withCount('users')->orderBy('name')->paginate(15, ['*'], 'teams_page')->withQueryString();

        return view('human-capital.users.index', compact('users', 'teams', 'search', 'branches', 'selectedBranch'));
    }

    public function create(Request $request): View
    {
        $this->authorizeAccess($request);
        $branches = $this->branches();
        $employees = Employee::query()->with('jobPosition:id,nama')->whereIn('cabang_id', $branches->modelKeys())
            ->where('status', 'active')->whereNull('user_id')->orderBy('nama')->get(['id', 'nama', 'nip', 'jabatan_id', 'cabang_id']);
        $usernamePreviews = $branches->whereIn('id', $employees->pluck('cabang_id')->unique())
            ->mapWithKeys(fn (Branch $branch) => [$branch->id => $this->availableEmployeeUsernames($branch)]);

        return view('human-capital.users.form', [
            'managedUser' => new User,
            'roles' => $this->roles(),
            'branches' => $branches,
            'employees' => $employees,
            'usernamePreviews' => $usernamePreviews,
        ]);
    }

    public function store(Request $request, CreateNewUser $creator): RedirectResponse
    {
        $this->authorizeAccess($request);
        $validated = $this->validateUser($request);
        $user = DB::transaction(function () use ($validated, $creator) {
            $employee = null;
            if (isset($validated['pegawai_id'])) {
                // Serialize username allocation for concurrent account creation in the same cabang.
                $branch = Branch::query()->lockForUpdate()->find($validated['cabang_id']);
                $employee = Employee::query()->where('cabang_id', $validated['cabang_id'])
                    ->where('status', 'active')->whereNull('user_id')->lockForUpdate()->find($validated['pegawai_id']);
                if (! $branch || ! $employee) {
                    throw ValidationException::withMessages(['pegawai_id' => 'Pegawai aktif tanpa akun harus berasal dari cabang yang sama.']);
                }

                $roleName = Role::query()->whereKey($validated['role_id'])->value('name');
                $username = $this->availableEmployeeUsernames($branch)[$roleName] ?? null;
                if ($username === null) {
                    throw ValidationException::withMessages(['role_id' => 'Tidak ada nomor username yang tersedia untuk role dan kode Uker cabang ini.']);
                }

                $validated['name'] = $employee->nama;
                $validated['username'] = $username;
            }

            $user = $creator->create($validated);
            $user->cabang_id = $validated['cabang_id'];
            $user->update(['role_id' => $validated['role_id']]);
            if ($employee) {
                $employee->user()->associate($user)->save();
            }

            return $user;
        });

        $message = isset($validated['pegawai_id']) ? 'User '.$user->username.' berhasil ditambahkan.' : 'User berhasil ditambahkan.';

        return redirect()->route('human-capital.users.index')->with('success', $message);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeAccess($request);
        $this->authorizeUserBranch($user);

        return view('human-capital.users.form', [
            'managedUser' => $user,
            'roles' => $this->roles(),
            'branches' => $this->branches($user->cabang_id),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAccess($request);
        $this->authorizeUserBranch($user);
        $validated = $this->validateUser($request, $user);

        if ($user->is($request->user()) && (int) $validated['role_id'] !== $user->role_id) {
            return back()->withErrors(['role_id' => 'Role akun sendiri tidak dapat diubah.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $user->cabang_id = $validated['cabang_id'] ?? $user->cabang_id;
        unset($validated['password_confirmation'], $validated['cabang_id']);
        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        if ($validated['email'] !== $user->email) {
            $user->email_verified_at = null;
        }
        $user->fill($validated)->save();

        return redirect()->route('human-capital.users.index')->with('success', 'User berhasil diubah.');
    }

    public function destroyTeam(Request $request, Team $team, ValidateTeamDeletion $validator, DeletesTeams $deleter): RedirectResponse
    {
        $this->authorizeAccess($request);
        $validator->validate($request->user(), $team);

        DB::transaction(fn () => $deleter->delete($team));

        return redirect()->route('human-capital.users.index')->with('success', 'Teams Group berhasil dihapus.');
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()?->isPowerAdmin(), 403, 'Anda tidak memiliki akses ke menu ini.');
    }

    private function branches(?int $currentBranchId = null): Collection
    {
        return BranchData::scope(Branch::withTrashed(), 'cabang')->where(fn ($query) => $query->whereNull('deleted_at')
            ->when($currentBranchId !== null, fn ($query) => $query->orWhere('id', $currentBranchId)))
            ->orderBy('nama')->orderBy('kode')->get(['id', 'kode', 'nama', 'deleted_at']);
    }

    private function roles(): Collection
    {
        // Sanctum changes the active guard during a request; application roles use web.
        return Role::query()->where('guard_name', 'web')
            ->whereIn('name', User::APP_ROLES)->orderBy('name')->get(['id', 'name']);
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
        if (BranchData::id() !== null && $request->missing('cabang_id')) {
            $request->merge(['cabang_id' => BranchData::id()]);
        }
        $employeeAccount = $user === null && $request->filled('pegawai_id');

        return $request->validate([
            'pegawai_id' => $user ? ['prohibited'] : ['nullable', 'integer'],
            'name' => [$employeeAccount ? 'exclude' : 'required', 'string', 'max:255'],
            'username' => [$employeeAccount ? 'exclude' : 'required', 'string', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where(fn ($query) => $query
                ->where('guard_name', 'web')->whereIn('name', User::APP_ROLES))],
            'cabang_id' => [
                ...($user ? ['sometimes'] : []),
                $user && $user->cabang_id === null ? 'nullable' : 'required',
                'integer',
                Rule::exists('cabang', 'id')->where(fn ($query) => $query->where(fn ($query) => $query
                    ->whereNull('deleted_at')->orWhere('id', $user?->cabang_id))),
            ],
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
            'password_confirmation' => ['nullable', 'string'],
        ]);
    }

    private function availableEmployeeUsernames(Branch $branch): array
    {
        $code = strtolower($branch->kode);
        if (! preg_match('/\A[a-z0-9_-]{1,47}\z/', $code)) {
            return [];
        }

        $taken = User::query()->where('username', 'like', $code.'%')->pluck('username')
            ->mapWithKeys(fn (string $username) => [strtolower($username) => true]);
        $available = [];
        foreach (self::EMPLOYEE_USERNAME_RANGES as $role => [$start, $end]) {
            for ($number = $start; $number <= $end; $number++) {
                $username = sprintf('%s%03d', $code, $number);
                if (! $taken->has($username)) {
                    $available[$role] = $username;
                    break;
                }
            }
        }

        return $available;
    }

    private function authorizeUserBranch(User $user): void
    {
        abort_if(BranchData::id() !== null && (int) $user->cabang_id !== BranchData::id(), 404);
    }
}
