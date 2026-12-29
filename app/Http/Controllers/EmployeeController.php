<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cabang_id' => ['nullable', 'integer', Rule::exists('cabang', 'id')->whereNull('deleted_at')],
        ]);
        $search = $filters['q'] ?? '';
        $selectedBranch = $filters['cabang_id'] ?? '';
        $branches = BranchData::scope(Branch::query(), 'cabang')->orderByRaw('CASE WHEN kode = ? THEN 0 ELSE 1 END', ['0001'])->orderBy('nama')->get(['id', 'kode', 'nama']);
        $employees = Employee::query()->with(['jobPosition', 'officeBranch'])
            ->when($selectedBranch !== '', fn ($query) => $query->where('cabang_id', $selectedBranch))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nip', 'like', '%'.$search.'%')->orWhere('nama', 'like', '%'.$search.'%')
                    ->orWhereHas('officeBranch', fn ($query) => $query->where('nama', 'like', '%'.$search.'%')->orWhere('kode', 'like', '%'.$search.'%'))
                    ->orWhere(fn ($query) => $query->whereNull('cabang_id')->where('branch', 'like', '%'.$search.'%'));
            }))->orderBy('nama')->paginate(15)->withQueryString();

        return view('human-capital.employees.index', compact('employees', 'search', 'branches', 'selectedBranch'));
    }

    public function create(): View
    {
        return view('human-capital.employees.form', $this->formOptions(new Employee));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Employee::create($this->validateEmployee($request));

        return redirect()->route('human-capital.employees.show', $employee)->with('success', 'Pegawai berhasil ditambahkan.');
    }

    public function show(Employee $employee): View
    {
        $employee->load(['jobPosition', 'user', 'officeBranch']);
        $employee->loadCount('transfers');

        return view('human-capital.employees.show', compact('employee'));
    }

    public function edit(Employee $employee): View
    {
        return view('human-capital.employees.form', $this->formOptions($employee));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $employee->update($this->validateEmployee($request, $employee));

        return redirect()->route('human-capital.employees.show', $employee)->with('success', 'Pegawai berhasil diubah.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->transfers()->exists()) {
            return back()->with('error', 'Pegawai memiliki riwayat mutasi. Gunakan status Tidak Aktif agar riwayat tetap tersimpan.');
        }
        try {
            $employee->delete();
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('error', 'Pegawai tidak dapat dihapus karena masih dipakai data lain. Gunakan status Tidak Aktif.');
        }

        return redirect()->route('human-capital.employees.index')->with('success', 'Pegawai berhasil dihapus.');
    }

    private function formOptions(Employee $employee): array
    {
        $positions = JobPosition::query()->where(function ($query) use ($employee) {
            $query->where('status', 'active');
            if ($employee->jabatan_id) {
                $query->orWhere('id', $employee->jabatan_id);
            }
        })->orderBy('nama')->get(['id', 'nama', 'status', 'kategori']);
        $positionRules = $positions->mapWithKeys(fn (JobPosition $position) => [$position->id => $position->employmentRule()])->all();
        $users = BranchData::scope(User::query(), 'users')->whereNotIn('id', Employee::query()->whereNotNull('user_id')
            ->when($employee->exists, fn ($query) => $query->where('id', '!=', $employee->id))->select('user_id'))
            ->orderBy('name')->get(['id', 'name', 'username']);
        $branches = BranchData::scope(Branch::withTrashed(), 'cabang')->where(function ($query) use ($employee) {
            $query->whereNull('deleted_at');
            if ($employee->cabang_id) {
                $query->orWhere('id', $employee->cabang_id);
            }
        })->orderByRaw('CASE WHEN kode = ? THEN 0 ELSE 1 END', ['0001'])->orderBy('nama')->get(['id', 'kode', 'nama', 'deleted_at']);
        $defaultBranch = BranchData::id() ?? $branches->firstWhere('kode', '0001')?->id;

        return compact('employee', 'positions', 'users', 'positionRules', 'branches', 'defaultBranch');
    }

    public function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:100', Rule::unique('pegawai', 'nip')->ignore($employee?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('pegawai', 'user_id')->ignore($employee?->id)],
            'jabatan_id' => ['required', 'integer', Rule::exists('jabatan', 'id')->where(function ($query) use ($employee) {
                $query->where(function ($query) use ($employee) {
                    $query->where('status', 'active');
                    if ($employee?->jabatan_id) {
                        $query->orWhere('id', $employee->jabatan_id);
                    }
                });
            })],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'before_or_equal:tanggal_masuk'],
            'jenis_kelamin' => ['nullable', Rule::in(['male', 'female'])],
            'alamat' => ['nullable', 'string', 'max:5000'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'tanggal_masuk' => ['required', 'date_format:Y-m-d'],
            'salary' => ['required', 'numeric', 'min:0', 'max:999999999999999', 'decimal:0,2'],
            'tunjangan' => ['required', 'numeric', 'min:0', 'max:999999999999999', 'decimal:0,2'],
            'grade' => ['required', 'integer', 'between:1,25'],
            'cabang_id' => ['required', 'integer', Rule::exists('cabang', 'id')->where(function ($query) use ($employee) {
                $query->where(function ($query) use ($employee) {
                    $query->whereNull('deleted_at');
                    if ($employee?->cabang_id) {
                        $query->orWhere('id', $employee->cabang_id);
                    }
                });
            })],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->attributes->get('hc_all_branches')) {
            if ($employee && (int) $employee->cabang_id !== (int) $validated['cabang_id']) {
                throw ValidationException::withMessages(['cabang_id' => 'Gunakan Employment Lifecycle untuk memindahkan pegawai antar cabang.']);
            }
            if (! JobPosition::whereKey($validated['jabatan_id'])->where('cabang_id', $validated['cabang_id'])->exists()) {
                throw ValidationException::withMessages(['jabatan_id' => 'Jabatan harus berasal dari cabang pegawai.']);
            }
            if (! empty($validated['user_id']) && ! User::whereKey($validated['user_id'])->where('cabang_id', $validated['cabang_id'])->exists()) {
                throw ValidationException::withMessages(['user_id' => 'Akun harus berasal dari cabang pegawai.']);
            }
        }

        $rule = JobPosition::findOrFail($validated['jabatan_id'])->employmentRule();
        if ($rule === null) {
            throw ValidationException::withMessages(['jabatan_id' => 'Tentukan kategori jabatan di Manage Jabatan sebelum menyimpan pegawai.']);
        }

        $errors = [];
        if (! in_array((string) $validated['grade'], $rule['grades'], true)) {
            $errors['grade'] = 'Grade untuk '.$rule['label'].' harus antara '.$rule['grade_min'].' dan '.$rule['grade_max'].'.';
        }
        if (! preg_match('/^'.$rule['nip_pattern'].'$/D', $validated['nip'])) {
            $errors['nip'] = 'NIP untuk '.$rule['label'].' harus '.$rule['nip_prefix'].str_repeat('x', $rule['nip_digits']).' (contoh '.$rule['nip_example'].').';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Keep the legacy label for compatibility; the branch relation is authoritative.
        $validated['branch'] = Branch::withTrashed()->findOrFail($validated['cabang_id'])->nama;

        return $validated;
    }
}
