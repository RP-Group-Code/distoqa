<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\JobPosition;
use App\Support\BranchData;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeTransferController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
        ]);
        $search = $filters['q'] ?? '';
        $employeeFilter = $filters['pegawai_id'] ?? null;
        $transfers = EmployeeTransfer::query()->when(BranchData::id() !== null, fn ($query) => $query
            ->where(fn ($query) => $query->where('cabang_asal_id', BranchData::id())->orWhere('cabang_tujuan_id', BranchData::id())))
            ->when($employeeFilter, fn ($query) => $query->where('pegawai_id', $employeeFilter))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('nama_pegawai', 'like', '%'.$search.'%')->orWhere('nip_lama', 'like', '%'.$search.'%')->orWhere('nip_baru', 'like', '%'.$search.'%');
            }))->latest('id')->paginate(15)->withQueryString();

        return view('human-capital.transfers.index', compact('transfers', 'search', 'employeeFilter'));
    }

    public function create(): View
    {
        $employees = Employee::where('status', 'active')->orderBy('nama')->get(['id', 'nama', 'nip']);
        $branches = Branch::orderBy('nama')->get(['id', 'kode', 'nama']);

        return view('human-capital.transfers.create', compact('employees', 'branches'));
    }

    public function options(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'jenis' => ['required', Rule::in(['rotasi', 'vertikal'])],
            'arah' => ['nullable', Rule::in(['naik', 'turun'])],
            'grade_tujuan' => ['nullable', 'integer', 'between:1,25'],
            'cabang_tujuan_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! Branch::whereKey($value)->exists()) $fail('Cabang tujuan tidak tersedia.');
            }],
        ]);
        $employee = Employee::with(['jobPosition', 'officeBranch'])->findOrFail($validated['pegawai_id']);
        $this->validateSource($employee);
        $destination = $validated['cabang_tujuan_id'] ?? null;
        if ($destination !== null && (int) $destination === (int) $employee->cabang_id) {
            throw ValidationException::withMessages(['cabang_tujuan_id' => 'Pilih cabang aktif yang berbeda dari cabang asal.']);
        }
        $positions = BranchData::id() === null && ! $request->attributes->get('hc_all_branches')
            ? JobPosition::where('status', 'active')->orderBy('nama')->get()
            : JobPosition::withoutGlobalScope('workspace_branch')->where('cabang_id', $destination)->where('status', 'active')->orderBy('nama')->get();
        $options = EmployeeTransfer::destinationOptions($employee, $positions, $validated['jenis'], $validated['arah'] ?? null);
        $grade = $validated['jenis'] === 'rotasi' ? (int) $employee->grade : ($validated['grade_tujuan'] ?? null);
        if (! isset($options[$grade ?? 0])) {
            $grade = null;
        }

        return response()->json([
            'source' => [
                'nama' => $employee->nama, 'nip' => $employee->nip, 'grade' => $employee->grade,
                'jabatan' => $employee->jobPosition->nama, 'kategori' => $employee->jobPosition->kategori,
                'cabang_id' => (string) $employee->cabang_id, 'cabang' => $employee->officeBranch->nama,
            ],
            'snapshot' => EmployeeTransfer::sourceState($employee),
            'grades' => array_map('strval', array_keys($options)),
            'selected_grade' => $grade === null ? '' : (string) $grade,
            'positions' => collect($options[$grade ?? 0] ?? [])->map(fn ($position) => [
                'id' => (string) $position->id, 'nama' => $position->nama, 'kategori' => $position->kategori,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'jenis' => ['required', Rule::in(['rotasi', 'vertikal'])],
            'arah' => ['nullable', 'required_if:jenis,vertikal', Rule::in(['naik', 'turun'])],
            'cabang_tujuan_id' => ['required', 'integer', function ($attribute, $value, $fail) {
                if (! Branch::whereKey($value)->exists()) $fail('Cabang tujuan tidak tersedia.');
            }],
            'jabatan_tujuan_id' => ['required', 'integer'],
            'grade_tujuan' => ['required', 'integer', 'between:1,25'],
            'snapshot' => ['required', 'string', 'size:64'],
            'alasan' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $transfer = DB::transaction(function () use ($request, $validated) {
                // Serialize transfer NIP allocation across all destination categories.
                $positions = JobPosition::withoutGlobalScope('workspace_branch')->orderBy('id')->lockForUpdate()->get();
                $employee = Employee::lockForUpdate()->findOrFail($validated['pegawai_id']);
                $employee->setRelation('jobPosition', $positions->firstWhere('id', $employee->jabatan_id));
                $employee->load('officeBranch');
                $this->validateSource($employee);
                if (! hash_equals(EmployeeTransfer::sourceState($employee), $validated['snapshot'])) {
                    throw ValidationException::withMessages(['pegawai_id' => 'Data pegawai sudah berubah. Pilih ulang pegawai sebelum menyimpan mutasi.']);
                }
                $branch = Branch::lockForUpdate()->find($validated['cabang_tujuan_id']);
                if (! $branch || $branch->id === $employee->cabang_id) {
                    throw ValidationException::withMessages(['cabang_tujuan_id' => 'Pilih cabang aktif yang berbeda dari cabang asal.']);
                }
                $account = $employee->user_id ? DB::table('users')->where('id', $employee->user_id)->lockForUpdate()->first() : null;
                if ($employee->user_id && (! $account || (int) $account->cabang_id !== (int) $employee->cabang_id)) {
                    throw ValidationException::withMessages(['pegawai_id' => 'Cabang akun login berbeda dari cabang pegawai. Perbaiki data akun sebelum mutasi.']);
                }
                $direction = $validated['jenis'] === 'vertikal' ? $validated['arah'] : null;
                $destinationPositions = BranchData::id() === null && ! $request->attributes->get('hc_all_branches') ? $positions : $positions->where('cabang_id', $branch->id);
                $options = EmployeeTransfer::destinationOptions($employee, $destinationPositions, $validated['jenis'], $direction);
                $target = collect($options[(int) $validated['grade_tujuan']] ?? [])->firstWhere('id', (int) $validated['jabatan_tujuan_id']);
                if (! $target) {
                    throw ValidationException::withMessages(['jabatan_tujuan_id' => 'Jabatan dan grade tujuan tidak sesuai jenis, arah, atau jenjang mutasi.']);
                }
                $newNip = $target->kategori === $employee->jobPosition->kategori ? $employee->nip : EmployeeTransfer::nextNip($target);
                $transfer = EmployeeTransfer::create([
                    'pegawai_id' => $employee->id, 'nama_pegawai' => $employee->nama,
                    'jenis' => $validated['jenis'], 'arah' => $direction,
                    'cabang_asal_id' => $employee->cabang_id, 'cabang_tujuan_id' => $branch->id,
                    'cabang_asal_nama' => $employee->officeBranch->nama, 'cabang_tujuan_nama' => $branch->nama,
                    'jabatan_asal_id' => $employee->jabatan_id, 'jabatan_tujuan_id' => $target->id,
                    'jabatan_asal_nama' => $employee->jobPosition->nama, 'jabatan_tujuan_nama' => $target->nama,
                    'kategori_asal' => $employee->jobPosition->kategori, 'kategori_tujuan' => $target->kategori,
                    'grade_asal' => (int) $employee->grade, 'grade_tujuan' => (int) $validated['grade_tujuan'],
                    'nip_lama' => $employee->nip, 'nip_baru' => $newNip, 'alasan' => $validated['alasan'],
                    'diproses_oleh' => $request->user()->id, 'nama_pemroses' => $request->user()->name,
                ]);
                $request->attributes->set('employee_transfer_record', $employee);
                try {
                    $employee->update([
                        'nip' => $newNip, 'cabang_id' => $branch->id, 'branch' => $branch->nama,
                        'jabatan_id' => $target->id, 'grade' => (string) $validated['grade_tujuan'],
                    ]);
                } finally {
                    $request->attributes->remove('employee_transfer_record');
                }
                if ($account) {
                    DB::table('users')->where('id', $account->id)->update(['cabang_id' => $branch->id, 'updated_at' => now()]);
                }

                return $transfer;
            }, 3);
        } catch (QueryException $exception) {
            if (str_contains($exception->getMessage(), 'pegawai_nip_unique') || str_contains($exception->getMessage(), 'UNIQUE constraint failed: pegawai.nip')) {
                throw ValidationException::withMessages(['pegawai_id' => 'Nomor pegawai sedang dipakai proses lain. Muat ulang pilihan dan coba kembali.']);
            }

            throw $exception;
        }

        return redirect()->route('human-capital.transfers.index')->with('success', 'Mutasi '.$transfer->nama_pegawai.' berhasil diproses. Gaji dan tunjangan tetap.');
    }

    private function validateSource(Employee $employee): void
    {
        $rule = $employee->jobPosition?->employmentRule();
        if ($employee->status !== 'active' || ! $employee->officeBranch || ! $rule
            || ! in_array((string) $employee->grade, $rule['grades'], true)) {
            throw ValidationException::withMessages(['pegawai_id' => 'Pegawai harus aktif dan memiliki cabang, kategori jabatan, serta grade yang sesuai. Lengkapi di Manage Pegawai.']);
        }
    }
}
