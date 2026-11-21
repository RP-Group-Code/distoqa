<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\JobPosition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HumanCapitalPositionCoverageSeeder extends Seeder
{
    private const GIVEN_NAMES = [
        'Abimanyu', 'Adelia', 'Alif', 'Anjani', 'Ardiansyah', 'Astri', 'Baskara', 'Cahaya',
        'Damar', 'Devina', 'Dharma', 'Elvira', 'Ganesha', 'Gita', 'Hanif', 'Indira',
        'Jatmiko', 'Kirana', 'Laksmana', 'Marsha', 'Naufal', 'Nirmala', 'Pandu', 'Pramesti',
        'Raditya', 'Renata', 'Satria', 'Shafira', 'Taufik', 'Utami', 'Vino', 'Zahra',
    ];

    private const FAMILY_NAMES = [
        'Rahardjo', 'Wardhani', 'Wicaksana', 'Kusumadewi', 'Adiputra', 'Prameswari', 'Suryanto', 'Anggraini',
        'Mahardika', 'Puspitasari', 'Wibowo', 'Saraswati', 'Prakoso', 'Handayani', 'Nugroho', 'Kartikasari',
        'Wijaya', 'Permatasari', 'Setiawan', 'Maharani', 'Gunawan', 'Kurniasih', 'Darmawan', 'Damayanti',
        'Firmansyah', 'Wulandari', 'Prasetyo', 'Safitri', 'Hidayat', 'Ramadhani', 'Santoso', 'Oktaviani',
    ];

    public function run(): void
    {
        // Add fictional active employees only where a position is unfilled.
        // Existing employee, branch, and position records are never changed.
        $results = DB::transaction(function () {
            $branches = Branch::whereIn('kode', ['0001', '0021'])->orderBy('kode')->lockForUpdate()->get()->keyBy('kode');
            foreach (['0001', '0021'] as $code) {
                if (! $branches->has($code)) {
                    throw new RuntimeException('Cabang '.$code.' harus tersedia dan aktif di E-Branch sebelum seeding.');
                }
            }
            $positions = JobPosition::where('status', 'active')->orderBy('id')->get();
            if ($positions->isEmpty()) {
                throw new RuntimeException('Belum ada jabatan aktif yang dapat diisi.');
            }
            foreach ($positions as $position) {
                if (! $position->employmentRule()) {
                    throw new RuntimeException('Tentukan kategori jabatan '.$position->kode.' sebelum melengkapi pegawai.');
                }
            }

            $usedNips = array_fill_keys(Employee::pluck('nip')->all(), true);
            $nameIndex = 0;
            $results = [];
            foreach ($branches as $branch) {
                $filled = array_fill_keys($branch->employees()->where('status', 'active')->pluck('jabatan_id')->all(), true);
                $created = 0;
                foreach ($positions as $position) {
                    if (isset($filled[$position->id])) {
                        continue;
                    }
                    $rule = $position->employmentRule();
                    $nip = $this->nextNip($rule, $usedNips);
                    $name = self::GIVEN_NAMES[$nameIndex % count(self::GIVEN_NAMES)].' '.self::FAMILY_NAMES[
                        ($nameIndex + intdiv($nameIndex, count(self::GIVEN_NAMES)) * 11) % count(self::FAMILY_NAMES)
                    ];
                    Employee::create([
                        'nip' => $nip,
                        'nama' => $name,
                        'jabatan_id' => $position->id,
                        'cabang_id' => $branch->id,
                        'branch' => $branch->nama,
                        'grade' => (string) $rule['grade_min'],
                        'email' => 'hc.coverage.'.$branch->kode.'.'.$nip.'@example.test',
                        'tanggal_masuk' => '2026-01-05',
                        'salary' => '0.00',
                        'tunjangan' => '0.00',
                        'status' => 'active',
                    ]);
                    $nameIndex++;
                    $created++;
                }
                $results[] = ['branch' => $branch->nama, 'created' => $created];
            }

            return $results;
        });

        foreach ($results as $result) {
            $this->command?->info($result['branch'].': '.$result['created'].' pegawai ditambahkan untuk jabatan kosong.');
        }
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
}
