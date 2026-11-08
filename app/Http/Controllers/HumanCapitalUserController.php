<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class HumanCapitalUserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeAccess($request);
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $users = User::query()->with(['appRole', 'teams', 'ownedTeams'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))->orderBy('name')->paginate(15)->withQueryString();
        $teams = Team::query()->with('owner')->withCount('users')->orderBy('name')->paginate(15, ['*'], 'teams_page')->withQueryString();

        return view('human-capital.users.index', compact('users', 'teams', 'search'));
    }

    public function create(Request $request): View
    {
        $this->authorizeAccess($request);

        return view('human-capital.users.form', ['managedUser' => new User, 'roles' => $this->roles()]);
    }

    public function store(Request $request, CreateNewUser $creator): RedirectResponse
    {
        $this->authorizeAccess($request);
        $validated = $this->validateUser($request);
        DB::transaction(function () use ($validated, $creator) {
            $user = $creator->create($validated);
            $user->update(['role_id' => $validated['role_id']]);
        });

        return redirect()->route('human-capital.users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeAccess($request);

        return view('human-capital.users.form', ['managedUser' => $user, 'roles' => $this->roles()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAccess($request);
        $validated = $this->validateUser($request, $user);

        if ($user->is($request->user()) && (int) $validated['role_id'] !== $user->role_id) {
            return back()->withErrors(['role_id' => 'Role akun sendiri tidak dapat diubah.'])->withInput($request->except('password', 'password_confirmation'));
        }

        unset($validated['password_confirmation']);
        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        if ($validated['email'] !== $user->email) {
            $user->email_verified_at = null;
        }
        $user->fill($validated)->save();

        return redirect()->route('human-capital.users.index')->with('success', 'User berhasil diubah.');
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()?->isPowerAdmin(), 403, 'Anda tidak memiliki akses ke menu ini.');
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

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where(fn ($query) => $query
                ->where('guard_name', 'web')->whereIn('name', User::APP_ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::default(), 'confirmed'],
            'password_confirmation' => ['nullable', 'string'],
        ]);
    }
}
