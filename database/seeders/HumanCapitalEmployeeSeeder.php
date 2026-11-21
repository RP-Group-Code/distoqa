<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\JobPosition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class HumanCapitalEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional reference employees. Compensation is intentionally left at zero.
        // Existing positions and employees are never overwritten on subsequent runs.
        $groups = [
            'direksi' => [
                ['DIR-UTM', 'Direktur Utama', '00101', 'Arif Wicaksono', 25, 'Kantor Pusat'],
                ['DIR-OPS', 'Direktur Operasional', '00102', 'Ratna Kusumawardani', 20, 'Kantor Pusat'],
            ],
            'branch_head' => [
                ['BOH', 'Branch Office Head', '001001', 'Bambang Prasetyo', 19, 'Jakarta'],
                ['SBOH', 'Sub Branch Office Head', '001002', 'Dewi Anggraini', 16, 'Bekasi'],
            ],
            'manager' => [
                ['MGR-FIN', 'Finance Manager', '002001', 'Aditya Nugraha', 16, 'Kantor Pusat'],
                ['MGR-HC', 'Human Capital Manager', '002002', 'Sinta Maharani', 13, 'Kantor Pusat'],
            ],
            'supervisor' => [
                ['SPV-OPS', 'Operations Supervisor', '003001', 'Dimas Saputra', 13, 'Jakarta'],
                ['SPV-ADM', 'Administration Supervisor', '003002', 'Maya Puspitasari', 8, 'Bekasi'],
            ],
            'staff_engineer' => [
                ['STF-FIN', 'Finance Staff', '008001', 'Fajar Ramadhan', 12, 'Kantor Pusat'],
                ['ENG-SYS', 'Systems Engineer', '008002', 'Nadia Permatasari', 10, 'Kantor Pusat'],
                ['STF-HC', 'Human Capital Staff', '008003', 'Rizky Firmansyah', 8, 'Jakarta'],
                ['ENG-SUP', 'Technical Support Engineer', '008004', 'Laras Wulandari', 5, 'Bekasi'],
            ],
            'lapangan' => [
                ['FLD-KOR', 'Koordinator Lapangan', '991001', 'Hendra Setiawan', 4, 'Jakarta'],
                ['FLD-TEK', 'Teknisi Lapangan', '991002', 'Putri Handayani', 3, 'Bekasi'],
                ['FLD-DST', 'Petugas Distribusi', '991003', 'Agus Kurniawan', 2, 'Jakarta'],
                ['FLD-OPS', 'Petugas Operasional Lapangan', '991004', 'Rina Oktaviani', 1, 'Bekasi'],
            ],
        ];

        DB::transaction(function () use ($groups) {
            foreach ($groups as $category => $rows) {
                foreach ($rows as [$code, $title, $nip, $name, $grade, $branch]) {
                    $position = JobPosition::firstOrCreate(['kode' => $code], [
                        'nama' => $title,
                        'kategori' => $category,
                        'deskripsi' => 'Jabatan '.$title.' pada struktur organisasi perusahaan.',
                        'status' => 'active',
                    ]);

                    if ($position->kategori !== $category) {
                        throw new RuntimeException('Kategori jabatan '.$code.' berbeda dari seeder. Data existing tidak diubah.');
                    }
                    if (Employee::where('nip', $nip)->exists()) {
                        continue;
                    }
                    if ($position->status !== 'active') {
                        throw new RuntimeException('Jabatan '.$code.' tidak aktif. Pegawai seeder tidak ditambahkan.');
                    }

                    Employee::create([
                        'nip' => $nip,
                        'nama' => $name,
                        'jabatan_id' => $position->id,
                        'email' => Str::slug($name, '.').'@example.test',
                        'tanggal_masuk' => '2026-01-05',
                        'salary' => '0.00',
                        'tunjangan' => '0.00',
                        'grade' => (string) $grade,
                        'branch' => $branch,
                        'status' => 'active',
                    ]);
                }
            }
        });
    }
}
