<?php

namespace App\Support\MasterImport;

use App\Http\Controllers\{CarController, CustomerController, EmployeeController, GroupCustomerController, ItemController, ItemGroupController, ItemTypeController, SalesmanController, SupplierController, UnitController, WarehouseController};
use App\Models\{Branch, Employee, User, Warehouse};
use App\Support\BranchData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class Catalog
{
    private const MASTERS = [
        'barang' => ['Barang', ItemController::class, 'validateItem', 'sku nama Kdbrg barcode kode_jenis_barang kode_group_barang kode_supplier kode_gudang kode_satuan kode_satuan2 kode_satuan3 kode_satuan4 isi1 isi2 isi3 isi4 harga_beli ppn'],
        'group-barang' => ['Group Barang', ItemGroupController::class, 'validateCreation', 'kode nama kode_jenis_barang'],
        'jenis-barang' => ['Jenis Barang', ItemTypeController::class, 'validateCreation', 'kode nama'],
        'satuan' => ['Satuan Barang', UnitController::class, 'validateCreation', 'kode nama jenis_penggunaan keterangan_standar'],
        'customer' => ['Customer', CustomerController::class, 'validateCustomer', 'kode nama kode_group_customer kode_salesman owner_name alamat nik npwp kontak email'],
        'supplier' => ['Supplier', SupplierController::class, 'validateCreation', 'kode nama'],
        'mobil' => ['Mobil', CarController::class, 'validateCreation', 'plat_nomor nama kode_jenis_mobil username_driver'],
        'gudang' => ['Master Gudang', WarehouseController::class, 'validateWarehouse', 'kode nama'],
        'pegawai' => ['Master Pegawai', EmployeeController::class, 'validateEmployee', 'nip nama kode_jabatan username tempat_lahir tanggal_lahir jenis_kelamin alamat kontak email tanggal_masuk salary tunjangan grade status'],
        'salesman' => ['Salesman', SalesmanController::class, 'validateSalesman', 'kode nama username nik npwp tempat_lahir tanggal_lahir jenis_kelamin alamat kontak email area status'],
        'group-customer' => ['Group Customer', GroupCustomerController::class, 'validateCreation', 'kode nama'],
    ];

    private const REFERENCES = [
        'kode_jenis_barang' => ['jenis_barang', 'jenis_barang_id'],
        'kode_group_barang' => ['group_barang', 'group_barang_id'],
        'kode_supplier' => ['supplier', 'supplier_id'],
        'kode_gudang' => ['gudang', 'gudang_id'],
        'kode_satuan' => ['satuan', 'satuan_id'],
        'kode_satuan2' => ['satuan', 'satuan2'],
        'kode_satuan3' => ['satuan', 'satuan3'],
        'kode_satuan4' => ['satuan', 'satuan4'],
        'kode_group_customer' => ['group_customer', 'group_customer_id'],
        'kode_salesman' => ['salesman', 'salesman_id'],
        'kode_jenis_mobil' => ['jenis_mobil', 'jenis_mobil_id'],
        'kode_jabatan' => ['jabatan', 'jabatan_id'],
        'username' => ['users', 'user_id'],
        'username_driver' => ['users', 'driver_user_id'],
    ];

    public static function available(User $user): array
    {
        if ($user->usesMobileWorkspace() || !BranchData::id()) {
            return [];
        }
        $result = [];
        foreach (self::MASTERS as $key => [$label]) {
            $allowed = match ($key) {
                'gudang' => $user->can('create', Warehouse::class),
                'mobil' => $user->isAdmin() || $user->hasAppRole('operations'),
                default => $user->isAdmin(),
            };
            if ($allowed) {
                $result[$key] = $label;
            }
        }
        return $result;
    }

    private array $employeeColumns = [];
    private array $softDeletes = [];

    public function columns(string $master, User $user): array
    {
        $columns = explode(' ', self::MASTERS[$master][3]);
        if ($master === 'gudang' && $user->isPowerAdmin()) {
            $columns[] = 'kode_cabang_tambahan';
        }
        if ($master === 'pegawai') {
            $this->employeeColumns = array_map('strtolower', Schema::getColumnListing('pegawai'));
            $columns = array_merge($columns, array_intersect(['nik', 'npwp'], $this->employeeColumns));
        }
        return $columns;
    }

    public function uniqueColumns(string $master, array $columns): array
    {
        $unique = [$columns[0]];
        if ($master === 'barang') $unique[] = 'barcode';
        if (in_array($master, ['pegawai', 'salesman'], true)) $unique[] = 'username';
        return $unique;
    }

    public function processRow(string $master, array $values, User $user, bool $save): void
    {
        $data = array_filter($values, fn ($value) => $value !== '');
        foreach (array_intersect_key(self::REFERENCES, $data) as $column => [$table, $field]) {
            $query = BranchData::table($table)->where($table === 'users' ? 'username' : 'kode', $data[$column]);
            if ($this->softDeletes[$table] ??= Schema::hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
            $id = $query->value('id');
            if (!$id) {
                throw ValidationException::withMessages([$column => 'Referensi tidak ditemukan pada cabang ini.']);
            }
            unset($data[$column]);
            $data[$field] = $id;
        }
        if (isset($data['kode_cabang_tambahan'])) {
            $codes = array_unique(array_map('trim', explode('|', $data['kode_cabang_tambahan'])));
            $ids = Branch::whereIn('kode', $codes)->pluck('id');
            if (!$user->isPowerAdmin() || count($codes) !== $ids->count()) {
                throw ValidationException::withMessages(['kode_cabang_tambahan' => 'Periksa kode cabang tambahan.']);
            }
            $data['cabang_ids'] = $ids->all();
            unset($data['kode_cabang_tambahan']);
        }
        if ($master === 'pegawai') $data['cabang_id'] = BranchData::id();
        if ($master === 'salesman' && isset($data['user_id']) && BranchData::table('salesman')->whereNull('deleted_at')->where('user_id', $data['user_id'])->exists()) {
            throw ValidationException::withMessages(['username' => 'Akun sudah terhubung ke salesman.']);
        }
        $data['status'] ??= 'active';
        $row = Request::create('/', 'POST', $data);
        $row->setUserResolver(fn () => $user);
        [, $class, $method] = self::MASTERS[$master];
        $controller = app($class);
        if ($master === 'pegawai') {
            $validated = $controller->validateEmployee($row);
            $extra = [];
            foreach (['nik', 'npwp'] as $field) {
                if (in_array($field, $this->employeeColumns, true)) {
                    $extra[strtoupper($field)] = $row->validate([$field => ['required', 'string', 'max:18']])[$field];
                }
            }
            foreach (['foto_ktp', 'foto profile'] as $field) {
                if (in_array($field, $this->employeeColumns, true)) $extra[$field] = '';
            }
            if ($save) (new Employee($validated))->forceFill($extra)->save();
        } elseif ($save) {
            $controller->store($row);
        } elseif ($master === 'gudang') {
            $controller->validateWarehouse($row, $user->isPowerAdmin());
        } else {
            $controller->$method($row);
        }
    }
}
