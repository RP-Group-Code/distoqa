<?php

namespace App\Support;

use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseLoad;
use Illuminate\Support\Facades\DB;

class StockMutationSync
{
    /**
     * @var array<int, string|null>
     */
    private static array $warehouseCodeCache = [];

    public static function syncPurchaseInvoice(PurchaseInvoice $purchaseInvoice): void
    {
        $purchaseInvoice->loadMissing('details');

        $warehouse = self::findWarehouseByCode('GDG-M01');

        if (! $warehouse) {
            return;
        }

        $lines = [];

        if (in_array($purchaseInvoice->status, ['approved', 'post'], true)) {
            $lines = $purchaseInvoice->details->map(function ($detail) use ($purchaseInvoice, $warehouse): array {
                return [
                    'trx_type' => 'purchase_invoice',
                    'trx_doc_no' => $purchaseInvoice->doc_no,
                    'barang_id' => (int) $detail->barang_id,
                    'gudang_id' => (int) $warehouse->id,
                    'trx_at' => $purchaseInvoice->updated_at ?? $purchaseInvoice->created_at ?? now(),
                    'qty_in' => (float) $detail->qty,
                    'qty_out' => 0,
                ];
            })->all();
        }

        self::syncTransaction('purchase_invoice', (int) $purchaseInvoice->id, $lines);
    }

    public static function syncSalesOrder(SalesOrder $salesOrder): void
    {
        $salesOrder->loadMissing('details');

        $warehouse = self::findWarehouseByCode('GDG-M01');

        if (! $warehouse) {
            return;
        }

        $lines = [];

        if ($salesOrder->status !== 'cancelled') {
            $loadedQuantities = self::loadedQuantitiesBySalesOrder((int) $salesOrder->id);

            $lines = $salesOrder->details->map(function ($detail) use ($salesOrder, $warehouse, $loadedQuantities): ?array {
                $barangId = (int) $detail->barang_id;
                $reserveQty = max(0, (float) $detail->qty - (float) $loadedQuantities->get($barangId, 0));

                if ($reserveQty <= 0) {
                    return null;
                }

                return [
                    'trx_type' => 'sales_order',
                    'trx_doc_no' => $salesOrder->doc_no,
                    'barang_id' => $barangId,
                    'gudang_id' => (int) $warehouse->id,
                    'trx_at' => $salesOrder->updated_at ?? $salesOrder->created_at ?? now(),
                    'qty_in' => 0,
                    'qty_out' => $reserveQty,
                ];
            })->filter()->values()->all();
        }

        self::syncTransaction('sales_order', (int) $salesOrder->id, $lines);
    }

    public static function syncWarehouseLoad(WarehouseLoad $warehouseLoad): void
    {
        $warehouseLoad->loadMissing('details');

        $sourceWarehouse = self::findWarehouseByCode('GDG-M01');
        $targetWarehouse = $warehouseLoad->warehouse()
            ->withTrashed()
            ->first(['id', 'kode', 'nama']);

        if (! $sourceWarehouse || ! $targetWarehouse || ! self::isLoadingWarehouseCode($targetWarehouse->kode ?? null)) {
            self::syncTransaction('warehouse_load', (int) $warehouseLoad->id, []);
            return;
        }

        $lines = [];

        if (in_array($warehouseLoad->status, ['loaded', 'post'], true)) {
            $lines = $warehouseLoad->details->flatMap(function ($detail) use ($warehouseLoad, $sourceWarehouse, $targetWarehouse): array {
                $qty = (float) $detail->qty;

                return [[
                    'trx_type' => 'warehouse_load',
                    'trx_doc_no' => $warehouseLoad->doc_no,
                    'barang_id' => (int) $detail->barang_id,
                    'gudang_id' => (int) $sourceWarehouse->id,
                    'trx_at' => $warehouseLoad->updated_at ?? $warehouseLoad->created_at ?? now(),
                    'qty_in' => 0,
                    'qty_out' => $qty,
                ], [
                    'trx_type' => 'warehouse_load',
                    'trx_doc_no' => $warehouseLoad->doc_no,
                    'barang_id' => (int) $detail->barang_id,
                    'gudang_id' => (int) $targetWarehouse->id,
                    'trx_at' => $warehouseLoad->updated_at ?? $warehouseLoad->created_at ?? now(),
                    'qty_in' => $qty,
                    'qty_out' => 0,
                ]];
            })->all();
        }

        self::syncTransaction('warehouse_load', (int) $warehouseLoad->id, $lines);
    }

