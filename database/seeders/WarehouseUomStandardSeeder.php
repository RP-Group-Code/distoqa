<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WarehouseUomStandardSeeder extends Seeder
{
    public function run(): void
    {
        $standards = [
            ['kode' => 'PCS', 'nama' => 'Pieces/unit kecil', 'jenis_penggunaan' => 'Base umum', 'keterangan_standar' => 'Pakai untuk barang satuan yang tidak perlu unit spesifik.'],
            ['kode' => 'BOTOL', 'nama' => 'Botol', 'jenis_penggunaan' => 'Base minuman', 'keterangan_standar' => 'Untuk minuman botol. Isi 1 botol = 1.'],
            ['kode' => 'KOTAK', 'nama' => 'Kotak', 'jenis_penggunaan' => 'Base UHT/karton kecil', 'keterangan_standar' => 'Untuk susu/teh kotak bila tidak dijual per botol.'],
            ['kode' => 'KALENG', 'nama' => 'Kaleng', 'jenis_penggunaan' => 'Base susu kental/manis kaleng', 'keterangan_standar' => 'Lebih jelas daripada PCS untuk barang kaleng.'],
            ['kode' => 'CUP', 'nama' => 'Cup/gelas', 'jenis_penggunaan' => 'Base air mineral gelas', 'keterangan_standar' => 'Untuk air mineral gelas 240ml.'],
            ['kode' => 'GALON', 'nama' => 'Galon', 'jenis_penggunaan' => 'Base air galon', 'keterangan_standar' => 'Perlu dipisahkan dari aset galon kosong/returnable bila ada.'],
            ['kode' => 'KG', 'nama' => 'Kilogram', 'jenis_penggunaan' => 'Base timbang', 'keterangan_standar' => 'Untuk telur/beras curah/barang timbang. Hindari konversi fix bila berat aktual berubah.'],
            ['kode' => 'PACK', 'nama' => 'Pack', 'jenis_penggunaan' => 'Inner pack', 'keterangan_standar' => 'Dipakai hanya jika benar ada kemasan pack fisik.'],
            ['kode' => 'DUS', 'nama' => 'Dus/karton', 'jenis_penggunaan' => 'Case/carton', 'keterangan_standar' => 'Pada banyak FMCG, DUS dan KARTON adalah sinonim. Jangan pakai keduanya untuk level berurutan.'],
            ['kode' => 'KARTON', 'nama' => 'Karton', 'jenis_penggunaan' => 'Case/carton', 'keterangan_standar' => 'Gunakan sebagai alternatif DUS, bukan level tambahan di atas DUS.'],
            ['kode' => 'MASTER', 'nama' => 'Master case/ikat', 'jenis_penggunaan' => 'Level besar opsional', 'keterangan_standar' => 'Dipakai bila supplier memang mengirim bundle beberapa dus. Jangan dinamai karton jika artinya master.'],
            ['kode' => 'BAL', 'nama' => 'Bal', 'jenis_penggunaan' => 'Beras/gula/karung kecil', 'keterangan_standar' => 'Lebih sesuai untuk beras/gula daripada DUS.'],
            ['kode' => 'SAK', 'nama' => 'Sak/karung', 'jenis_penggunaan' => 'Base/kemasan beras', 'keterangan_standar' => 'Untuk kemasan beras 1kg/2kg/5kg sesuai barang.'],
            ['kode' => 'JERIGEN', 'nama' => 'Jerigen', 'jenis_penggunaan' => 'Base minyak jerigen', 'keterangan_standar' => 'Untuk minyak goreng 2L/5L jerigen.'],
            ['kode' => 'POUCH', 'nama' => 'Pouch', 'jenis_penggunaan' => 'Base minyak pouch', 'keterangan_standar' => 'Untuk minyak pouch bila ingin unit spesifik.'],
        ];

        foreach ($standards as $standard) {
            DB::table('satuan')->updateOrInsert(
                ['kode' => $standard['kode']],
                array_merge($standard, [
                    'deleted_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
