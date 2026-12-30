<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Support\BranchData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeProfileChangeController extends Controller
{
    public const FIELDS = [
        'nama' => 'Nama lengkap', 'tempat_lahir' => 'Tempat lahir', 'tanggal_lahir' => 'Tanggal lahir',
        'jenis_kelamin' => 'Jenis kelamin', 'kontak' => 'Nomor telepon', 'email' => 'Email pegawai', 'alamat' => 'Alamat',
    ];

    public function store(Request $request)
    {
        abort_unless(Schema::hasTable('employee_profile_changes'), 503, 'Fitur ini belum disiapkan.');
        $employee = $request->user()->employee;
        abort_unless($employee, 403);
        $values = $request->validate([
            'field' => ['required', Rule::in(array_keys(self::FIELDS))],
            'value' => ['present', 'nullable', 'string'],
        ]);
        $field = $values['field'];
        $rules = match ($field) {
            'nama' => ['required', 'string', 'max:255'],
            'tempat_lahir' => ['nullable', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'before_or_equal:'.$employee->tanggal_masuk->format('Y-m-d')],
            'jenis_kelamin' => ['nullable', Rule::in(['male', 'female'])],
            'kontak' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:5000'],
        };
        $data = validator(['value' => $values['value']], ['value' => $rules])->validate();
        DB::transaction(function () use ($request, $employee, $field, $data) {
            $employee = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $employee->user_id === (int) $request->user()->id, 403);
            if (DB::table('employee_profile_changes')->where('employee_id', $employee->id)->where('field', $field)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['value' => 'Perubahan untuk kolom ini masih menunggu keputusan HC.']);
            }
            $old = $employee->getRawOriginal($field);
            $new = $data['value'] ?? null;
            if ($old === $new || ($old === null && $new === '')) {
                throw ValidationException::withMessages(['value' => 'Nilai baru sama dengan data saat ini.']);
            }
            DB::table('employee_profile_changes')->insert([
                'employee_id' => $employee->id, 'user_id' => $request->user()->id, 'cabang_id' => $employee->cabang_id,
                'field' => $field, 'old_value' => $old, 'new_value' => $new === '' ? null : $new,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Perubahan diajukan dan menunggu persetujuan HC.');
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $available = Schema::hasTable('employee_profile_changes');
        $employees = null;
        $changesByEmployee = collect();
        if ($available) {
            $query = DB::table('employee_profile_changes as changes')
            ->join('pegawai', 'pegawai.id', '=', 'changes.employee_id')
            ->leftJoin('cabang', 'cabang.id', '=', 'pegawai.cabang_id')
            ->whereColumn('changes.cabang_id', 'pegawai.cabang_id')
            ->when(BranchData::id() !== null, fn ($query) => $query->where('changes.cabang_id', BranchData::id()))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('pegawai.nama', 'like', '%'.$search.'%')->orWhere('pegawai.nip', 'like', '%'.$search.'%')))
            ->when($status !== '', fn ($query) => $query->where('changes.status', $status));
            $employees = (clone $query)->select('pegawai.id as employee_id', 'pegawai.nama as employee_name', 'pegawai.nip', 'cabang.nama as branch_name')
                ->selectRaw("COUNT(*) as total_changes, SUM(CASE WHEN changes.status = 'pending' THEN 1 ELSE 0 END) as pending_count, MAX(changes.created_at) as latest_change")
                ->groupBy('pegawai.id', 'pegawai.nama', 'pegawai.nip', 'cabang.nama')
                ->orderByRaw("CASE WHEN SUM(CASE WHEN changes.status = 'pending' THEN 1 ELSE 0 END) > 0 THEN 0 ELSE 1 END")
                ->orderByDesc('latest_change')->orderBy('pegawai.id')->paginate(15)->withQueryString();
            $changesByEmployee = (clone $query)->whereIn('pegawai.id', $employees->pluck('employee_id'))
                ->select('changes.*')->orderByRaw("CASE WHEN changes.status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('changes.id')->get()->groupBy('employee_id');
        }

        return view('human-capital.profile-changes.index', compact('employees', 'changesByEmployee', 'available', 'search', 'status'));
    }

    public function review(Request $request, int $id)
    {
        abort_unless(Schema::hasTable('employee_profile_changes'), 503);
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])]]);
        DB::transaction(function () use ($request, $id, $data) {
            $change = DB::table('employee_profile_changes')->where('id', $id)->when(BranchData::id() !== null, fn ($query) => $query->where('cabang_id', BranchData::id()))->first();
            abort_unless($change && isset(self::FIELDS[$change->field]), 404);
            $employee = Employee::query()->whereKey($change->employee_id)->lockForUpdate()->firstOrFail();
            $change = DB::table('employee_profile_changes')->where('id', $id)->when(BranchData::id() !== null, fn ($query) => $query->where('cabang_id', BranchData::id()))->lockForUpdate()->first();
            abort_unless($change && $change->status === 'pending', 409, 'Pengajuan sudah diproses.');
            abort_unless((int) $employee->cabang_id === (int) $change->cabang_id, 404);
            if ($data['decision'] === 'approved') {
                if ((string) $employee->getRawOriginal($change->field) !== (string) $change->old_value || (int) $employee->user_id !== (int) $change->user_id) {
                    throw ValidationException::withMessages(['decision' => 'Data pegawai sudah berubah. Tolak pengajuan ini dan minta user mengajukan ulang.']);
                }
                if ($change->field === 'tanggal_lahir' && $change->new_value && $employee->tanggal_masuk && $change->new_value > $employee->tanggal_masuk->format('Y-m-d')) {
                    throw ValidationException::withMessages(['decision' => 'Tanggal lahir tidak boleh melewati tanggal bergabung.']);
                }
                $employee->update([$change->field => $change->new_value]);
            }
            DB::table('employee_profile_changes')->where('id', $id)->update([
                'status' => $data['decision'], 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Keputusan pengajuan berhasil disimpan.');
    }
}
