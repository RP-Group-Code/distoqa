<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\JobPosition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HumanCapitalBranchEmployeeSeeder extends Seeder
{
    private const LEGACY_NIPS = [
        '00101', '00102', '001001', '001002', '002001', '002002', '003001', '003002',
        '008001', '008002', '008003', '008004', '991001', '991002', '991003', '991004',
    ];

    public function run(): void
    {
        // Fictional employees; use existing E-Branch and position masters only.
        // Salary and allowances remain zero until actual amounts are supplied.
        $plans = [
            '0001' => [
                ['HHC', 14, 'Bayu Adinugroho'],
                ['MIT', 15, 'Intan Pertiwi'],
                ['MRFBR', 13, 'Rafi Mahendra'],
                ['SPV-IT', 11, 'Sekar Ayuningtyas'],
                ['SPV-FP', 10, 'Gilang Pramudya'],
                ['EIT', 9, 'Aulia Rahmawati'],
                ['STIT', 8, 'Ilham Prawira'],
                ['STBF', 7, 'Dian Kartikasari'],
                ['STHC', 6, 'Yoga Prasetia'],
                ['MO', 15, 'Anindya Saraswati'],
                ['MFOS', 14, 'Bagas Wiratama'],
                ['MFOP', 14, 'Citra Paramitha'],
                ['SPV-FS', 11, 'Farhan Maulana'],
                ['SPV-OW', 10, 'Niken Prameswari'],
                ['EIT', 10, 'Tegar Santosa'],
                ['STIT', 7, 'Amelia Safitri'],
                ['STBF', 8, 'Reza Darmawan'],
                ['STHC', 7, 'Tasya Febrianti'],
                ['STO', 8, 'Wahyu Cahyadi'],
                ['STBR', 7, 'Vania Kurniasih'],
                ['STSATO', 9, 'Yusuf Hidayat'],
                ['FO', 3, 'Sari Lestari'],
                ['WM', 3, 'Deni Hermawan'],
                ['DRV', 2, 'Fitri Ramadhani'],
                ['FS', 3, 'Arman Syahputra'],
            ],
            '0021' => [
                ['BOH', 19, 'Surya Atmajaya'],
                ['ABOH', 17, 'Rani Aprilianti'],
                ['MO', 15, 'Andika Perdana'],
                ['SPV-OW', 12, 'Melati Anggraeni'],
                ['SPV-FP', 10, 'Rangga Saputro'],
                ['SPV-FS', 11, 'Winda Permata'],
                ['STO', 6, 'Eko Wibisono'],
                ['STO', 7, 'Desi Kurniawati'],
                ['STO', 8, 'Bima Aryasatya'],
                ['STO', 9, 'Nabila Khairunnisa'],
                ['STO', 10, 'Doni Firmansyah'],
                ['EIT', 8, 'Hana Nuraini'],
                ['EIT', 9, 'Akbar Fadillah'],
                ['WM', 2, 'Ratih Puspita'],
                ['WM', 3, 'Firman Hakim'],
                ['WM', 4, 'Yuni Astuti'],
                ['DRV', 2, 'Fadli Anwar'],
                ['DRV', 3, 'Ayu Damayanti'],
                ['SLM', 2, 'Rizal Pranata'],
                ['SLM', 3, 'Tiara Maharani'],
                ['SLM', 4, 'Fikri Alamsyah'],
                ['FO', 3, 'Dinda Oktarina'],
                ['FO', 4, 'Iqbal Fauzan'],
                ['FP', 2, 'Novi Wulandari'],
                ['FS', 3, 'Hafiz Ramadhana'],
            ],
        ];

        DB::transaction(function () use ($plans) {
            // Serialize runs against the same branch masters before allocating NIPs.
            $branches = Branch::whereIn('kode', array_keys($plans))->lockForUpdate()->get()->keyBy('kode');
            foreach (array_keys($plans) as $code) {
                if (! $branches->has($code)) {
                    throw new RuntimeException('Cabang '.$code.' harus tersedia dan aktif di E-Branch sebelum seeding.');
                }
            }

            $headOffice = $branches->get('0001');
            Employee::whereIn('nip', self::LEGACY_NIPS)->whereNull('cabang_id')->update([
                'cabang_id' => $headOffice->id, 'branch' => $headOffice->nama,
            ]);
            $this->normalizeBranchPositions();

            $usedNips = array_fill_keys(Employee::pluck('nip')->all(), true);
            foreach ($plans as $code => $plan) {
                $branch = $branches->get($code);
                $remaining = max(0, 25 - $branch->employees()->count());
                for ($slot = 0; $remaining > 0 && $slot < 100; $slot++) {
                    $email = 'hc.'.$code.'.'.str_pad((string) ($slot + 1), 2, '0', STR_PAD_LEFT).'@example.test';
                    if (Employee::where('email', $email)->exists()) {
                        continue;
                    }
                    [$positionCode, $grade, $name] = $plan[$slot % count($plan)];
                    $position = JobPosition::where('kode', $positionCode)->where('status', 'active')->first();
                    $rule = $position?->employmentRule();
                    if (! $rule || ! in_array((string) $grade, $rule['grades'], true)) {
                        throw new RuntimeException('Jabatan '.$positionCode.' harus aktif dengan kategori/grade sesuai sebelum seeding.');
                    }

                    Employee::create([
                        'nip' => $this->nextNip($rule, $usedNips),
                        'nama' => $name,
                        'jabatan_id' => $position->id,
                        'cabang_id' => $branch->id,
                        'branch' => $branch->nama,
                        'grade' => (string) $grade,
                        'email' => $email,
                        'tanggal_masuk' => '2026-01-05',
                        'salary' => '0.00',
                        'tunjangan' => '0.00',
                        'status' => 'active',
                    ]);
                    $remaining--;
                }
                if ($remaining > 0) {
                    throw new RuntimeException('Tidak dapat melengkapi 25 pegawai cabang '.$code.' tanpa menimpa data existing.');
                }
            }
        });
    }

    private function nextNip(array $rule, array &$usedNips): string
    {
        for ($sequence = 1; $sequence < 10 ** $rule['nip_digits']; $sequence++) {
            $nip = $rule['nip_prefix'].str_pad((string) $sequence, $rule['nip_digits'], '0', STR_PAD_LEFT);
            if (! isset($usedNips[$nip])) {
                $usedNips[$nip] = true;

                return $nip;
            }
        }

        throw new RuntimeException('Nomor pegawai untuk kategori '.$rule['label'].' sudah habis.');
    }

    private function normalizeBranchPositions(): void
    {
        foreach (['BRH-JKT' => 'BOH', 'SBH-BKS' => 'SBOH'] as $oldCode => $newCode) {
            $old = JobPosition::where('kode', $oldCode)->first();
            if (! $old) {
                continue;
            }
            $employees = $old->employees()->whereIn('nip', self::LEGACY_NIPS)->get();
            if ($employees->isNotEmpty()) {
                $target = JobPosition::where('kode', $newCode)->where('status', 'active')->first();
                if (! $target || $target->kategori !== $old->kategori) {
                    throw new RuntimeException('Jabatan umum '.$newCode.' belum siap menggantikan '.$oldCode.'.');
                }
                foreach ($employees as $employee) {
                    $employee->update(['jabatan_id' => $target->id]);
                }
            }
            if (! $old->employees()->exists()) {
                $old->update(['status' => 'inactive']);
            }
        }
    }
}
