<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DistributionStockCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $this->upsertByCode('jenis_barang', [
            ['kode' => 'MKN', 'nama' => 'Makanan'],
            ['kode' => 'MNM', 'nama' => 'Minuman'],
            ['kode' => 'BPK', 'nama' => 'Bahan Pokok'],
        ], $now);

        $jenisMap = DB::table('jenis_barang')
            ->whereIn('kode', ['MKN', 'MNM', 'BPK'])
            ->pluck('id', 'kode');

        $this->upsertByCode('group_barang', [
            ['kode' => 'SNACK', 'nama' => 'Snack', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'MIE', 'nama' => 'Mie Instan', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'BISKUIT', 'nama' => 'Biskuit', 'jenis_barang_id' => $jenisMap['MKN'] ?? null],
            ['kode' => 'TEH', 'nama' => 'Teh Kemasan', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'AIR', 'nama' => 'Air Mineral', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'SUSU', 'nama' => 'Susu', 'jenis_barang_id' => $jenisMap['MNM'] ?? null],
            ['kode' => 'BERAS', 'nama' => 'Beras', 'jenis_barang_id' => $jenisMap['BPK'] ?? null],
            ['kode' => 'GULA', 'nama' => 'Gula', 'jenis_barang_id' => $jenisMap['BPK'] ?? null],
            ['kode' => 'MINYAK', 'nama' => 'Minyak Goreng', 'jenis_barang_id' => $jenisMap['BPK'] ?? null],
            ['kode' => 'TEPUNG', 'nama' => 'Tepung', 'jenis_barang_id' => $jenisMap['BPK'] ?? null],
            ['kode' => 'TELUR', 'nama' => 'Telur', 'jenis_barang_id' => $jenisMap['BPK'] ?? null],
        ], $now);

        $this->upsertByCode('satuan', [
            ['kode' => 'PCS', 'nama' => 'Pieces'],
            ['kode' => 'PACK', 'nama' => 'Pack'],
            ['kode' => 'DUS', 'nama' => 'Dus'],
            ['kode' => 'KRT', 'nama' => 'Karton'],
            ['kode' => 'BOTOL', 'nama' => 'Botol'],
            ['kode' => 'KG', 'nama' => 'Kilogram'],
            ['kode' => 'GR', 'nama' => 'Gram'],
            ['kode' => 'LTR', 'nama' => 'Liter'],
            ['kode' => 'SACHET', 'nama' => 'Sachet'],
        ], $now);

        $this->upsertByCode('supplier', [
            ['kode' => 'SUP-MKN-01', 'nama' => 'PT Pangan Nusantara'],
            ['kode' => 'SUP-MKN-02', 'nama' => 'CV Rasa Makmur'],
            ['kode' => 'SUP-MNM-01', 'nama' => 'CV Segar Sentosa'],
            ['kode' => 'SUP-BPK-01', 'nama' => 'PT Sembako Makmur'],
        ], $now);

        $groupMap = DB::table('group_barang')->pluck('id', 'kode');
        $unitMap = DB::table('satuan')->pluck('id', 'kode');
        $supplierMap = DB::table('supplier')->pluck('id', 'kode');
        $warehouseIds = DB::table('gudang')->orderBy('kode')->pluck('id', 'kode');
        $defaultWarehouseId = $warehouseIds['GDG-M01'] ?? $warehouseIds->first();
        $userId = DB::table('users')->where('username', 'adminit')->value('id')
            ?: DB::table('users')->orderBy('id')->value('id');

        $this->repurposeLegacyItems($jenisMap->all(), $groupMap->all(), $unitMap->all(), $supplierMap->all(), $defaultWarehouseId, $userId, $now);

        $catalog = $this->catalogRows($jenisMap->all(), $groupMap->all(), $unitMap->all(), $supplierMap->all(), $defaultWarehouseId, $userId);

        foreach ($catalog as $row) {
            DB::table('barang')->updateOrInsert(
                ['sku' => $row['sku']],
                array_merge($row, [
                    'deleted_at' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ])
            );

            $itemId = DB::table('barang')->where('sku', $row['sku'])->value('id');

            if (! $itemId) {
                continue;
            }

            foreach ($warehouseIds as $warehouseCode => $warehouseId) {
                DB::table('stok_barang')->updateOrInsert(
                    [
                        'barang_id' => $itemId,
                        'gudang_id' => $warehouseId,
                    ],
                    array_merge(
                        $this->stockPayloadForWarehouse($row['sku'], (string) $warehouseCode),
                        [
                            'updated_at' => $now,
                            'created_at' => $now,
                        ]
                    )
                );
            }
        }
    }

    /**
     * @param array<string, int> $jenisMap
     * @param array<string, int> $groupMap
     * @param array<string, int> $unitMap
     * @param array<string, int> $supplierMap
     * @return array<int, array<string, mixed>>
     */
    private function catalogRows(
        array $jenisMap,
        array $groupMap,
        array $unitMap,
        array $supplierMap,
        int|string|null $defaultWarehouseId,
        int|string|null $userId
    ): array {
        $sequence = 0;

        $catalog = array_merge(
            $this->buildRows([
                'Keripik Singkong Balado 90gr',
                'Keripik Singkong Original 90gr',
                'Keripik Kentang Barbeque 68gr',
                'Keripik Kentang Keju 68gr',
                'Chiki Jagung Bakar 60gr',
                'Snack Jagung Pedas Manis 55gr',
                'Kacang Atom Gurih 120gr',
                'Kacang Kulit Panggang 200gr',
                'Stik Kentang Pedas 45gr',
                'Makaroni Goreng Pedas 100gr',
                'Popcorn Caramel 75gr',
                'Kerupuk Udang Mini 65gr',
                'Keripik Pisang Coklat 90gr',
                'Keripik Tempe Original 100gr',
                'Snack Bola Keju 48gr',
            ], [
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['SNACK'] ?? null,
                'supplier_id' => $supplierMap['SUP-MKN-01'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => $unitMap['KRT'] ?? null,
                'isi1' => 1,
                'isi2' => 10,
                'isi3' => 40,
                'isi4' => 400,
                'harga_beli_awal' => 2500,
                'harga_beli_step' => 180,
                'sku_prefix' => 'SNK',
                'barcode_prefix' => '111',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Mie Instan Goreng Special 85gr',
                'Mie Instan Ayam Bawang 75gr',
                'Mie Instan Soto Ayam 75gr',
                'Mie Instan Kari Ayam 75gr',
                'Mie Instan Rendang 90gr',
                'Mie Instan Seblak Hot 85gr',
                'Mie Cup Soto 70gr',
                'Mie Cup Kari Pedas 70gr',
                'Bihun Kuah Soto 55gr',
                'Mie Telur Kering 200gr',
            ], [
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['MIE'] ?? null,
                'supplier_id' => $supplierMap['SUP-MKN-02'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 5,
                'isi3' => 40,
                'isi4' => 0,
                'harga_beli_awal' => 1800,
                'harga_beli_step' => 140,
                'sku_prefix' => 'MIE',
                'barcode_prefix' => '112',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Biskuit Marie Susu 125gr',
                'Biskuit Cokelat 120gr',
                'Cracker Asin 250gr',
                'Wafer Cokelat 90gr',
                'Wafer Keju 90gr',
                'Biskuit Sandwich Vanila 100gr',
                'Biskuit Sandwich Cokelat 100gr',
                'Cookies Butter 150gr',
                'Cookies Choco Chip 150gr',
                'Biskuit Kelapa 140gr',
                'Oatmeal Cookies 160gr',
                'Roti Kering Susu 180gr',
                'Biskuit Krim Stroberi 110gr',
                'Wafer Roll Cokelat 80gr',
                'Biskuit Gandum Madu 145gr',
            ], [
                'jenis_barang_id' => $jenisMap['MKN'] ?? null,
                'group_barang_id' => $groupMap['BISKUIT'] ?? null,
                'supplier_id' => $supplierMap['SUP-MKN-01'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => $unitMap['KRT'] ?? null,
                'isi1' => 1,
                'isi2' => 8,
                'isi3' => 24,
                'isi4' => 240,
                'harga_beli_awal' => 3200,
                'harga_beli_step' => 160,
                'sku_prefix' => 'BSK',
                'barcode_prefix' => '113',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Teh Melati Botol 350ml',
                'Teh Hijau Madu 450ml',
                'Teh Lemon Botol 500ml',
                'Teh Tarik UHT 250ml',
                'Teh Jasmine Less Sugar 350ml',
                'Teh Kotak Original 300ml',
                'Teh Buah Persik 450ml',
                'Teh Apel Botol 350ml',
                'Teh Oolong 500ml',
                'Teh Lychee 320ml',
            ], [
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['TEH'] ?? null,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'satuan_id' => $unitMap['BOTOL'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli_awal' => 2800,
                'harga_beli_step' => 180,
                'sku_prefix' => 'TEH',
                'barcode_prefix' => '121',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Air Mineral Botol 330ml',
                'Air Mineral Botol 600ml',
                'Air Mineral Botol 1500ml',
                'Air Mineral Gelas 240ml',
                'Air Mineral Galon 19L',
                'Air Mineral Alkaline 600ml',
                'Air Mineral Sparkling 330ml',
                'Air Mineral Sport Cap 750ml',
                'Air Mineral Botol 220ml',
                'Air Mineral Premium 500ml',
            ], [
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['AIR'] ?? null,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'satuan_id' => $unitMap['BOTOL'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 12,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli_awal' => 1200,
                'harga_beli_step' => 220,
                'sku_prefix' => 'AIR',
                'barcode_prefix' => '122',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Susu UHT Coklat 200ml',
                'Susu UHT Stroberi 200ml',
                'Susu UHT Vanila 200ml',
                'Susu UHT Full Cream 250ml',
                'Susu Kental Manis Putih 370gr',
                'Susu Kental Manis Coklat 370gr',
                'Susu Bubuk Balita 400gr',
                'Susu Bubuk Full Cream 800gr',
                'Susu Pasteurisasi Original 1L',
                'Susu Kopi Botol 250ml',
            ], [
                'jenis_barang_id' => $jenisMap['MNM'] ?? null,
                'group_barang_id' => $groupMap['SUSU'] ?? null,
                'supplier_id' => $supplierMap['SUP-MNM-01'] ?? null,
                'satuan_id' => $unitMap['PCS'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 4,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli_awal' => 4200,
                'harga_beli_step' => 350,
                'sku_prefix' => 'SUS',
                'barcode_prefix' => '123',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Beras Premium Ramos 5kg',
                'Beras Premium Setra 5kg',
                'Beras Medium Pulen 5kg',
                'Beras Kepala 5kg',
                'Beras Pandan Wangi 5kg',
                'Beras Merah Organik 2kg',
                'Beras Coklat Sehat 2kg',
                'Beras Ketan Putih 1kg',
            ], [
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['BERAS'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 5,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli_awal' => 13500,
                'harga_beli_step' => 700,
                'sku_prefix' => 'BRS',
                'barcode_prefix' => '131',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Gula Pasir Premium 1kg',
                'Gula Pasir Kristal Putih 1kg',
                'Gula Tebu Alami 1kg',
                'Gula Aren Bubuk 500gr',
                'Gula Merah Cetak 500gr',
            ], [
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['GULA'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 10,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli_awal' => 14500,
                'harga_beli_step' => 650,
                'sku_prefix' => 'GUL',
                'barcode_prefix' => '132',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Minyak Goreng Pouch 1L',
                'Minyak Goreng Botol 1L',
                'Minyak Goreng Jerigen 2L',
                'Minyak Goreng Premium 900ml',
                'Minyak Goreng Ekonomis 2L',
                'Minyak Goreng Sawit 1L',
                'Minyak Goreng Refined 5L',
            ], [
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['MINYAK'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'satuan_id' => $unitMap['LTR'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 12,
                'isi4' => 0,
                'harga_beli_awal' => 15800,
                'harga_beli_step' => 850,
                'sku_prefix' => 'MNY',
                'barcode_prefix' => '133',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Tepung Terigu Protein Sedang 1kg',
                'Tepung Terigu Protein Tinggi 1kg',
                'Tepung Beras Putih 500gr',
                'Tepung Tapioka 500gr',
                'Tepung Bumbu Serbaguna 250gr',
            ], [
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['TEPUNG'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => $unitMap['DUS'] ?? null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 12,
                'isi3' => 24,
                'isi4' => 0,
                'harga_beli_awal' => 9800,
                'harga_beli_step' => 540,
                'sku_prefix' => 'TPG',
                'barcode_prefix' => '134',
            ], $defaultWarehouseId, $userId, $sequence),
            $this->buildRows([
                'Telur Ayam Negeri 1kg',
                'Telur Ayam Omega 1kg',
                'Telur Ayam Kampung 500gr',
                'Telur Puyuh 250gr',
                'Telur Asin Matang 4pcs',
            ], [
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['TELUR'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 6,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli_awal' => 21000,
                'harga_beli_step' => 950,
                'sku_prefix' => 'TLR',
                'barcode_prefix' => '135',
            ], $defaultWarehouseId, $userId, $sequence),
        );

        if (count($catalog) !== 100) {
            throw new \RuntimeException('Jumlah katalog barang harus tepat 100 item.');
        }

        return $catalog;
    }

    /**
     * @param array<int, string> $names
     * @param array<string, mixed> $config
     * @return array<int, array<string, mixed>>
     */
    private function buildRows(array $names, array $config, int|string|null $defaultWarehouseId, int|string|null $userId, int &$sequence): array
    {
        $rows = [];

        foreach ($names as $index => $name) {
            $sequence++;

            $rows[] = [
                'Kdbrg' => sprintf('BRG-REF-%03d', $sequence),
                'sku' => sprintf('%s-%03d', $config['sku_prefix'], $index + 1),
                'barcode' => $this->barcode($config['barcode_prefix'], $index + 1),
                'nama' => $name,
                'jenis_barang_id' => $config['jenis_barang_id'],
                'group_barang_id' => $config['group_barang_id'],
                'satuan_id' => $config['satuan_id'],
                'supplier_id' => $config['supplier_id'],
                'gudang_id' => $defaultWarehouseId,
                'satuan2' => $config['satuan2'],
                'satuan3' => $config['satuan3'],
                'satuan4' => $config['satuan4'],
                'isi1' => $config['isi1'],
                'isi2' => $config['isi2'],
                'isi3' => $config['isi3'],
                'isi4' => $config['isi4'],
                'harga_beli' => $config['harga_beli_awal'] + ($index * $config['harga_beli_step']),
                'kdUser' => $userId,
                'ppn' => 11,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, float|int>
     */
    private function stockPayloadForWarehouse(string $sku, string $warehouseCode): array
    {
        $base = $this->deterministicNumber($sku.'-'.$warehouseCode, 0, 250);
        $reserved = $this->deterministicNumber($sku.'-'.$warehouseCode.'-r', 0, 18);

        return match ($warehouseCode) {
            'GDG-M01', 'GDG-M02' => [
                'qty_available' => 60 + ($base % 140),
                'qty_reserved' => $reserved % 8,
                'qty_damaged' => 0,
            ],
            'GDG-GS' => [
                'qty_available' => 20 + ($base % 70),
                'qty_reserved' => $reserved % 5,
                'qty_damaged' => 0,
            ],
            'GDG-LD1', 'GDG-LD2', 'GDG-LD3' => [
                'qty_available' => $base % 30,
                'qty_reserved' => 3 + ($reserved % 10),
                'qty_damaged' => 0,
            ],
            'GDG-PDG' => [
                'qty_available' => $base % 15,
                'qty_reserved' => $reserved % 8,
                'qty_damaged' => 0,
            ],
            'GDG-RTR' => [
                'qty_available' => $base % 10,
                'qty_reserved' => 0,
                'qty_damaged' => 0,
            ],
            'GDG-BS' => [
                'qty_available' => $base % 8,
                'qty_reserved' => 0,
                'qty_damaged' => 0,
            ],
            default => [
                'qty_available' => 0,
                'qty_reserved' => 0,
                'qty_damaged' => 0,
            ],
        };
    }

    private function barcode(string $prefix, int $sequence): string
    {
        return '899'.$prefix.str_pad((string) $sequence, 7, '0', STR_PAD_LEFT);
    }

    private function deterministicNumber(string $seed, int $min, int $max): int
    {
        $range = max(1, ($max - $min) + 1);
        $hash = (int) sprintf('%u', crc32($seed));

        return $min + ($hash % $range);
    }

    /**
     * @param array<string, int> $jenisMap
     * @param array<string, int> $groupMap
     * @param array<string, int> $unitMap
     * @param array<string, int> $supplierMap
     */
    private function repurposeLegacyItems(
        array $jenisMap,
        array $groupMap,
        array $unitMap,
        array $supplierMap,
        int|string|null $defaultWarehouseId,
        int|string|null $userId,
        \Illuminate\Support\Carbon $now
    ): void {
        $legacyReplacements = [
            'DETERJEN-BUBUK-800' => [
                'Kdbrg' => 'BRG-LEG-001',
                'barcode' => '8991360000001',
                'nama' => 'Beras Premium Setra 5kg',
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['BERAS'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'gudang_id' => $defaultWarehouseId,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 5,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli' => 15800,
                'kdUser' => $userId,
                'ppn' => 11,
            ],
            'SABUN-MANDI-75' => [
                'Kdbrg' => 'BRG-LEG-002',
                'barcode' => '8991360000002',
                'nama' => 'Gula Pasir Premium 1kg',
                'jenis_barang_id' => $jenisMap['BPK'] ?? null,
                'group_barang_id' => $groupMap['GULA'] ?? null,
                'satuan_id' => $unitMap['KG'] ?? null,
                'supplier_id' => $supplierMap['SUP-BPK-01'] ?? null,
                'gudang_id' => $defaultWarehouseId,
                'satuan2' => $unitMap['PACK'] ?? null,
                'satuan3' => null,
                'satuan4' => null,
                'isi1' => 1,
                'isi2' => 10,
                'isi3' => 0,
                'isi4' => 0,
                'harga_beli' => 14900,
                'kdUser' => $userId,
                'ppn' => 11,
            ],
        ];

        foreach ($legacyReplacements as $sku => $payload) {
            DB::table('barang')
                ->where('sku', $sku)
                ->update(array_merge($payload, [
                    'updated_at' => $now,
                ]));
        }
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
}
