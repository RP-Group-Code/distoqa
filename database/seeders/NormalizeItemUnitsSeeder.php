<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NormalizeItemUnitsSeeder extends Seeder
{
    public function run(): void
    {
        $units = DB::table('satuan')
            ->whereNull('deleted_at')
            ->pluck('id', 'kode');

        DB::transaction(function () use ($units): void {
            DB::table('barang')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'nama', 'sku'])
                ->each(function ($item) use ($units): void {
                    $standard = $this->standardFor($item->nama, $item->sku);

                    DB::table('barang')
                        ->where('id', $item->id)
                        ->update([
                            'satuan_id' => $units[$standard['units'][0]] ?? null,
                            'satuan2' => $units[$standard['units'][1]] ?? null,
                            'satuan3' => $units[$standard['units'][2]] ?? null,
                            'satuan4' => $units[$standard['units'][3]] ?? null,
                            'isi1' => $standard['contents'][0],
                            'isi2' => $standard['contents'][1],
                            'isi3' => $standard['contents'][2],
                            'isi4' => $standard['contents'][3],
                            'updated_at' => now(),
                        ]);
                });
        });
    }

    /**
     * @return array{units:array<int, string>, contents:array<int, int>}
     */
    private function standardFor(string $name, ?string $sku): array
    {
        $text = Str::lower($name.' '.$sku);

        if (Str::contains($text, ['galon'])) {
            return $this->packaging(['KARTON', 'GALON', null, null], [4, 1, null, null]);
        }

        if (Str::contains($text, ['teh tarik', 'teh kotak', 'susu uht'])) {
            $caseQty = Str::contains($text, ['full cream 250']) ? 24 : 40;
            $packQty = Str::contains($text, ['full cream 250']) ? 6 : 10;

            return $this->packaging(['DUS', 'PACK', 'KOTAK', null], [$caseQty, $packQty, 1, null]);
        }

        if (Str::contains($text, ['teh', 'susu kopi', 'pasteurisasi'])) {
            return $this->packaging(['DUS', 'PACK', 'BOTOL', null], [24, 6, 1, null]);
        }

        if (Str::contains($text, ['air mineral', 'alkaline', 'sparkling', 'sport cap'])) {
            return Str::contains($text, ['gelas'])
                ? $this->packaging(['DUS', 'PACK', 'CUP', null], [48, 24, 1, null])
                : $this->packaging(['DUS', 'PACK', 'BOTOL', null], [Str::contains($text, ['1500ml']) ? 12 : 24, 6, 1, null]);
        }

        if (Str::contains($text, ['mie cup'])) {
            return $this->packaging(['DUS', 'PACK', 'CUP', null], [24, 6, 1, null]);
        }

        if (Str::contains($text, ['mie telur', 'bihun'])) {
            return $this->packaging(['DUS', 'PACK', 'PCS', null], [24, 6, 1, null]);
        }

        if (Str::contains($text, ['mie'])) {
            return $this->packaging(['DUS', 'PACK', 'PCS', null], [40, 5, 1, null]);
        }

        if (Str::contains($text, ['beras'])) {
            return Str::contains($text, ['1kg', '2kg'])
                ? $this->packaging(['BAL', 'SAK', null, null], [20, 1, null, null])
                : $this->packaging(['BAL', 'SAK', null, null], [10, 1, null, null]);
        }

        if (Str::contains($text, ['tepung beras'])) {
            return $this->packaging(['BAL', 'SAK', null, null], [10, 1, null, null]);
        }

        if (Str::contains($text, ['gula', 'tepung'])) {
            return $this->packaging(['DUS', 'PACK', 'PCS', null], [20, 5, 1, null]);
        }

        if (Str::contains($text, ['minyak'])) {
            if (Str::contains($text, ['jerigen', '2l', '5l'])) {
                return $this->packaging(['DUS', 'JERIGEN', null, null], [Str::contains($text, ['5l']) ? 4 : 6, 1, null, null]);
            }

            if (Str::contains($text, ['pouch'])) {
                return $this->packaging(['DUS', 'POUCH', null, null], [12, 1, null, null]);
            }

            if (Str::contains($text, ['botol'])) {
                return $this->packaging(['DUS', 'BOTOL', null, null], [12, 1, null, null]);
            }

            return $this->packaging(['DUS', 'PCS', null, null], [12, 1, null, null]);
        }

        if (Str::contains($text, ['telur'])) {
            if (Str::contains($text, ['asin'])) {
                return $this->packaging(['DUS', 'PACK', 'PCS', null], [120, 4, 1, null]);
            }

            return $this->packaging(['KG', null, null, null], [1, null, null, null]);
        }

        if (Str::contains($text, ['susu bubuk', 'susu kental'])) {
            if (Str::contains($text, ['kental'])) {
                return $this->packaging(['KARTON', 'PACK', 'KALENG', null], [48, 6, 1, null]);
            }

            return $this->packaging(['DUS', 'KOTAK', null, null], [Str::contains($text, ['800gr']) ? 12 : 24, 1, null, null]);
        }

        if (Str::contains($text, ['biskuit', 'wafer', 'cookies', 'cracker', 'roti kering'])) {
            return $this->packaging(['DUS', 'PACK', 'PCS', null], [24, 6, 1, null]);
        }

        return $this->packaging(['DUS', 'PACK', 'PCS', null], [24, 6, 1, null]);
    }

    /**
     * @param array<int, string|null> $units
     * @param array<int, int|null> $contents
     * @return array{units:array<int, string|null>, contents:array<int, int|null>}
     */
    private function packaging(array $units, array $contents): array
    {
        return [
            'units' => $units,
            'contents' => $contents,
        ];
    }
}
