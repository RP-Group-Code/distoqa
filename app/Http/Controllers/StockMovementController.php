<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Pembelian;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseLoad;
use Illuminate\Contracts\View\View;

class StockMovementController extends Controller
{
    public function index(): View
    {
        $stockMovements = StockMovement::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama'])
            ->orderByDesc('trx_at')
            ->orderByDesc('id')
            ->get();

        return view('stock-movements.index', compact('stockMovements'));
    }

    public function show(StockMovement $stockMovement): View
    {
        $movementGroup = StockMovement::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama,kode'])
            ->where('trx_type', $stockMovement->trx_type)
            ->where('trx_id', $stockMovement->trx_id)
            ->orderBy('trx_at')
            ->orderBy('id')
            ->get();

        $sourceTransaction = $this->resolveSourceTransaction($stockMovement->trx_type, (int) $stockMovement->trx_id);
        $transactionItems = $this->resolveTransactionItems($stockMovement->trx_type, (int) $stockMovement->trx_id);
        $documentHistory = $this->resolveDocumentHistory($stockMovement->trx_type, $sourceTransaction);
        $latestTransactionDocument = $this->resolveLatestTransactionDocument($documentHistory, $sourceTransaction);
        $warehouseFlow = $this->resolveWarehouseFlow($stockMovement->trx_type, $sourceTransaction, $stockMovement);

        return view('stock-movements.show', compact(
            'stockMovement',
            'movementGroup',
            'sourceTransaction',
            'transactionItems',
            'documentHistory',
            'latestTransactionDocument',
            'warehouseFlow'
        ));
    }

    private function resolveSourceTransaction(string $transactionType, int $transactionId): mixed
    {
        return match ($transactionType) {
            'purchase_invoice' => PurchaseInvoice::query()
                ->with([
                    'purchaseOrder:id,doc_no,status',
                    'pembelian:id,purchase_invoice_head_id,doc_no,status',
                ])
                ->find($transactionId),
            'sales_order' => SalesOrder::query()->find($transactionId),
            'warehouse_load' => WarehouseLoad::query()
                ->with([
                    'delivery:id,doc_no,status,sales_order_head_id',
                    'warehouse:id,nama,kode',
                    'salesInvoices:id,load_barang_head_id,doc_no,payment_status,penjualan_head_id',
                ])
                ->find($transactionId),
            'sales_invoice' => SalesInvoice::query()
                ->with([
                    'warehouseLoad:id,doc_no,delivery_head_id,gudang_id',
                    'warehouseLoad.warehouse:id,nama,kode',
                    'warehouseLoad.delivery:id,doc_no,sales_order_head_id',
                    'penjualan:id,sales_invoice_head_id,doc_no,status',
                ])
                ->find($transactionId),
            default => null,
        };
    }

    private function resolveTransactionItems(string $transactionType, int $transactionId)
    {
        return match ($transactionType) {
            'purchase_invoice' => PurchaseInvoice::query()
                ->with(['details.item:id,nama,sku'])
                ->find($transactionId)
                ?->details
                ?->map(fn ($detail) => [
                    'name' => $detail->item?->nama ?? '-',
                    'sku' => $detail->item?->sku,
                    'qty' => (float) $detail->qty,
                ]) ?? collect(),
            'sales_order' => SalesOrder::query()
                ->with(['details.item:id,nama,sku'])
                ->find($transactionId)
                ?->details
                ?->map(fn ($detail) => [
                    'name' => $detail->item?->nama ?? '-',
                    'sku' => $detail->item?->sku,
                    'qty' => (float) $detail->qty,
                ]) ?? collect(),
            'warehouse_load' => WarehouseLoad::query()
                ->with(['details.item:id,nama,sku'])
                ->find($transactionId)
                ?->details
                ?->map(fn ($detail) => [
                    'name' => $detail->item?->nama ?? '-',
                    'sku' => $detail->item?->sku,
                    'qty' => (float) $detail->qty,
                ]) ?? collect(),
            'sales_invoice' => SalesInvoice::query()
                ->with(['details.item:id,nama,sku'])
                ->find($transactionId)
                ?->details
                ?->map(fn ($detail) => [
                    'name' => $detail->item?->nama ?? '-',
                    'sku' => $detail->item?->sku,
                    'qty' => (float) $detail->qty,
                ]) ?? collect(),
            default => collect(),
        };
    }

