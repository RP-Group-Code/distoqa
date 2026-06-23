<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NormalizeUnitPricesSeeder extends Seeder
{
    public function run(): void
    {
        $groups = DB::table('group_customer')
            ->whereNull('deleted_at')
            ->get(['id', 'kode'])
            ->keyBy('kode');

        DB::transaction(function () use ($groups): void {
            DB::table('barang')
                ->whereNull('deleted_at')
                ->orderBy('id')
                ->get(['id', 'sku', 'nama'])
                ->each(function ($item) use ($groups): void {
                    $purchasePrice = $this->estimatePurchasePrice($item->nama, $item->sku);
                    $sellBase = $this->roundPrice($purchasePrice * 1.22);

                    DB::table('barang')
                        ->where('id', $item->id)
                        ->update([
                            'harga_beli' => $purchasePrice,
                            'updated_at' => now(),
                        ]);

                    DB::table('harga_beli')->updateOrInsert(
                        ['barang_id' => $item->id],
                        [
                            'kode_harga' => 'HB-'.Str::upper(Str::slug($item->sku ?: ('BRG-'.$item->id), '-')),
                            'nominal' => $purchasePrice,
                            'keterangan' => 'Harga beli per PCS / satuan terkecil',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    $multipliers = [
                        'MT' => 1.00,
                        'GT' => 1.04,
                        'DT' => 1.08,
                        'RT' => 1.13,
                    ];

                    foreach ($multipliers as $groupCode => $multiplier) {
                        $group = $groups->get($groupCode);

                        if (! $group) {
                            continue;
                        }

                        DB::table('harga_jual')->updateOrInsert(
                            [
                                'barang_id' => $item->id,
                                'gorup_customer_id' => $group->id,
                            ],
                            [
                                'harga' => $this->roundPrice($sellBase * $multiplier),
                                'berlaku_mulai' => '2026-06-01',
                                'berlaku_sampai' => '2027-06-30',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                });
        });
    }

    private function estimatePurchasePrice(string $name, ?string $sku): int
    {
        $text = Str::lower($name.' '.$sku);

        if (Str::contains($text, ['beras'])) {
            return $this->ricePrice($text);
        }

        if (Str::contains($text, ['gula'])) {
            return $this->sugarPrice($text);
        }

        if (Str::contains($text, ['minyak'])) {
            return $this->cookingOilPrice($text);
        }

        if (Str::contains($text, ['tepung'])) {
            return $this->flourPrice($text);
        }

        if (Str::contains($text, ['telur'])) {
            return $this->eggPrice($text);
        }

        if (Str::contains($text, ['susu'])) {
            return $this->milkPrice($text);
        }

        if (Str::contains($text, ['air mineral', 'alkaline', 'sparkling', 'sport cap'])) {
            return $this->waterPrice($text);
        }

        if (Str::contains($text, ['teh'])) {
            return $this->teaPrice($text);
        }

        if (Str::contains($text, ['mie', 'bihun'])) {
            return $this->noodlePrice($text);
        }

        if (Str::contains($text, ['biskuit', 'wafer', 'cookies', 'cracker', 'roti kering'])) {
            return $this->biscuitPrice($text);
        }

        if (Str::contains($text, ['keripik', 'chiki', 'snack', 'kacang', 'stik', 'makaroni', 'popcorn', 'kerupuk'])) {
            return $this->snackPrice($text);
        }

        return 5000;
    }

    private function snackPrice(string $text): int
    {
        if (Str::contains($text, ['kacang jumbo'])) {
            return 6500;
        }

        $grams = $this->firstNumberBefore($text, 'gr') ?? 90;
        $base = 2600 + ($grams * 18);

        if (Str::contains($text, ['kentang', 'keju', 'pisang coklat'])) {
            $base += 900;
        }

        if (Str::contains($text, ['kacang'])) {
            $base += 700;
        }

        return $this->roundPrice($base);
    }

    private function noodlePrice(string $text): int
    {
        if (Str::contains($text, ['cup'])) {
            return 3600;
        }

        if (Str::contains($text, ['telur kering'])) {
            return 7200;
        }

        if (Str::contains($text, ['bihun'])) {
            return 4200;
        }

        return Str::contains($text, ['seblak', 'rendang']) ? 3000 : 2500;
    }

    private function biscuitPrice(string $text): int
    {
        $grams = $this->firstNumberBefore($text, 'gr') ?? 120;
        $base = 3600 + ($grams * 20);

        if (Str::contains($text, ['butter', 'choco chip', 'gandum', 'oatmeal'])) {
            $base += 1300;
        }

        return $this->roundPrice($base);
    }

    private function teaPrice(string $text): int
    {
        $ml = $this->firstNumberBefore($text, 'ml') ?? 350;
        $base = 2400 + ($ml * 4);

        if (Str::contains($text, ['tarik', 'lychee', 'oolong', 'less sugar'])) {
            $base += 600;
        }

        return $this->roundPrice($base);
    }

    private function waterPrice(string $text): int
    {
        if (Str::contains($text, ['galon'])) {
            return 18000;
        }

        if (Str::contains($text, ['gelas'])) {
            return 650;
        }

        $ml = $this->firstNumberBefore($text, 'ml') ?? 600;
        $base = 900 + ($ml * 1.2);

        if (Str::contains($text, ['alkaline', 'sparkling', 'premium', 'sport cap'])) {
            $base += 900;
        }

        return $this->roundPrice($base);
    }

    private function milkPrice(string $text): int
    {
        if (Str::contains($text, ['bubuk balita'])) {
            return 52000;
        }

        if (Str::contains($text, ['bubuk full cream'])) {
            return 78000;
        }

        if (Str::contains($text, ['kental manis'])) {
            return 10500;
        }

        if (Str::contains($text, ['pasteurisasi'])) {
            return 15000;
        }

        if (Str::contains($text, ['kopi'])) {
            return 6200;
        }

        $ml = $this->firstNumberBefore($text, 'ml') ?? 200;

        return $this->roundPrice(4200 + ($ml * 5));
    }

    private function ricePrice(string $text): int
    {
        if (Str::contains($text, ['ketan'])) {
            return 19000;
        }

        $kg = $this->firstNumberBefore($text, 'kg') ?? 5;
        $perKg = Str::contains($text, ['merah', 'coklat', 'organik']) ? 22000 : 13200;

        if (Str::contains($text, ['pandan', 'kepala', 'premium'])) {
            $perKg += 1500;
        }

        return $this->roundPrice($kg * $perKg);
    }

    private function sugarPrice(string $text): int
    {
        if (Str::contains($text, ['aren', 'merah'])) {
            return 11000;
        }

        return 15500;
    }

    private function cookingOilPrice(string $text): int
    {
        $liters = $this->firstNumberBefore($text, 'l') ?? 1;

        if (Str::contains($text, ['900ml'])) {
            $liters = 0.9;
        }

        $perLiter = Str::contains($text, ['premium', 'refined']) ? 18500 : 16500;

        return $this->roundPrice($liters * $perLiter);
    }

    private function flourPrice(string $text): int
    {
        if (Str::contains($text, ['bumbu'])) {
            return 4500;
        }

        if (Str::contains($text, ['beras', 'tapioka'])) {
            return 7500;
        }

        return Str::contains($text, ['tinggi']) ? 12500 : 10500;
    }

    private function eggPrice(string $text): int
    {
        if (Str::contains($text, ['omega'])) {
            return 33000;
        }

        if (Str::contains($text, ['kampung'])) {
            return 26000;
        }

        if (Str::contains($text, ['puyuh'])) {
            return 9500;
        }

        if (Str::contains($text, ['asin'])) {
            return 18000;
        }

        return 27000;
    }

    private function firstNumberBefore(string $text, string $unit): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*'.preg_quote($unit, '/').'/', $text, $matches)) {
            return (float) str_replace(',', '.', $matches[1]);
        }

        return null;
    }

    private function roundPrice(float $value): int
    {
        return (int) (ceil($value / 100) * 100);
    }
}