    public static function syncSalesInvoice(SalesInvoice $salesInvoice): void
    {
        $salesInvoice->loadMissing(['details', 'warehouseLoad']);

        $targetWarehouse = $salesInvoice->warehouseLoad?->warehouse()
            ->withTrashed()
            ->first(['id', 'kode', 'nama']);

        if (! $targetWarehouse || ! self::isLoadingWarehouseCode($targetWarehouse->kode ?? null)) {
            self::syncTransaction('sales_invoice', (int) $salesInvoice->id, []);
            return;
        }

        $lines = [];

        if (in_array($salesInvoice->payment_status, ['paid', 'partial_paid'], true)) {
            $lines = $salesInvoice->details->map(function ($detail) use ($salesInvoice, $targetWarehouse): array {
                return [
                    'trx_type' => 'sales_invoice',
                    'trx_doc_no' => $salesInvoice->doc_no,
                    'barang_id' => (int) $detail->barang_id,
                    'gudang_id' => (int) $targetWarehouse->id,
                    'trx_at' => $salesInvoice->updated_at ?? $salesInvoice->created_at ?? now(),
                    'qty_in' => 0,
                    'qty_out' => (float) $detail->qty,
                ];
            })->all();
        }

        self::syncTransaction('sales_invoice', (int) $salesInvoice->id, $lines);
    }

    public static function clearTransaction(string $trxType, int $trxId): void
    {
        self::syncTransaction($trxType, $trxId, []);
    }

    /**
     * @param array<int, array{trx_type:string, trx_doc_no:string|null, barang_id:int, gudang_id:int, trx_at:mixed, qty_in:float|int, qty_out:float|int}> $lines
     */
    private static function syncTransaction(string $trxType, int $trxId, array $lines): void
    {
        $existingMovements = StockMovement::query()
            ->where('trx_type', $trxType)
            ->where('trx_id', $trxId)
            ->get();

        foreach ($existingMovements as $movement) {
            $stock = Stock::query()->firstOrCreate(
                [
                    'barang_id' => $movement->barang_id,
                    'gudang_id' => $movement->gudang_id,
                ],
                [
                    'qty_available' => 0,
                    'qty_reserved' => 0,
                    'qty_damaged' => 0,
                ]
            );

            $effects = self::movementEffects(
                $movement->trx_type,
                (int) $movement->gudang_id,
                (float) $movement->qty_in,
                (float) $movement->qty_out
            );

            $stock->qty_available = max(0, (float) $stock->qty_available - $effects['available_in'] + $effects['available_out']);
            $stock->qty_reserved = max(0, (float) $stock->qty_reserved - $effects['reserved_in'] + $effects['reserved_out']);
            $stock->save();
        }

        if ($existingMovements->isNotEmpty()) {
            StockMovement::query()
                ->whereIn('id', $existingMovements->pluck('id')->all())
                ->delete();
        }

        foreach (array_values($lines) as $index => $line) {
            $stock = Stock::query()->firstOrCreate(
                [
                    'barang_id' => $line['barang_id'],
                    'gudang_id' => $line['gudang_id'],
                ],
                [
                    'qty_available' => 0,
                    'qty_reserved' => 0,
                    'qty_damaged' => 0,
                ]
            );

            $effects = self::movementEffects(
                $line['trx_type'],
                (int) $line['gudang_id'],
                (float) $line['qty_in'],
                (float) $line['qty_out']
            );

            $stock->qty_available = max(0, (float) $stock->qty_available + $effects['available_in'] - $effects['available_out']);
            $stock->qty_reserved = max(0, (float) $stock->qty_reserved + $effects['reserved_in'] - $effects['reserved_out']);
            $stock->save();

            StockMovement::query()->create([
                'barang_id' => $line['barang_id'],
                'gudang_id' => $line['gudang_id'],
                'trx_at' => $line['trx_at'],
                'trx_type' => $trxType,
                'trx_id' => $trxId,
                'doc_no' => self::generateStockCardDocNo($line['trx_doc_no'] ?? null, $line['trx_at'], $index + 1),
                'qty_in' => $line['qty_in'],
                'qty_out' => $line['qty_out'],
                'balance' => $stock->qty_available,
            ]);
        }

        $affectedPairs = collect($lines)
            ->map(fn (array $line) => $line['barang_id'].'-'.$line['gudang_id']);

        $affectedPairs = $affectedPairs
            ->merge($existingMovements->map(fn ($movement) => $movement->barang_id.'-'.$movement->gudang_id))
            ->unique()
            ->values();

        foreach ($affectedPairs as $pair) {
            [$barangId, $gudangId] = array_map('intval', explode('-', $pair));
            self::recalculateBalances($barangId, $gudangId);
        }
    }

