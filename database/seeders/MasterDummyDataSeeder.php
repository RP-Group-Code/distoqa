<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterDummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $this->upsertByCode('jenis_barang', [
            ['kode' => 'MKN', 'nama' => 'Makanan'],
            ['kode' => 'MNM', 'nama' => 'Minuman'],
            ['kode' => 'PRD-SGR', 'nama' => 'Produk Segar'],
            ['kode' => 'PRWT-RMH', 'nama' => 'Perawatan Rumah'],
            ['kode' => 'PRWT-PRB', 'nama' => 'Perawatan Pribadi'],
        ], $now);

        $jenisMap = DB::table('jenis_barang')
            ->whereIn('kode', ['MKN', 'MNM', 'PRD-SGR', 'PRWT-RMH', 'PRWT-PRB'])
            ->pluck('id', 'kode');

        $this->upsertByCode('group_barang', [
            ['kode' => 'SNACK', 'nama' => 'Snack', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'MIE', 'nama' => 'Mie Instan', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'BISKUIT', 'nama' => 'Biskuit', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'TEH', 'nama' => 'Teh Kemasan', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'AIR', 'nama' => 'Air Mineral', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'SUSU', 'nama' => 'Susu', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'SAYUR', 'nama' => 'Sayur', 'jenis_barang_id' => $jenisMap['PRD-SGR'] ?? null],
            ['kode' => 'BUAH', 'nama' => 'Buah', 'jenis_barang_id' => $jenisMap['PRD-SGR'] ?? null],
            ['kode' => 'DETERJEN', 'nama' => 'Deterjen', 'jenis_barang_id' => $jenisMap['PRWT-RMH'] ?? null],
            ['kode' => 'SABUN', 'nama' => 'Sabun', 'jenis_barang_id' => $jenisMap['PRWT-PRB'] ?? null],
        ], $now);

        $this->upsertByCode('satuan', [
            ['kode' => 'PCS', 'nama' => 'Pieces'],
            ['kode' => 'PACK', 'nama' => 'Pack'],
            ['kode' => 'DUS', 'nama' => 'Dus'],
            ['kode' => 'KRT', 'nama' => 'Karton'],
            ['kode' => 'BOTOL', 'nama' => 'Botol'],
            ['kode' => 'KALENG', 'nama' => 'Kaleng'],
            ['kode' => 'KG', 'nama' => 'Kilogram'],
            ['kode' => 'GR', 'nama' => 'Gram'],
            ['kode' => 'LTR', 'nama' => 'Liter'],
            ['kode' => 'SACHET', 'nama' => 'Sachet'],
        ], $now);

        $this->upsertByCode('supplier', [
            ['kode' => 'SUP-MKN-01', 'nama' => 'PT Pangan Nusantara'],
            ['kode' => 'SUP-MKN-02', 'nama' => 'CV Rasa Makmur'],
            ['kode' => 'SUP-MNM-01', 'nama' => 'CV Segar Sentosa'],
            ['kode' => 'SUP-SGR-01', 'nama' => 'UD Tani Sejahtera'],
            ['kode' => 'SUP-RMH-01', 'nama' => 'PT Bersih Prima'],
            ['kode' => 'SUP-PRB-01', 'nama' => 'PT Sehat Wangi'],
        ], $now);

        $this->upsertByCode('group_customer', [
            ['kode' => 'MT', 'nama' => 'Modern Trade'],
            ['kode' => 'GT', 'nama' => 'General Trade'],
            ['kode' => 'DT', 'nama' => 'Dinas Trade'],
            ['kode' => 'RT', 'nama' => 'Retail Trade'],
        ], $now);

        $branchId = DB::table('cabang')->orderBy('id')->value('id');

        $this->upsertByCode('gudang', [
            ['kode' => 'GDG-RTR', 'nama' => 'Gudang Retur', 'cabang_id' => $branchId],
            ['kode' => 'GDG-GS', 'nama' => 'Gudang Good Stok', 'cabang_id' => $branchId],
            ['kode' => 'GDG-BS', 'nama' => 'Gudang Bad Stok', 'cabang_id' => $branchId],
            ['kode' => 'GDG-M01', 'nama' => 'Gudang Master 1', 'cabang_id' => $branchId],
            ['kode' => 'GDG-M02', 'nama' => 'Gudang Master 2', 'cabang_id' => $branchId],
            ['kode' => 'GDG-LD1', 'nama' => 'Gudang Loading 1', 'cabang_id' => $branchId],
            ['kode' => 'GDG-LD2', 'nama' => 'Gudang Loading 2', 'cabang_id' => $branchId],
            ['kode' => 'GDG-LD3', 'nama' => 'Gudang Loading 3', 'cabang_id' => $branchId],
            ['kode' => 'GDG-PDG', 'nama' => 'Gudang Pending', 'cabang_id' => $branchId],
        ], $now);

        $this->upsertByCode('jenis_mobil', [
            ['kode' => 'BOX-S', 'nama' => 'Box Kecil'],
            ['kode' => 'BOX-M', 'nama' => 'Box Medium'],
            ['kode' => 'BOX-L', 'nama' => 'Box Besar'],
            ['kode' => 'PICKUP', 'nama' => 'Pickup'],
            ['kode' => 'VAN', 'nama' => 'Van'],
        ], $now);

        $carTypeMap = DB::table('jenis_mobil')
            ->whereIn('kode', ['BOX-S', 'BOX-M', 'BOX-L', 'PICKUP', 'VAN'])
            ->pluck('id', 'kode');

        $this->upsertCars([
            ['plat_nomor' => 'B 9001 DQA', 'nama' => 'Armada Box Kecil 01', 'jenis_mobil_id' => $carTypeMap['BOX-S'] ?? null],
            ['plat_nomor' => 'B 9002 DQA', 'nama' => 'Armada Box Medium 01', 'jenis_mobil_id' => $carTypeMap['BOX-M'] ?? null],
            ['plat_nomor' => 'B 9003 DQA', 'nama' => 'Armada Box Besar 01', 'jenis_mobil_id' => $carTypeMap['BOX-L'] ?? null],
            ['plat_nomor' => 'B 9004 DQA', 'nama' => 'Armada Pickup 01', 'jenis_mobil_id' => $carTypeMap['PICKUP'] ?? null],
            ['plat_nomor' => 'B 9005 DQA', 'nama' => 'Armada Van 01', 'jenis_mobil_id' => $carTypeMap['VAN'] ?? null],
        ], $now);

        $groupMap = DB::table('group_barang')->pluck('id', 'kode');
        $groupCustomerMap = DB::table('group_customer')->pluck('id', 'kode');
        $unitMap = DB::table('satuan')->pluck('id', 'kode');
        $supplierMap = DB::table('supplier')->pluck('id', 'kode');
        $warehouseId = DB::table('gudang')->where('kode', 'GDG-M01')->value('id')
            ?: DB::table('gudang')->orderBy('id')->value('id');
        $userId = DB::table('users')->where('username', 'adminit')->value('id')
            ?: DB::table('users')->orderBy('id')->value('id');
        $salesmanMap = $this->upsertSalesmanUsersAndProfiles($now);

        $this->upsertItems([
            [
                'Kdbrg' => 'BRG-DMY-001',
                'sku' => 'SNACK-KENTANG-50',
                'barcode' => '8997001000001',
                'nama' => 'Keripik Kentang Original 50gr',
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['SNACK'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => $unitMap['KRT'] ?? null,
                'isi1' => 1,
                'isi2' => 12,
                'isi3' => 48,
                'isi4' => 480,
                'harga_beli' => 4500,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MKN-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-002',
                'sku' => 'MIE-KUAH-AYAM-75',
                'barcode' => '8997001000002',
                'nama' => 'Mie Kuah Ayam Bawang 75gr',
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['MIE'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 5,
                'isi3' => 40,
                'isi4' => 0,
                'harga_beli' => 2300,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MKN-02'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-003',
                'sku' => 'TEH-MELATI-350',
                'barcode' => '8997001000003',
                'nama' => 'Teh Melati Botol 350ml',
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['TEH'] ?? null,
                'satuan_id' => $unitMap['BOTOL'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli' => 3800,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-004',
                'sku' => 'AIR-GALON-19L',
                'barcode' => '8997001000004',
                'nama' => 'Air Mineral Galon 19L',
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['AIR'] ?? null,
                'satuan_id' => $unitMap['BOTOL'] ?? null,
                'satuan2' => $unitMap['DUS'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 1,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli' => 14500,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-005',
                'sku' => 'SUSU-UHT-COKLAT-200',
                'barcode' => '8997001000005',
                'nama' => 'Susu UHT Coklat 200ml',
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['SUSU'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 4,
                'isi3' => 48,
                'isi4' => 0,
                'harga_beli' => 5200,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-006',
                'sku' => 'DETERJEN-BUBUK-800',
                'barcode' => '8997001000006',
                'nama' => 'Deterjen Bubuk 800gr',
                'jenis_barang_id' => $jenisMap['PRWT-RMH'] ?? null,
                'group_barang_id' => $groupMap['DETERJEN'] ?? null,
                'satuan_id' => $unitMap['PACK'] ?? null,
                'satuan2' => $unitMap['DUS'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 12,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli' => 18500,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-RMH-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
            [
                'Kdbrg' => 'BRG-DMY-007',
                'sku' => 'SABUN-MANDI-75',
                'barcode' => '8997001000007',
                'nama' => 'Sabun Mandi 75gr',
                'jenis_barang_id' => $jenisMap['PRWT-PRB'] ?? null,
                'group_barang_id' => $groupMap['SABUN'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 72,
                'isi4' => 0,
                'harga_beli' => 3200,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-PRB-01'] ?? null,
                'gudang_id' => $warehouseId,
                'kdUser' => $userId,
            ],
        ], $now);

        $this->upsertCustomers($groupCustomerMap->all(), $salesmanMap, $now);
        $this->upsertSalesPrices($groupCustomerMap->all(), $now);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function upsertByCode(string $table, array $rows, \Illuminate\Support\Carbon $now): void
    {
        foreach ($rows as $row) {
            DB::table($table)->updateOrInsert(
                ['kode' => $row['kode']],
                array_merge($row, [
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function upsertCars(array $rows, \Illuminate\Support\Carbon $now): void
    {
        foreach ($rows as $row) {
            DB::table('mobil')->updateOrInsert(
                ['plat_nomor' => $row['plat_nomor']],
                array_merge($row, [
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function upsertItems(array $rows, \Illuminate\Support\Carbon $now): void
    {
        foreach ($rows as $row) {
            DB::table('barang')->updateOrInsert(
                ['sku' => $row['sku']],
                array_merge($row, [
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );
        }
    }

    /**
     * @param array<string, int> $groupCustomerMap
     * @return array<string, int>
     */
    private function upsertSalesmanUsersAndProfiles(\Illuminate\Support\Carbon $now): array
    {
        $roleId = DB::table('roles')
            ->whereRaw('LOWER(name) = ?', ['salesman'])
            ->value('id');

        $salesmen = [
            ['kode' => 'SLM-001', 'nama' => 'Andi Pratama', 'gender' => 'male', 'area' => 'Jakarta Pusat', 'city' => 'Jakarta'],
            ['kode' => 'SLM-002', 'nama' => 'Budi Santoso', 'gender' => 'male', 'area' => 'Jakarta Barat', 'city' => 'Jakarta'],
            ['kode' => 'SLM-003', 'nama' => 'Citra Lestari', 'gender' => 'female', 'area' => 'Jakarta Selatan', 'city' => 'Jakarta'],
            ['kode' => 'SLM-004', 'nama' => 'Dewi Anggraini', 'gender' => 'female', 'area' => 'Jakarta Timur', 'city' => 'Jakarta'],
            ['kode' => 'SLM-005', 'nama' => 'Eko Firmansyah', 'gender' => 'male', 'area' => 'Bekasi', 'city' => 'Bekasi'],
            ['kode' => 'SLM-006', 'nama' => 'Fajar Nugroho', 'gender' => 'male', 'area' => 'Tangerang', 'city' => 'Tangerang'],
            ['kode' => 'SLM-007', 'nama' => 'Gita Permata', 'gender' => 'female', 'area' => 'Depok', 'city' => 'Depok'],
            ['kode' => 'SLM-008', 'nama' => 'Hendra Wijaya', 'gender' => 'male', 'area' => 'Bogor', 'city' => 'Bogor'],
            ['kode' => 'SLM-009', 'nama' => 'Intan Maharani', 'gender' => 'female', 'area' => 'Karawang', 'city' => 'Karawang'],
            ['kode' => 'SLM-010', 'nama' => 'Joko Saputra', 'gender' => 'male', 'area' => 'Cikarang', 'city' => 'Bekasi'],
        ];

        $salesmanIdsByCode = [];

        foreach ($salesmen as $index => $salesman) {
            $number = $index + 1;
            $username = sprintf('salesman%02d', $number);
            $email = sprintf('%s@distoqa.local', $username);

            DB::table('users')->updateOrInsert(
                ['username' => $username],
                [
                    'name' => $salesman['nama'],
                    'email' => $email,
                    'role_id' => $roleId,
                    'password' => Hash::make('Salesman1'),
                    'email_verified_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $userId = DB::table('users')->where('username', $username)->value('id');

            if ($userId) {
                $teamId = DB::table('teams')
                    ->where('user_id', $userId)
                    ->where('personal_team', true)
                    ->value('id');

                if (! $teamId) {
                    $teamId = DB::table('teams')->insertGetId([
                        'user_id' => $userId,
                        'name' => explode(' ', $salesman['nama'], 2)[0]."'s Team",
                        'personal_team' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('users')
                    ->where('id', $userId)
                    ->whereNull('current_team_id')
                    ->update(['current_team_id' => $teamId, 'updated_at' => $now]);
            }

            DB::table('salesman')->updateOrInsert(
                ['kode' => $salesman['kode']],
                [
                    'user_id' => $userId,
                    'nama' => $salesman['nama'],
                    'nik' => sprintf('3175%012d', 20000000 + $number),
                    'npwp' => sprintf('09.%03d.%03d.0-%03d.000', 700 + $number, 100 + $number, 10 + $number),
                    'tempat_lahir' => $salesman['city'],
                    'tanggal_lahir' => now()->subYears(25 + $index)->subMonths($index)->toDateString(),
                    'jenis_kelamin' => $salesman['gender'],
                    'alamat' => sprintf('Jl. Salesman %02d No. %d, %s', $number, 10 + $number, $salesman['city']),
                    'kontak' => sprintf('0812%08d', 45000000 + $number),
                    'email' => $email,
                    'foto_ktp' => null,
                    'foto_profile' => null,
                    'area' => $salesman['area'],
                    'status' => 'active',
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $salesmanId = DB::table('salesman')->where('kode', $salesman['kode'])->value('id');
            if ($salesmanId) {
                $salesmanIdsByCode[$salesman['kode']] = (int) $salesmanId;
            }
        }

        return $salesmanIdsByCode;
    }

    /**
     * @param array<string, int> $groupCustomerMap
     * @param array<string, int> $salesmanMap
     */
    private function upsertCustomers(array $groupCustomerMap, array $salesmanMap, \Illuminate\Support\Carbon $now): void
    {
        $customersByGroup = [
            'MT' => [
                'Hypermart Central Plaza',
                'FreshMart Urban Store',
                'Mega Retail Nusantara',
                'Modern Grocer Kota Baru',
                'Prime Supermarket Selatan',
                'Daily Market Mall Raya',
                'City Mart Grand Avenue',
                'FoodHall Metro Point',
                'Family Market Center',
                'Urban Basket Indonesia',
            ],
            'GT' => [
                'Toko Sumber Rejeki',
                'Toko Maju Jaya',
                'Grosir Berkah Abadi',
                'Toko Sinar Makmur',
                'UD Lancar Sentosa',
                'Warung Sejahtera',
                'Toko Amanah Jaya',
                'Grosir Nusantara Indah',
                'Toko Pelita Baru',
                'UD Karya Bersama',
            ],
            'DT' => [
                'Koperasi Dinas Sehat',
                'Kantin Dinas Kota',
                'Koperasi Pegawai Mandiri',
                'Dinas Supply Center',
                'Koperasi Bhakti Karya',
                'Kantin Pelayanan Publik',
                'Unit Belanja Dinas Utama',
                'Koperasi Nusa Bakti',
                'Dinas Mart Sejahtera',
                'Koperasi Sentra Layanan',
            ],
            'RT' => [
                'Retail Toko Rina',
                'Retail Toko Budi',
                'Retail Toko Sari',
                'Minimarket Harapan',
                'Retail Toko Jaya',
                'Kios Mawar Indah',
                'Retail Toko Melati',
                'Minimarket Sentosa',
                'Kios Sumber Segar',
                'Retail Toko Keluarga',
            ],
        ];

        $salesmanIds = array_values($salesmanMap);
        $customerIndex = 0;

        foreach ($customersByGroup as $groupCode => $names) {
            $groupCustomerId = $groupCustomerMap[$groupCode] ?? null;

            if (! $groupCustomerId) {
                continue;
            }

            foreach ($names as $index => $name) {
                $sequence = $index + 1;
                $customerIndex++;
                $code = sprintf('CUS-%s-%03d', $groupCode, $sequence);
                $salesmanId = $salesmanIds === [] ? null : $salesmanIds[($customerIndex - 1) % count($salesmanIds)];
                $city = match ($groupCode) {
                    'MT' => 'Jakarta',
                    'GT' => 'Bekasi',
                    'DT' => 'Tangerang',
                    default => 'Depok',
                };

                DB::table('customer')->updateOrInsert(
                    ['kode' => $code],
                    [
                        'group_customer_id' => $groupCustomerId,
                        'salesman_id' => $salesmanId,
                        'nama' => $name,
                        'owner_name' => sprintf('%s Owner %02d', $groupCode, $sequence),
                        'alamat' => sprintf('Jl. Customer %s No. %d, %s', $groupCode, 20 + $sequence, $city),
                        'nik' => sprintf('3276%012d', 30000000 + $customerIndex),
                        'npwp' => sprintf('08.%03d.%03d.0-%03d.000', 500 + $customerIndex, 200 + $sequence, 20 + $sequence),
                        'kontak' => sprintf('0821%08d', 55000000 + $customerIndex),
                        'email' => strtolower(str_replace('-', '.', $code)).'@customer.distoqa.local',
                        'foto_ktp' => null,
                        'foto_tempat' => null,
                        'status' => 'active',
                        'deleted_at' => null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    /**
     * @param array<string, int> $groupCustomerMap
     */
    private function upsertSalesPrices(array $groupCustomerMap, \Illuminate\Support\Carbon $now): void
    {
        $priceMatrix = [
            'SNACK-KENTANG-50' => ['MT' => 5800, 'GT' => 6000, 'DT' => 6200, 'RT' => 6500],
            'MIE-KUAH-AYAM-75' => ['MT' => 3100, 'GT' => 3300, 'DT' => 3400, 'RT' => 3600],
            'TEH-MELATI-350' => ['MT' => 4900, 'GT' => 5200, 'DT' => 5400, 'RT' => 5700],
            'AIR-GALON-19L' => ['MT' => 18500, 'GT' => 19500, 'DT' => 20500, 'RT' => 21500],
            'SUSU-UHT-COKLAT-200' => ['MT' => 6700, 'GT' => 7000, 'DT' => 7200, 'RT' => 7500],
            'DETERJEN-BUBUK-800' => ['MT' => 23500, 'GT' => 24500, 'DT' => 25500, 'RT' => 26500],
            'SABUN-MANDI-75' => ['MT' => 4300, 'GT' => 4500, 'DT' => 4700, 'RT' => 5000],
        ];

        $startDate = $now->copy()->startOfMonth()->toDateString();
        $endDate = $now->copy()->addYear()->endOfMonth()->toDateString();

        foreach ($priceMatrix as $sku => $pricesByGroup) {
            $itemId = DB::table('barang')->where('sku', $sku)->value('id');

            if (! $itemId) {
                continue;
            }

            foreach ($pricesByGroup as $groupCode => $price) {
                $groupCustomerId = $groupCustomerMap[$groupCode] ?? null;

                if (! $groupCustomerId) {
                    continue;
                }

                DB::table('harga_jual')->updateOrInsert(
                    [
                        'barang_id' => $itemId,
                        'gorup_customer_id' => $groupCustomerId,
                        'berlaku_mulai' => $startDate,
                    ],
                    [
                        'harga' => $price,
                        'berlaku_sampai' => $endDate,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }
}
