<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Support\MasterImport\Catalog;
use App\Support\MasterImport\Workbook;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;

class MasterImportController extends Controller
{
    public function __construct(private Catalog $catalog) {}

    private function available(Request $request): array
    {
        $available = Catalog::available($request->user());
        abort_if(!$available, 403);
        return $available;
    }

    public function index(Request $request)
    {
        $masters = $this->available($request);
        $master = $request->query('master', array_key_first($masters));
        abort_unless(is_string($master) && isset($masters[$master]), 403);
        $columns = $this->catalog->columns($master, $request->user());
        $required = match ($master) {
            'barang' => ['sku', 'nama'],
            'mobil' => ['plat_nomor'],
            'customer' => ['kode', 'nama', 'kode_group_customer'],
            'pegawai' => ['nip', 'nama', 'kode_jabatan', 'tanggal_masuk', 'salary', 'tunjangan', 'grade', 'nik', 'npwp'],
            default => ['kode', 'nama'],
        };
        return view('master-imports.index', compact('master', 'masters', 'columns', 'required'));
    }

    public function template(Request $request, string $master)
    {
        abort_unless(isset($this->available($request)[$master]), 403);
        return Workbook::download($master, $this->catalog->columns($master, $request->user()));
    }

    public function preview(Request $request, string $master)
    {
        abort_unless(isset($this->available($request)[$master]), 403);
        $request->validate(['file' => ['required', 'file', 'max:2048']]);
        $columns = $this->catalog->columns($master, $request->user());
        $rows = $errors = [];
        try {
            $rows = Workbook::read($request->file('file'), $columns);
            $seen = [];
            foreach ($rows as $number => $values) {
                try {
                    foreach ($this->catalog->uniqueColumns($master, $columns) as $column) {
                        $value = mb_strtolower($values[$column]);
                        if ($value === '') continue;
                        if (isset($seen[$column][$value])) {
                            throw ValidationException::withMessages([$column => 'Duplikat dengan baris '.$seen[$column][$value].'.']);
                        }
                        $seen[$column][$value] = $number;
                    }
                    $this->catalog->processRow($master, $values, $request->user(), false);
                } catch (ValidationException $e) {
                    $errors[$number] = $e->errors();
                }
            }
        } catch (InvalidArgumentException $e) {
            $errors[0] = ['file' => [$e->getMessage()]];
        } catch (SpreadsheetException|\ErrorException $e) {
            $errors[0] = ['file' => ['Workbook rusak atau formatnya tidak didukung.']];
        }
        $id = DB::table('master_imports')->insertGetId([
            'cabang_id' => BranchData::id(), 'user_id' => $request->user()->id, 'actor_name' => $request->user()->name,
            'master' => $master, 'filename' => Str::limit($request->file('file')->getClientOriginalName(), 200),
            'status' => $errors ? 'failed' : 'ready', 'total' => count($rows), 'inserted' => 0,
            'failed' => count(array_filter(array_keys($errors))), 'errors' => json_encode($errors, JSON_THROW_ON_ERROR),
            'pending_rows' => $errors ? null : Crypt::encryptString(json_encode($rows, JSON_THROW_ON_ERROR)),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->route('master-imports.show', $id);
    }

    private function logs(Request $request)
    {
        return DB::table('master_imports')->where('cabang_id', BranchData::id())
            ->whereIn('master', array_keys($this->available($request)));
    }

    public function history(Request $request)
    {
        $logs = $this->logs($request)->select('id', 'actor_name', 'master', 'filename', 'status', 'total', 'inserted', 'failed', 'created_at', 'updated_at')
            ->latest('id')->paginate(25);
        return view('master-imports.history', ['logs' => $logs, 'masters' => $this->available($request)]);
    }

    public function show(Request $request, int $id)
    {
        $log = $this->logs($request)->where('id', $id)->firstOrFail();
        $rows = $log->pending_rows && $log->user_id == $request->user()->id
            ? array_slice(json_decode(Crypt::decryptString($log->pending_rows), true), 0, 5, true) : [];
        return view('master-imports.show', ['log' => $log, 'rows' => $rows, 'masters' => $this->available($request)]);
    }

    public function confirm(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $log = $this->logs($request)->where('id', $id)->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
            if ($log->status !== 'ready') return;
            $rows = json_decode(Crypt::decryptString($log->pending_rows), true, flags: JSON_THROW_ON_ERROR);
            $this->catalog->columns($log->master, $request->user());
            $number = 0;
            try {
                DB::transaction(function () use ($request, $log, $rows, &$number) {
                    foreach ($rows as $number => $values) {
                        $this->catalog->processRow($log->master, $values, $request->user(), true);
                    }
                });
                $result = ['status' => 'completed', 'inserted' => count($rows)];
            } catch (ValidationException|QueryException $e) {
                $messages = $e instanceof ValidationException ? $e->errors() : ['data' => ['Data tidak dapat disimpan. Periksa kolom wajib, referensi, dan nilai yang sudah digunakan.']];
                $result = ['status' => 'failed', 'failed' => 1, 'errors' => json_encode([$number => $messages], JSON_THROW_ON_ERROR)];
            }
            $request->session()->forget('success');
            DB::table('master_imports')->where('id', $id)->update($result + ['pending_rows' => null, 'updated_at' => now()]);
        });
        return redirect()->route('master-imports.show', $id);
    }
}