    private static function recalculateBalances(int $barangId, int $gudangId): void
    {
        $stock = Stock::query()
            ->where('barang_id', $barangId)
            ->where('gudang_id', $gudangId)
            ->first();

        $movements = StockMovement::query()
            ->where('barang_id', $barangId)
            ->where('gudang_id', $gudangId)
            ->orderBy('trx_at')
            ->orderBy('id')
            ->get();

        if (! $stock || $movements->isEmpty()) {
            return;
        }

        $openingBalance = (float) $stock->qty_available - $movements->sum(function ($movement) {
            $effects = self::movementEffects(
                $movement->trx_type,
                (int) $movement->gudang_id,
                (float) $movement->qty_in,
                (float) $movement->qty_out
            );

            return $effects['available_in'] - $effects['available_out'];
        });

        $runningBalance = $openingBalance;

        $movements->each(function (StockMovement $movement) use (&$runningBalance): void {
            $effects = self::movementEffects(
                $movement->trx_type,
                (int) $movement->gudang_id,
                (float) $movement->qty_in,
                (float) $movement->qty_out
            );

            $runningBalance += $effects['available_in'] - $effects['available_out'];

            if ((float) $movement->balance !== $runningBalance) {
                $movement->balance = $runningBalance;
                $movement->save();
            }
        });
    }

    private static function findWarehouseByCode(string $code): ?Warehouse
    {
        return Warehouse::query()
            ->where('kode', $code)
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array{available_in:float, available_out:float, reserved_in:float, reserved_out:float}
     */
    private static function movementEffects(string $trxType, int $warehouseId, float $qtyIn, float $qtyOut): array
    {
        $warehouseCode = self::warehouseCode($warehouseId);

        return match ($trxType) {
            'sales_order' => [
                'available_in' => 0,
                'available_out' => $qtyOut,
                'reserved_in' => $qtyOut,
                'reserved_out' => 0,
            ],
            'warehouse_load' => $warehouseCode === 'GDG-M01'
                ? [
                    'available_in' => 0,
                    'available_out' => 0,
                    'reserved_in' => 0,
                    'reserved_out' => $qtyOut,
                ]
                : [
                    'available_in' => $qtyIn,
                    'available_out' => $qtyOut,
                    'reserved_in' => 0,
                    'reserved_out' => 0,
                ],
            'sales_invoice' => [
                'available_in' => 0,
                'available_out' => $qtyOut,
                'reserved_in' => 0,
                'reserved_out' => 0,
            ],
            default => [
                'available_in' => $qtyIn,
                'available_out' => $qtyOut,
                'reserved_in' => 0,
                'reserved_out' => 0,
            ],
        };
    }

    private static function warehouseCode(int $warehouseId): ?string
    {
        if (! array_key_exists($warehouseId, self::$warehouseCodeCache)) {
            self::$warehouseCodeCache[$warehouseId] = Warehouse::query()
                ->whereKey($warehouseId)
                ->value('kode');
        }

        return self::$warehouseCodeCache[$warehouseId];
    }

    private static function isLoadingWarehouseCode(?string $warehouseCode): bool
    {
        return is_string($warehouseCode) && str_starts_with($warehouseCode, 'GDG-LD');
    }

    private static function generateStockCardDocNo(?string $transactionDocNo, mixed $trxAt, int $sequence): string
    {
        [$reference, $dateCode] = self::parseStockCardReference($transactionDocNo, $trxAt);

        return sprintf(
            'SKT-%s-DQA-%s-%s',
            $reference,
            $dateCode,
            str_pad((string) $sequence, 5, '0', STR_PAD_LEFT)
        );
    }

    /**
     * @return array{0:string,1:string}
     */
    private static function parseStockCardReference(?string $transactionDocNo, mixed $trxAt): array
    {
        $defaultDateCode = now()->format('ymd');

        if (is_string($transactionDocNo) && preg_match('/^(?<code>[A-Z0-9]+)-[A-Z0-9]+-(?<date>\d{6})-(?<seq>\d{4,5})$/', $transactionDocNo, $matches)) {
            return [$matches['code'].$matches['seq'], $matches['date']];
        }

        $date = $trxAt instanceof \DateTimeInterface ? $trxAt : now();

        return ['TRX0000', $date->format('ymd') ?: $defaultDateCode];
    }

    public static function loadedQuantitiesBySalesOrder(int $salesOrderId)
    {
        return BranchData::table('load_barang_head')
            ->join('load_barang_detail', 'load_barang_detail.load_barang_head_id', '=', 'load_barang_head.id')
            ->join('delivery_head', 'delivery_head.id', '=', DB::raw('COALESCE(load_barang_detail.delivery_head_id, load_barang_head.delivery_head_id)'))
            ->where('delivery_head.sales_order_head_id', $salesOrderId)
            ->whereIn('load_barang_head.status', ['loaded', 'post'])
            ->whereNull('load_barang_head.deleted_at')
            ->select('load_barang_detail.barang_id', DB::raw('SUM(load_barang_detail.qty) as qty_loaded'))
            ->groupBy('load_barang_detail.barang_id')
            ->pluck('qty_loaded', 'load_barang_detail.barang_id');
    }
}