    private function resolveDocumentHistory(string $transactionType, mixed $sourceTransaction): array
    {
        if (! $sourceTransaction) {
            return [];
        }

        return match ($transactionType) {
            'purchase_invoice' => array_values(array_filter([
                [
                    'label' => 'Purchase Order',
                    'doc_no' => $sourceTransaction->purchaseOrder?->doc_no,
                    'status' => $sourceTransaction->purchaseOrder?->status,
                ],
                [
                    'label' => 'Invoice Pembelian',
                    'doc_no' => $sourceTransaction->doc_no,
                    'status' => $sourceTransaction->status,
                ],
                [
                    'label' => 'Data Pembelian',
                    'doc_no' => $sourceTransaction->pembelian?->doc_no,
                    'status' => $sourceTransaction->pembelian?->status,
                ],
            ], fn ($row) => ! empty($row['doc_no']))),
            'sales_order' => array_values(array_filter([
                [
                    'label' => 'Sales Order',
                    'doc_no' => $sourceTransaction->doc_no,
                    'status' => $sourceTransaction->status,
                ],
                $this->deliveryHistoryRowForSalesOrder((int) $sourceTransaction->id),
                $this->loadHistoryRowForSalesOrder((int) $sourceTransaction->id),
                $this->salesInvoiceHistoryRowForSalesOrder((int) $sourceTransaction->id),
            ], fn ($row) => ! empty($row['doc_no'] ?? null))),
            'warehouse_load' => array_values(array_filter([
                $this->salesOrderHistoryRow((int) ($sourceTransaction->delivery?->sales_order_head_id ?? 0)),
                [
                    'label' => 'Delivery Order',
                    'doc_no' => $sourceTransaction->delivery?->doc_no,
                    'status' => $sourceTransaction->delivery?->status,
                ],
                [
                    'label' => 'Load Gudang',
                    'doc_no' => $sourceTransaction->doc_no,
                    'status' => $sourceTransaction->status,
                ],
                $this->salesInvoiceHistoryRowForLoad((int) $sourceTransaction->id),
            ], fn ($row) => ! empty($row['doc_no'] ?? null))),
            'sales_invoice' => array_values(array_filter([
                $this->salesOrderHistoryRow((int) ($sourceTransaction->warehouseLoad?->delivery?->sales_order_head_id ?? 0)),
                [
                    'label' => 'Delivery Order',
                    'doc_no' => $sourceTransaction->warehouseLoad?->delivery?->doc_no,
                    'status' => $sourceTransaction->warehouseLoad?->delivery?->status,
                ],
                [
                    'label' => 'Load Gudang',
                    'doc_no' => $sourceTransaction->warehouseLoad?->doc_no,
                    'status' => $sourceTransaction->warehouseLoad?->status,
                ],
                [
                    'label' => 'Sales Invoice',
                    'doc_no' => $sourceTransaction->doc_no,
                    'status' => $sourceTransaction->payment_status,
                ],
                [
                    'label' => 'Data Penjualan',
                    'doc_no' => $sourceTransaction->penjualan?->doc_no,
                    'status' => $sourceTransaction->penjualan?->status,
                ],
            ], fn ($row) => ! empty($row['doc_no'] ?? null))),
            default => [],
        };
    }

    private function deliveryHistoryRowForSalesOrder(int $salesOrderId): ?array
    {
        $delivery = Delivery::query()
            ->where('sales_order_head_id', $salesOrderId)
            ->latest('id')
            ->first(['doc_no', 'status']);

        return $delivery
            ? ['label' => 'Delivery Order', 'doc_no' => $delivery->doc_no, 'status' => $delivery->status]
            : null;
    }

    private function loadHistoryRowForSalesOrder(int $salesOrderId): ?array
    {
        $load = WarehouseLoad::query()
            ->whereHas('delivery', function ($query) use ($salesOrderId) {
                $query->where('sales_order_head_id', $salesOrderId);
            })
            ->latest('id')
            ->first(['doc_no', 'status']);

        return $load
            ? ['label' => 'Load Gudang', 'doc_no' => $load->doc_no, 'status' => $load->status]
            : null;
    }

