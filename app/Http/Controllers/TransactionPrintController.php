<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Delivery;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Supplier;
use App\Models\WarehouseLoad;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionPrintController extends Controller
{
    public function __invoke(Request $request, string $type, string $id): View
    {
        [$model, $title, $partyRelation] = match ($type) {
            'sales-orders' => [SalesOrder::class, 'Sales Order', 'customer'],
            'sales-invoices' => [SalesInvoice::class, 'Sales Invoice', 'customer'],
            'penjualans' => [Penjualan::class, 'Nota Penjualan', 'customer'],
            'purchase-orders' => [PurchaseOrder::class, 'Purchase Order', 'supplier'],
            'purchase-invoices' => [PurchaseInvoice::class, 'Invoice Pembelian', 'purchaseOrder.supplier'],
            'pembelians' => [Pembelian::class, 'Nota Pembelian', 'supplier'],
            'deliveries' => [Delivery::class, 'Delivery Order', 'salesOrder.customer'],
            'warehouse-loads' => [WarehouseLoad::class, 'Load Barang Gudang', 'delivery.salesOrder.customer'],
            default => abort(404),
        };

        $isOperational = in_array($type, ['deliveries', 'warehouse-loads'], true);
        $transaction = $model::query()->with([
            'details' => fn ($details) => $details->orderBy('id'),
            'details.item.satuan1',
            $partyRelation,
        ])->findOrFail($id);

        if (in_array($type, ['sales-invoices', 'penjualans'], true)) {
            $transaction->load('details.sourceLine.salesOrder:id,doc_no');
        }

        $isLoad = $type === 'warehouse-loads';
        $sources = collect();
        if ($isLoad) {
            $transaction->load(['deliveries.salesOrder.customer', 'deliveries.salesOrder.salesman:id,nama']);
            $sources = $transaction->sourceDeliveries()->keyBy('id');
        }
        $branch = Cabang::find($transaction->cabang_id);
        $isSale = $isOperational || $partyRelation === 'customer';
        $purchaseOrder = match ($type) {
            'purchase-orders' => $transaction,
            'purchase-invoices', 'pembelians' => $transaction->purchaseOrder,
            default => null,
        };
        $party = match ($partyRelation) {
            'customer' => $transaction->customer,
            'supplier' => $transaction->supplier,
            'salesOrder.customer' => $transaction->salesOrder?->customer,
            'delivery.salesOrder.customer' => null,
            default => $purchaseOrder?->supplier ?? Supplier::find($transaction->supplier_id),
        };

        $references = match ($type) {
            'deliveries' => ['Sales Order' => $transaction->salesOrder?->doc_no],
            default => [],
        };

        $lines = $transaction->details->map(function ($detail) use ($isOperational, $isLoad, $transaction) {
            $quantity = (float) $detail->qty;
            $line = [
                'code' => $detail->item?->Kdbrg,
                'name' => $detail->item?->nama ?? 'Barang #'.$detail->barang_id,
                'quantity' => $quantity,
                'unit' => $detail->item?->satuan1?->nama,
            ];

            if ($isLoad) {
                $line['delivery_id'] = $detail->delivery_head_id ?? $transaction->delivery_head_id;
            }
            if ($isOperational) {
                return $line;
            }

            $dpp = (float) $detail->dpp;
            $discount = $dpp * (float) $detail->disc / 100;
            $subtotal = max(0, $dpp - $discount);

            return $line + [
                'source_so' => $detail->relationLoaded('sourceLine') ? $detail->sourceLine?->salesOrder?->doc_no : null,
                'price' => $detail instanceof SalesOrderItem ? $detail->savedUnitPrice() : ($detail->unit_price ?? ($quantity > 0 ? $dpp / $quantity : 0)),
                'dpp' => $dpp,
                'discount_rate' => (float) $detail->disc,
                'discount' => $discount,
                'subtotal' => $subtotal,
                'tax' => $subtotal * (float) $detail->ppn / 100,
                'total' => (float) $detail->total,
            ];
        });

        $printer = $request->user();
        $isAdmin = $printer->isAdmin();

        return view('transactions.print', [
            'title' => $title,
            'transaction' => $transaction,
            'branch' => $branch,
            'partyLabel' => $isSale ? 'Customer' : 'Supplier',
            'party' => $party,
            'references' => $references,
            'isLoad' => $isLoad,
            'sources' => $sources,
            'lineGroups' => $isLoad ? $lines->groupBy('delivery_id') : collect([$lines]),
            'showAmounts' => ! $isOperational,
            'signatures' => match ($type) {
                'deliveries' => ['Pengirim', 'Penanggung Jawab', 'Penerima'],
                'warehouse-loads' => ['Petugas Gudang', 'Penanggung Jawab', 'Pengemudi'],
                default => ['Pembeli', 'Penanggung Jawab', 'Penjual'],
            },
            'status' => $transaction->payment_status ?? $transaction->status,
            'paymentTerm' => $purchaseOrder?->payment_term,
            'dueDate' => $transaction->overdue_date ?? $transaction->due_date,
            'currency' => $purchaseOrder?->currency ?: 'IDR',
            'lines' => $lines,
            'printerLabel' => $isAdmin ? 'Dicetak oleh' : 'NIP Pencetak',
            'printerIdentity' => $isAdmin ? $printer->name : $printer->employee?->nip,
        ]);
    }
}
