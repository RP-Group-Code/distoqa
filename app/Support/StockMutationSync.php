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
use Illuminate\Validation\ValidationException;

class StockMutationSync
{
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
            throw ValidationException::withMessages(['details' => 'Gudang penjualan GDG-M01 belum tersedia untuk cabang ini.']);
        }

        $lines = [];

        if ($salesOrder->status !== 'cancelled') {
            $lines = $salesOrder->details->map(function ($detail) use ($salesOrder, $warehouse): ?array {
                $barangId = (int) $detail->barang_id;
                // The load movement releases the reservation separately.
                $reserveQty = (float) $detail->qty;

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

        $lines = [];

        if (in_array($warehouseLoad->status, ['loaded', 'post'], true)) {
            if (!$sourceWarehouse || !self::isLoadingWarehouseCode($targetWarehouse?->kode)) {
                throw ValidationException::withMessages(['gudang_id' => 'Periksa gudang asal GDG-M01 dan gudang loading untuk cabang ini.']);
            }
            if ($warehouseLoad->details->sum('qty') <= 0) {
                throw ValidationException::withMessages(['details' => 'Isi jumlah muat minimal satu barang.']);
            }
            self::ensureLoadReservations($warehouseLoad, $sourceWarehouse);
            $lines = $warehouseLoad->details->where('qty', '>', 0)->flatMap(function ($detail) use ($warehouseLoad, $sourceWarehouse, $targetWarehouse): array {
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

    private static function ensureLoadReservations(WarehouseLoad $load, Warehouse $source): void
    {
        $details = $load->details->where('qty', '>', 0);
        $deliveryIds = $details->map(fn ($line) => $line->delivery_head_id ?? $load->delivery_head_id);
        $orders = BranchData::table('delivery_head')->whereIn('id', $deliveryIds)->whereNull('deleted_at')
            ->pluck('sales_order_head_id', 'id');
        $groups = $details->groupBy(fn ($line) => $orders->get($line->delivery_head_id ?? $load->delivery_head_id));
        foreach ($groups->sortKeys() as $orderId => $lines) {
            $order = SalesOrder::query()->lockForUpdate()->find($orderId);
            if (! $order || $order->status === 'cancelled') {
                throw ValidationException::withMessages(['details' => 'SO asal muatan tidak tersedia. Periksa DO yang dipilih.']);
            }

            $reservations = StockMovement::where('trx_type', 'sales_order')->where('trx_id', $orderId)
                ->where('gudang_id', $source->id)->lockForUpdate()->get()->groupBy('barang_id');
            $previousLoads = self::loadedQuantitiesBySalesOrder($orderId, $load->id);
            foreach ($lines->groupBy('barang_id') as $itemId => $items) {
                $remaining = round(($reservations->get($itemId)?->sum('qty_out') ?? 0) - $previousLoads->get($itemId, 0), 2);
                $requested = round($items->sum('qty'), 2);
                if ($requested > $remaining) {
                    throw ValidationException::withMessages(['details' =>
                        "Load ditolak. Reservasi SO {$order->doc_no} untuk barang ID {$itemId} tersisa {$remaining}, jumlah muat {$requested}.",
                    ]);
                }
            }
        }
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
            ->orderBy('id')->lockForUpdate()->get();

        if ($trxType === 'warehouse_load' && count($lines) === $existingMovements->count()) {
            $unchanged = $existingMovements->every(function ($entry, $index) use ($lines, $trxType, $trxId) {
                $line = $lines[$index];
                return (int) $entry->barang_id === (int) $line['barang_id']
                    && (int) $entry->gudang_id === (int) $line['gudang_id']
                    && (float) $entry->qty_in === (float) $line['qty_in']
                    && (float) $entry->qty_out === (float) $line['qty_out']
                    && $entry->doc_no === self::generateStockCardDocNo($line['trx_doc_no'], $line['trx_at'], $index + 1, $trxType, $trxId);
            });
            if ($unchanged) {
                return;
            }
        }

        // Apply only the difference. A destination may already have issued part of the load.
        $changes = [];
        foreach ([[-1, $existingMovements], [1, $lines]] as [$sign, $movements]) {
            foreach ($movements as $movement) {
                $item = $movement['barang_id'];
                $warehouse = $movement['gudang_id'];
                $key = "$item-$warehouse";
                $changes[$key] ??= ['barang_id' => $item, 'gudang_id' => $warehouse, 'available' => 0, 'reserved' => 0];
                $effects = self::movementEffects($trxType, $movement['qty_in'], $movement['qty_out']);
                $changes[$key]['available'] += $sign * ($effects['available_in'] - $effects['available_out']);
                $changes[$key]['reserved'] += $sign * ($effects['reserved_in'] - $effects['reserved_out']);
            }
        }

        ksort($changes);
        foreach ($changes as $change) {
            $pair = ['barang_id' => $change['barang_id'], 'gudang_id' => $change['gudang_id']];
            Stock::firstOrCreate($pair, ['qty_available' => 0, 'qty_reserved' => 0, 'qty_damaged' => 0]);
            $stock = Stock::where($pair)->lockForUpdate()->firstOrFail();
            $available = round($stock->qty_available + $change['available'], 2);
            $reserved = round($stock->qty_reserved + $change['reserved'], 2);
            if ($trxType === 'sales_order' && ($available < 0 || $reserved < 0)) {
                $item = $stock->item?->nama ?? "ID {$stock->barang_id}";
                $message = $available < 0
                    ? "Reservasi SO ditolak. Stok tersedia {$item} tersisa {$stock->qty_available}, tambahan yang diminta ".abs($change['available']).'.'
                    : "Reservasi SO untuk {$item} tidak cukup untuk dilepas. Periksa kartu stok.";
                throw ValidationException::withMessages(['details' => $message]);
            }
            if ($trxType === 'warehouse_load' && ($available < 0 || $reserved < 0)) {
                throw ValidationException::withMessages(['details' => 'Mutasi muatan gagal. Periksa stok reservasi gudang asal dan sisa stok di gudang loading.']);
            }
            if ($trxType === 'sales_invoice' && $available < 0) {
                $item = $stock->item?->nama ?? "ID {$stock->barang_id}";
                throw ValidationException::withMessages(['details' => "Stok loading {$item} tidak mencukupi untuk tagihan ini. Periksa sisa muatan dan invoice lain."]);
            }
            $stock->update(['qty_available' => max(0, $available), 'qty_reserved' => max(0, $reserved)]);
        }

        if ($existingMovements->isNotEmpty()) {
            StockMovement::whereKey($existingMovements->modelKeys())->delete();
        }
        foreach (array_values($lines) as $index => $line) {
            StockMovement::query()->create([
                'barang_id' => $line['barang_id'],
                'gudang_id' => $line['gudang_id'],
                'trx_at' => $line['trx_at'],
                'trx_type' => $trxType,
                'trx_id' => $trxId,
                'doc_no' => self::generateStockCardDocNo($line['trx_doc_no'] ?? null, $line['trx_at'], $index + 1, $trxType, $trxId),
                'qty_in' => $line['qty_in'],
                'qty_out' => $line['qty_out'],
                'balance' => 0, // Recalculated in document order below.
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
                (float) $movement->qty_in,
                (float) $movement->qty_out
            );

            return $effects['available_in'] - $effects['available_out'];
        });

        $runningBalance = $openingBalance;

        $movements->each(function (StockMovement $movement) use (&$runningBalance): void {
            $effects = self::movementEffects(
                $movement->trx_type,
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
    private static function movementEffects(string $trxType, float $qtyIn, float $qtyOut): array
    {
        return match ($trxType) {
            'sales_order' => [
                'available_in' => 0,
                'available_out' => $qtyOut,
                'reserved_in' => $qtyOut,
                'reserved_out' => 0,
            ],
            'warehouse_load' => $qtyOut > 0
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

    private static function isLoadingWarehouseCode(?string $warehouseCode): bool
    {
        return is_string($warehouseCode) && str_starts_with($warehouseCode, 'GDG-LD');
    }

    private static function generateStockCardDocNo(?string $transactionDocNo, mixed $trxAt, int $sequence, string $trxType, int $trxId): string
    {
        [$reference, $dateCode] = self::parseStockCardReference($transactionDocNo, $trxAt, $trxType, $trxId);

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
    private static function parseStockCardReference(?string $transactionDocNo, mixed $trxAt, string $trxType, int $trxId): array
    {
        $defaultDateCode = now()->format('ymd');

        if (is_string($transactionDocNo) && preg_match('/^(?<code>[A-Z0-9]+)-[A-Z0-9]+-(?<date>\d{6})-(?<seq>\d{4,5})$/', $transactionDocNo, $matches)) {
            return [$matches['code'].$matches['seq'], $matches['date']];
        }

        $date = $trxAt instanceof \DateTimeInterface ? $trxAt : now();

        return [strtoupper($trxType).'-'.$trxId, $date->format('ymd') ?: $defaultDateCode];
    }

    public static function loadedQuantitiesBySalesOrder(int $salesOrderId, ?int $exceptLoadId = null)
    {
        return BranchData::table('load_barang_head')
            ->join('load_barang_detail', 'load_barang_detail.load_barang_head_id', '=', 'load_barang_head.id')
            ->join('delivery_head', 'delivery_head.id', '=', DB::raw('COALESCE(load_barang_detail.delivery_head_id, load_barang_head.delivery_head_id)'))
            ->where('delivery_head.sales_order_head_id', $salesOrderId)
            ->when($exceptLoadId !== null, fn ($query) => $query->where('load_barang_head.id', '!=', $exceptLoadId))
            ->whereIn('load_barang_head.status', ['loaded', 'post'])
            ->whereNull('load_barang_head.deleted_at')
            ->select('load_barang_detail.barang_id', DB::raw('SUM(load_barang_detail.qty) as qty_loaded'))
            ->groupBy('load_barang_detail.barang_id')
            ->pluck('qty_loaded', 'load_barang_detail.barang_id');
    }
}