    private function salesInvoiceHistoryRowForSalesOrder(int $salesOrderId): ?array
    {
        $salesInvoice = SalesInvoice::query()
            ->whereHas('warehouseLoad', function ($query) use ($salesOrderId) {
                $query->whereHas('delivery', function ($deliveryQuery) use ($salesOrderId) {
                    $deliveryQuery->where('sales_order_head_id', $salesOrderId);
                });
            })
            ->latest('id')
            ->first(['doc_no', 'payment_status']);

        return $salesInvoice
            ? ['label' => 'Sales Invoice', 'doc_no' => $salesInvoice->doc_no, 'status' => $salesInvoice->payment_status]
            : null;
    }

    private function salesInvoiceHistoryRowForLoad(int $loadId): ?array
    {
        $salesInvoice = SalesInvoice::query()
            ->where('load_barang_head_id', $loadId)
            ->latest('id')
            ->first(['doc_no', 'payment_status']);

        return $salesInvoice
            ? ['label' => 'Sales Invoice', 'doc_no' => $salesInvoice->doc_no, 'status' => $salesInvoice->payment_status]
            : null;
    }

    private function salesOrderHistoryRow(int $salesOrderId): ?array
    {
        if ($salesOrderId <= 0) {
            return null;
        }

        $salesOrder = SalesOrder::query()->find($salesOrderId, ['doc_no', 'status']);

        return $salesOrder
            ? ['label' => 'Sales Order', 'doc_no' => $salesOrder->doc_no, 'status' => $salesOrder->status]
            : null;
    }

    private function resolveLatestTransactionDocument(array $documentHistory, mixed $sourceTransaction): array
    {
        $latest = collect($documentHistory)
            ->filter(fn ($row) => ! empty($row['doc_no'] ?? null))
            ->last();

        if ($latest) {
            return $latest;
        }

        return [
            'label' => 'Dokumen Transaksi',
            'doc_no' => $sourceTransaction?->doc_no ?? '-',
            'status' => $sourceTransaction?->status ?? $sourceTransaction?->payment_status ?? '-',
        ];
    }

    private function resolveWarehouseFlow(string $transactionType, mixed $sourceTransaction, StockMovement $stockMovement): array
    {
        $masterWarehouse = Warehouse::query()
            ->where('kode', 'GDG-M01')
            ->first(['id', 'kode', 'nama']);

        $masterLabel = $this->formatWarehouseLabel($masterWarehouse?->nama, $masterWarehouse?->kode);
        $movementWarehouseLabel = $this->formatWarehouseLabel($stockMovement->warehouse?->nama, $stockMovement->warehouse?->kode);

        return match ($transactionType) {
            'purchase_invoice' => [
                'source' => $masterLabel,
                'target' => $masterLabel,
            ],
            'sales_order' => [
                'source' => $masterLabel,
                'target' => $masterLabel,
            ],
            'warehouse_load' => [
                'source' => $masterLabel,
                'target' => $this->formatWarehouseLabel(
                    $sourceTransaction?->warehouse?->nama ?? $stockMovement->warehouse?->nama,
                    $sourceTransaction?->warehouse?->kode ?? $stockMovement->warehouse?->kode
                ),
            ],
            'sales_invoice' => [
                'source' => $this->formatWarehouseLabel(
                    $sourceTransaction?->warehouseLoad?->warehouse?->nama ?? $stockMovement->warehouse?->nama,
                    $sourceTransaction?->warehouseLoad?->warehouse?->kode ?? $stockMovement->warehouse?->kode
                ),
                'target' => 'Keluar Penjualan',
            ],
            default => [
                'source' => $movementWarehouseLabel,
                'target' => $movementWarehouseLabel,
            ],
        };
    }

    private function formatWarehouseLabel(?string $name, ?string $code): string
    {
        if (! $name && ! $code) {
            return '-';
        }

        if ($name && $code) {
            return $name.' ('.$code.')';
        }

        return $name ?: $code ?: '-';
    }
}
