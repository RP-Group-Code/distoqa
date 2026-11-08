<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '';
        $employees = Employee::query()->with('jobPosition')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nip', 'like', '%'.$search.'%')->orWhere('nama', 'like', '%'.$search.'%')
                    ->orWhere('branch', 'like', '%'.$search.'%');
            }))->orderBy('nama')->paginate(15)->withQueryString();

        return view('human-capital.employees.index', compact('employees', 'search'));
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
        $employee->load(['jobPosition', 'user']);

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
        $employee->delete();

        return redirect()->route('human-capital.employees.index')->with('success', 'Pegawai berhasil dihapus.');
    }

    private function formOptions(Employee $employee): array
    {
        $positions = JobPosition::query()->where(function ($query) use ($employee) {
            $query->where('status', 'active');
            if ($employee->jabatan_id) {
                $query->orWhere('id', $employee->jabatan_id);
            }
        })->orderBy('nama')->get(['id', 'nama', 'status']);
        $users = User::query()->whereNotIn('id', Employee::query()->whereNotNull('user_id')
            ->when($employee->exists, fn ($query) => $query->where('id', '!=', $employee->id))->select('user_id'))
            ->orderBy('name')->get(['id', 'name', 'username']);

        return compact('employee', 'positions', 'users');
    }

    private function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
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
            'grade' => ['nullable', 'string', 'max:100'],
            'branch' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
