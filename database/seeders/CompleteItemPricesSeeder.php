<?php

namespace Database\Seeders;

use App\Models\GroupCustomer;
use App\Models\Item;
use App\Models\PurchasePrice;
use App\Models\SalesPrice;
use Illuminate\Database\Seeder;

class CompleteItemPricesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $groupMultipliers = [
            'MT' => 1.28,
            'GT' => 1.33,
            'DT' => 1.38,
            'RT' => 1.45,
        ];

        $groupCustomers = GroupCustomer::query()
            ->whereIn('kode', array_keys($groupMultipliers))
            ->get(['id', 'kode']);

        Item::query()
            ->orderBy('id')
            ->get(['id', 'sku', 'nama', 'harga_beli'])
            ->each(function (Item $item) use ($groupCustomers, $groupMultipliers, $now): void {
                $purchasePrice = $this->resolvePurchasePrice($item);

                $existingPurchasePrice = PurchasePrice::query()
                    ->where('barang_id', $item->id)
                    ->orderBy('id')
                    ->first();

                if ($existingPurchasePrice) {
                    $existingPurchasePrice->update([
                        'nominal' => $purchasePrice,
                        'keterangan' => $existingPurchasePrice->keterangan ?: 'Auto generated from item purchase price',
                    ]);
                } else {
                    PurchasePrice::create([
                        'barang_id' => $item->id,
                        'kode_harga' => $this->purchasePriceCode($item),
                        'nominal' => $purchasePrice,
                        'keterangan' => 'Auto generated from item purchase price',
                    ]);
                }

                foreach ($groupCustomers as $groupCustomer) {
                    $existingSalesPrice = SalesPrice::query()
                        ->where('barang_id', $item->id)
                        ->where('gorup_customer_id', $groupCustomer->id)
                        ->exists();

                    if ($existingSalesPrice) {
                        continue;
                    }

                    $multiplier = $groupMultipliers[$groupCustomer->kode] ?? 1.30;

                    SalesPrice::create([
                        'barang_id' => $item->id,
                        'gorup_customer_id' => $groupCustomer->id,
                        'harga' => $this->roundSalesPrice($purchasePrice * $multiplier),
                        'berlaku_mulai' => $now->toDateString(),
                        'berlaku_sampai' => null,
                    ]);
                }
            });
    }

    private function resolvePurchasePrice(Item $item): float
    {
        $basePrice = (float) ($item->harga_beli ?? 0);

        if ($basePrice > 0) {
            return $basePrice;
        }

        return 1000;
    }

    private function purchasePriceCode(Item $item): string
    {
        $suffix = $item->sku ?: str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);

        return 'HB-'.strtoupper($suffix);
    }

    private function roundSalesPrice(float $price): float
    {
        return (float) (ceil($price / 100) * 100);
    }
}
