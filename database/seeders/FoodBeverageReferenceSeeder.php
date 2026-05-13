<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FoodBeverageReferenceSeeder extends Seeder
{
    /**
     * Seed food and beverage reference data.
     */
    public function run(): void
    {
        $now = now();

        $userId = DB::table('users')->orderBy('id')->value('id');
        if (! $userId) {
            $userId = DB::table('users')->insertGetId([
                'name' => 'Seeder Admin',
                'username' => 'seederadmin',
                'email' => 'seederadmin@distoqa.local',
                'password' => Hash::make('Boswj342'),
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->upsertByCode('jenis_barang', [
            ['kode' => 'MKN', 'nama' => 'Makanan'],
            ['kode' => 'MNM', 'nama' => 'Minuman'],
        ], $now);

        $jenisMap = DB::table('jenis_barang')->whereIn('kode', ['MKN', 'MNM'])->pluck('id', 'kode');

        $this->upsertByCode('group_barang', [
            ['kode' => 'SNACK', 'nama' => 'Snack', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'MIE', 'nama' => 'Mie Instan', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'TEH', 'nama' => 'Teh Kemasan', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'AIR', 'nama' => 'Air Mineral', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
        ], $now);

        $this->upsertByCode('satuan', [
            ['kode' => 'PCS', 'nama' => 'Pieces'],
            ['kode' => 'PACK', 'nama' => 'Pack'],
            ['kode' => 'DUS', 'nama' => 'Dus'],
            ['kode' => 'BOTOL', 'nama' => 'Botol'],
            ['kode' => 'KRT', 'nama' => 'Karton'],
        ], $now);

        $this->upsertByCode('supplier', [
            ['kode' => 'SUP-MKN-01', 'nama' => 'PT Pangan Nusantara'],
            ['kode' => 'SUP-MNM-01', 'nama' => 'CV Segar Sentosa'],
        ], $now);

        $this->upsertByCode('cabang', [
            ['kode' => 'CBG-UTM', 'nama' => 'Cabang Utama'],
        ], $now);

        $cabangId = DB::table('cabang')->where('kode', 'CBG-UTM')->value('id');

        $this->upsertByCode('gudang', [
            ['kode' => 'GDG-PST', 'nama' => 'Gudang Pusat', 'cabang_id' => $cabangId],
        ], $now);

        $this->upsertByCode('group_customer', [
            ['kode' => 'GCU-UMUM', 'nama' => 'Customer Umum'],
        ], $now);

        $groupCustomerId = DB::table('group_customer')->where('kode', 'GCU-UMUM')->value('id');

        $this->upsertByCode('customer', [
            ['kode' => 'CUS-UMUM', 'nama' => 'Toko Retail Umum', 'group_customer_id' => $groupCustomerId],
        ], $now);

        DB::table('tax_settings')->updateOrInsert(
            ['kode' => 'PPN11'],
            [
                'rate' => 11.00,
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $groupMap = DB::table('group_barang')->pluck('id', 'kode');
        $satuanMap = DB::table('satuan')->pluck('id', 'kode');
        $supplierMap = DB::table('supplier')->pluck('id', 'kode');
        $gudangId = DB::table('gudang')->where('kode', 'GDG-PST')->value('id');
        $customerId = DB::table('customer')->where('kode', 'CUS-UMUM')->value('id');

        $items = [
            [
                'Kdbrg' => 'BRG-MKN-001',
                'sku' => 'SNACK-CHIKI-35',
                'barcode' => '8991001000011',
                'nama' => 'Chiki Ball 35gr',
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['SNACK'] ?? null,
                'satuan_id' => $satuanMap['PCS'] ?? null,
                'satuan2' => $satuanMap['PACK'] ?? null,
                'satuan3' => $satuanMap['DUS'] ?? null,
                'satuan4' => $satuanMap['KRT'] ?? null,
                'isi1' => 1,
                'isi2' => 10,
                'isi3' => 20,
                'isi4' => 200,
                'harga_beli' => 2500,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MKN-01'] ?? null,
                'gudang_id' => $gudangId,
                'kdUser' => $userId,
                'stok_awal' => 320,
                'harga_jual' => 3500,
            ],
            [
                'Kdbrg' => 'BRG-MKN-002',
                'sku' => 'MIE-GORENG-85',
                'barcode' => '8991001000012',
                'nama' => 'Mie Instan Goreng 85gr',
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['MIE'] ?? null,
                'satuan_id' => $satuanMap['PCS'] ?? null,
                'satuan2' => $satuanMap['PACK'] ?? null,
                'satuan3' => $satuanMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 5,
                'isi3' => 40,
                'isi4' => 0,
                'harga_beli' => 2100,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MKN-01'] ?? null,
                'gudang_id' => $gudangId,
                'kdUser' => $userId,
                'stok_awal' => 500,
                'harga_jual' => 3000,
            ],
            [
                'Kdbrg' => 'BRG-MNM-001',
                'sku' => 'TEH-BTL-500',
                'barcode' => '8991001000013',
                'nama' => 'Teh Botol 500ml',
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['TEH'] ?? null,
                'satuan_id' => $satuanMap['BOTOL'] ?? null,
                'satuan2' => $satuanMap['PACK'] ?? null,
                'satuan3' => $satuanMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli' => 4200,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'gudang_id' => $gudangId,
                'kdUser' => $userId,
                'stok_awal' => 280,
                'harga_jual' => 5500,
            ],
            [
                'Kdbrg' => 'BRG-MNM-002',
                'sku' => 'AIR-MNRL-600',
                'barcode' => '8991001000014',
                'nama' => 'Air Mineral 600ml',
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['AIR'] ?? null,
                'satuan_id' => $satuanMap['BOTOL'] ?? null,
                'satuan2' => $satuanMap['PACK'] ?? null,
                'satuan3' => $satuanMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 12,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli' => 1800,
                'ppn' => 11,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'gudang_id' => $gudangId,
                'kdUser' => $userId,
                'stok_awal' => 760,
                'harga_jual' => 2500,
            ],
        ];

        foreach ($items as $item) {
            DB::table('barang')->updateOrInsert(
                ['sku' => $item['sku']],
                [
                    'Kdbrg' => $item['Kdbrg'],
                    'jenis_barang_id' => $item['jenis_barang_id'],
                    'group_barang_id' => $item['group_barang_id'],
                    'satuan_id' => $item['satuan_id'],
                    'supplier_id' => $item['supplier_id'],
                    'gudang_id' => $item['gudang_id'],
                    'satuan2' => $item['satuan2'],
                    'satuan3' => $item['satuan3'],
                    'satuan4' => $item['satuan4'],
                    'isi1' => $item['isi1'],
                    'isi2' => $item['isi2'],
                    'isi3' => $item['isi3'],
                    'isi4' => $item['isi4'],
                    'harga_beli' => $item['harga_beli'],
                    'kdUser' => $item['kdUser'],
                    'ppn' => $item['ppn'],
                    'barcode' => $item['barcode'],
                    'nama' => $item['nama'],
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $barangId = DB::table('barang')->where('sku', $item['sku'])->value('id');

            if ($barangId && $gudangId) {
                DB::table('stok_barang')->updateOrInsert(
                    ['barang_id' => $barangId, 'gudang_id' => $gudangId],
                    [
                        'qty_available' => $item['stok_awal'],
                        'qty_reserved' => 0,
                        'qty_damaged' => 0,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }

            if ($barangId) {
                DB::table('harga_jual')->updateOrInsert(
                    ['barang_id' => $barangId, 'customer_id' => $customerId],
                    [
                        'harga' => $item['harga_jual'],
                        'berlaku_mulai' => $now->toDateString(),
                        'berlaku_sampai' => null,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    /**
     * Upsert master table data by "kode".
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function upsertByCode(string $table, array $rows, \Illuminate\Support\Carbon $now): void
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
}
