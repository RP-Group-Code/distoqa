<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Penjualan;
use App\Models\SalesInvoice;
use App\Models\WarehouseLoad;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
use App\Support\StockMutationSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesInvoiceController extends Controller
{
    public function index(): View
    {
        $detailTotals = DB::table('sales_invoice_detail')
            ->selectRaw("
                sales_invoice_head_id,
                COUNT(*) as detail_rows,
                COALESCE(SUM(dpp), 0) as total_dpp,
                COALESCE(SUM(dpp * disc / 100), 0) as total_disc,
                COALESCE(SUM((dpp - (dpp * disc / 100)) * ppn / 100), 0) as total_ppn,
                COALESCE(SUM(total), 0) as grand_total
            ")
            ->groupBy('sales_invoice_head_id');

        $salesInvoices = SalesInvoice::query()
            ->with(['customer', 'warehouseLoad'])
            ->leftJoinSub($detailTotals, 'detail_totals', function ($join) {
                $join->on('detail_totals.sales_invoice_head_id', '=', 'sales_invoice_head.id');
            })
            ->select('sales_invoice_head.*')
            ->selectRaw('COALESCE(detail_totals.detail_rows, 0) as details_count')
            ->selectRaw('COALESCE(detail_totals.total_dpp, 0) as total_dpp')
            ->selectRaw('COALESCE(detail_totals.total_disc, 0) as total_disc')
            ->selectRaw('COALESCE(detail_totals.total_ppn, 0) as total_ppn')
            ->selectRaw('COALESCE(detail_totals.grand_total, 0) as grand_total')
            ->latest()
            ->get();
        $paymentStatusOptions = ['draft', 'unpaid', 'partial_paid', 'paid', 'overdue', 'cancelled', 'post'];

        return view('sales-invoices.index', compact('salesInvoices', 'paymentStatusOptions'));
    }

    public function create(): View
    {
        return view('sales-invoices.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $loadId = $request->validate(['load_barang_head_id' => ['required', 'integer']])['load_barang_head_id'];

        DB::transaction(function () use ($request, $loadId): void {
            $this->lockInvoiceLoads([], [(int) $loadId]);
            $validated = $this->validateSalesInvoice($request);
            $salesInvoice = SalesInvoice::create([
                'customer_id' => $validated['customer_id'],
                'load_barang_head_id' => $validated['load_barang_head_id'],
                'doc_no' => $this->generateDocNo(),
                'payment_status' => 'draft',
            ]);

            $salesInvoice->details()->createMany($validated['details']);
            StockMutationSync::syncSalesInvoice($salesInvoice->fresh(['details', 'warehouseLoad']));

            $this->syncFinalSalesFromInvoices([$salesInvoice->id]);
        }, 3);

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', 'Sales Invoice berhasil ditambahkan.');
    }

    public function edit(SalesInvoice $salesInvoice): View
    {
        TransactionEditLock::ensureEditable($salesInvoice->payment_status);

        return view('sales-invoices.edit', array_merge(
            [
                'salesInvoice' => $salesInvoice->load('details'),
                'docNo' => $salesInvoice->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, SalesInvoice $salesInvoice): RedirectResponse
    {
        TransactionEditLock::ensureEditable($salesInvoice->payment_status);
        $loadId = $request->validate(['load_barang_head_id' => ['required', 'integer']])['load_barang_head_id'];
        DB::transaction(function () use ($request, $salesInvoice, $loadId): void {
            $salesInvoice = $this->lockInvoiceLoads([$salesInvoice->id], [$salesInvoice->load_barang_head_id, (int) $loadId])->get($salesInvoice->id);
            abort_unless($salesInvoice, 404);
            TransactionEditLock::ensureEditable($salesInvoice->payment_status);

            $validated = $this->validateSalesInvoice($request, $salesInvoice);

            $salesInvoice->update([
                'customer_id' => $validated['customer_id'],
                'load_barang_head_id' => $validated['load_barang_head_id'],
                'payment_status' => $validated['payment_status'],
            ]);

            $salesInvoice->details()->delete();

            $salesInvoice->details()->createMany($validated['details']);
            StockMutationSync::syncSalesInvoice($salesInvoice->fresh(['details', 'warehouseLoad']));

            if ($validated['payment_status'] === 'paid') {
                $this->markWarehouseLoadsAsPosted([$validated['load_barang_head_id']]);
            }

            $this->syncFinalSalesFromInvoices([$salesInvoice->id]);
        }, 3);

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', 'Sales Invoice berhasil diubah.');
    }

    public function destroy(SalesInvoice $salesInvoice): RedirectResponse
    {
        try {
            DB::transaction(function () use ($salesInvoice): void {
                $salesInvoice = $this->lockInvoiceLoads([$salesInvoice->id], [$salesInvoice->load_barang_head_id])->get($salesInvoice->id);
                abort_unless($salesInvoice, 404);
                TransactionEditLock::ensureDeletable($salesInvoice->payment_status);
                StockMutationSync::clearTransaction('sales_invoice', (int) $salesInvoice->id);
                $salesInvoice->delete();
            }, 3);

            return redirect()
                ->route('sales-invoices.index')
                ->with('success', 'Sales Invoice berhasil dihapus.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('sales-invoices.index')
                ->with('error', 'Sales Invoice tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:sales_invoice_head,id'],
            'payment_status' => ['required', Rule::in(['draft', 'unpaid', 'partial_paid', 'paid', 'overdue', 'cancelled', 'post'])],
        ]);

        $loadIds = SalesInvoice::whereKey($validated['ids'])->pluck('load_barang_head_id')->all();
        DB::transaction(function () use ($validated, $loadIds): void {
            $this->lockInvoiceLoads($validated['ids'], $loadIds);
            TransactionEditLock::ensureBulkEditable(SalesInvoice::query(), $validated['ids'], 'payment_status');

            if (in_array($validated['payment_status'], ['paid', 'partial_paid', 'post'], true)
                && SalesInvoice::whereKey($validated['ids'])
                    ->whereHas('details', fn ($query) => $query->whereNull('sales_order_detail_id'))->exists()) {
                throw ValidationException::withMessages(['details' => 'Buka dan simpan kembali draft invoice lama untuk memverifikasi harga SO.']);
            }

            $warehouseLoadIds = SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->pluck('load_barang_head_id')
                ->filter()
                ->all();

            SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->update(['payment_status' => $validated['payment_status']]);

            if ($validated['payment_status'] !== 'cancelled') {
                foreach (SalesInvoice::with(['details', 'warehouseLoad'])->whereKey($validated['ids'])->get() as $invoice) {
                    if (! $invoice->warehouseLoad) {
                        throw ValidationException::withMessages(['details' => 'Muatan asal invoice tidak tersedia. Periksa kembali invoice yang dipilih.']);
                    }
                    $this->ensureInvoiceCapacity($invoice->warehouseLoad, (int) $invoice->customer_id, $invoice->details->toArray(), $invoice->id);
                }
            }

            if ($validated['payment_status'] === 'paid') {
                $this->markWarehouseLoadsAsPosted($warehouseLoadIds);
            }

            SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->with(['details', 'warehouseLoad'])
                ->get()
                ->each(fn (SalesInvoice $salesInvoice) => StockMutationSync::syncSalesInvoice($salesInvoice));

            $this->syncFinalSalesFromInvoices($validated['ids']);
        }, 3);

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', count($validated['ids']).' Sales Invoice berhasil diubah status.');
    }

    protected function validateSalesInvoice(Request $request, ?SalesInvoice $salesInvoice = null): array
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'load_barang_head_id' => [
                'required',
                Rule::exists('load_barang_head', 'id')
                    ->where(fn ($query) => $query->where('status', 'loaded')->whereNull('deleted_at')),
            ],
            'payment_status' => ['required', Rule::in(['draft', 'unpaid', 'partial_paid', 'paid', 'overdue', 'cancelled', 'post'])],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.sales_order_detail_id' => ['nullable', 'integer'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $validated['details'] = $this->normalizeDetailsFromWarehouseLoad(
            (int) $validated['load_barang_head_id'],
            (int) $validated['customer_id'],
            $validated['details']
        );
        if (empty($validated['details'])) {
            throw ValidationException::withMessages([
                'load_barang_head_id' => ['Load Gudang tidak memiliki detail barang untuk Sales Invoice.'],
            ]);
        }

        if (! $salesInvoice || $validated['payment_status'] !== 'cancelled') {
            $load = WarehouseLoad::findOrFail($validated['load_barang_head_id']);
            $this->ensureInvoiceCapacity($load, (int) $validated['customer_id'], $validated['details'], $salesInvoice?->id);
        }

        return $validated;
    }

    private function lockInvoiceLoads(array $invoiceIds, array $loadIds): Collection
    {
        // Discover IDs before the transaction; take parent locks before any snapshot read or invoice lock.
        $loadIds = collect($loadIds)->filter()->map(fn ($id) => (int) $id)->unique()->sort()->values();
        WarehouseLoad::withTrashed()->whereKey($loadIds)->orderBy('id')->lockForUpdate()->get(['id']);
        $invoices = SalesInvoice::whereKey($invoiceIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($invoices as $invoice) {
            if ($invoice->load_barang_head_id && ! $loadIds->contains((int) $invoice->load_barang_head_id)) {
                throw ValidationException::withMessages(['details' => 'Muatan invoice sudah berubah. Muat ulang halaman sebelum menyimpan.']);
            }
        }

        return $invoices;
    }

    private function ensureInvoiceCapacity(WarehouseLoad $load, int $customerId, array $details, ?int $invoiceId = null): void
    {
        $sources = collect($this->sourceLines($load))->get($customerId, []);
        $sources = collect($sources)->keyBy('sales_order_detail_id');
        // Locking reads see the latest committed invoices, even after waiting on a load under MySQL repeatable-read.
        $otherInvoices = SalesInvoice::where('load_barang_head_id', $load->id)->where('customer_id', $customerId)
            ->where('payment_status', '!=', 'cancelled')->when($invoiceId, fn ($query) => $query->whereKeyNot($invoiceId))
            ->with(['details' => fn ($query) => $query->orderBy('id')->lockForUpdate()])
            ->orderBy('id')->lockForUpdate()->get();
        $used = $usedByOrderItem = [];
        foreach ([...$otherInvoices->flatMap->details->all(), ...$details] as $detail) {
            $source = $sources->get($detail['sales_order_detail_id'] ?? null);
            if (! $source || (int) $source['barang_id'] !== (int) $detail['barang_id']) {
                throw ValidationException::withMessages(['details' => 'Periksa baris SO asal pada invoice muatan ini. Invoice lama perlu diverifikasi sebelum menambah tagihan.']);
            }
            $id = $source['sales_order_detail_id'];
            $key = $source['order_id'].'/'.$source['barang_id'];
            $quantity = (int) round((float) $detail['qty'] * 100);
            $used[$id] = ($used[$id] ?? 0) + $quantity;
            $usedByOrderItem[$key] = ($usedByOrderItem[$key] ?? 0) + $quantity;
            if ($quantity <= 0 || $used[$id] > (int) round($source['qty'] * 100)
                || $usedByOrderItem[$key] > (int) round($source['loaded'] * 100)) {
                throw ValidationException::withMessages(['details' => 'Jumlah tagihan kumulatif melebihi sisa muatan untuk '.$source['name'].'. Kurangi jumlah atau periksa invoice aktif lain, termasuk draft.']);
            }
        }
    }

    protected function formOptions(): array
    {
        $warehouseLoads = $this->pricedLoads()->orderByDesc('id')->get();

        return [
            'customers' => Customer::query()->orderBy('nama')->get(['id', 'nama']),
            'warehouseLoads' => $warehouseLoads,
            'loadPrices' => $warehouseLoads->mapWithKeys(fn ($load) => [$load->id => $this->sourceLines($load)]),
        ];
    }

    private function pricedLoads()
    {
        return WarehouseLoad::query()->where('status', 'loaded')->with([
            'delivery.salesOrder.details.item:id,nama', 'deliveries.salesOrder.details.item:id,nama', 'details',
        ]);
    }

    private function sourceLines(WarehouseLoad $load): array
    {
        $customers = [];
        $deliveries = $load->sourceDeliveries()->keyBy('id');
        foreach ($load->details->groupBy(fn ($line) => $line->delivery_head_id ?? $load->delivery_head_id) as $deliveryId => $lines) {
            $order = $deliveries->get($deliveryId)?->salesOrder;
            if (!$order || !in_array($order->status, ['approved', 'post'], true)) {
                continue;
            }

            foreach ($lines->groupBy('barang_id') as $itemId => $loaded) {
                $quantity = round($loaded->sum('qty'), 2);
                $sources = $order->details->where('barang_id', $itemId);
                foreach ($sources as $source) {
                    $customers[$order->customer_id][] = [
                        'sales_order_detail_id' => $source->id, 'doc_no' => $order->doc_no,
                        'barang_id' => $source->barang_id, 'name' => $source->item?->nama,
                        'qty' => min((float) $source->qty, $quantity), 'loaded' => $quantity,
                        'order_id' => $order->id, 'unit_price' => $source->savedUnitPrice(),
                        'disc' => $source->disc, 'ppn' => $source->ppn,
                    ];
                }
            }
        }
        return $customers;
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('sales_invoice_head', 'SINV', 'J');
    }

    /**
     * @param array<int, int|string|null> $salesInvoiceIds
     */
    private function syncFinalSalesFromInvoices(array $salesInvoiceIds): void
    {
        $ids = collect($salesInvoiceIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        SalesInvoice::query()
            ->with([
                'warehouseLoad.delivery.salesOrder:id,customer_id',
                'warehouseLoad.deliveries.salesOrder:id,customer_id',
                'details',
            ])
            ->whereIn('id', $ids)
            ->whereIn('payment_status', ['paid', 'partial_paid'])
            ->get()
            ->each(function (SalesInvoice $salesInvoice): void {
                $orders = $salesInvoice->warehouseLoad?->sourceDeliveries()->pluck('salesOrder')->filter()
                    ->where('customer_id', $salesInvoice->customer_id)->unique('id');
                $salesOrderId = $orders?->count() === 1 ? $orders->first()->id : null;

                $payload = [
                    'customer_id' => $salesInvoice->customer_id,
                    'sales_invoice_head_id' => $salesInvoice->id,
                    'sales_order_head_id' => $salesOrderId,
                    'status' => 'post',
                ];

                $penjualan = Penjualan::query()->firstOrNew([
                    'sales_invoice_head_id' => $salesInvoice->id,
                ]);

                if (! $penjualan->exists) {
                    $payload['doc_no'] = DocumentNumberGenerator::next('penjualan_head', 'RKPJ', 'J');
                }

                $penjualan->fill($payload);
                $penjualan->save();

                $details = $salesInvoice->details->map->saleLine()->all();

                $penjualan->details()->delete();
                $penjualan->details()->createMany($details);

                $salesInvoice->forceFill([
                    'penjualan_head_id' => $penjualan->id,
                ])->saveQuietly();
            });
    }

    /**
     * @param array<int, int|string|null> $warehouseLoadIds
     */
    private function markWarehouseLoadsAsPosted(array $warehouseLoadIds): void
    {
        $ids = collect($warehouseLoadIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return;
        }

        foreach (WarehouseLoad::with(['delivery.salesOrder', 'deliveries.salesOrder'])->whereKey($ids)->lockForUpdate()->get() as $load) {
            $customers = $load->sourceDeliveries()->pluck('salesOrder.customer_id')->filter()->unique();
            $paidCustomers = $load->salesInvoices()->where('payment_status', 'paid')->pluck('customer_id');
            if ($customers->isNotEmpty() && $customers->diff($paidCustomers)->isEmpty()) {
                $load->update(['status' => 'post']);
            }
        }
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function normalizeDetailsFromWarehouseLoad(int $warehouseLoadId, int $customerId, array $details): array
    {
        $load = $this->pricedLoads()->findOrFail($warehouseLoadId);
        $sources = collect($this->sourceLines($load)[$customerId] ?? []);
        $used = $usedByOrderItem = $result = [];
        foreach ($details as $row) {
            $matches = $sources->where('barang_id', $row['barang_id']);
            $id = $row['sales_order_detail_id'] ?? null;
            $source = $id ? $matches->firstWhere('sales_order_detail_id', $id)
                : ($matches->count() === 1 ? $matches->first() : null);
            if (!$source) {
                throw ValidationException::withMessages(['details' => 'Pilih baris SO asal yang sesuai dengan barang, customer, dan muatan.']);
            }
            $id = $source['sales_order_detail_id'];
            $qty = round((float) $row['qty'], 2);
            $key = $source['order_id'].'/'.$source['barang_id'];
            $used[$id] = round(($used[$id] ?? 0) + $qty, 2);
            $usedByOrderItem[$key] = round(($usedByOrderItem[$key] ?? 0) + $qty, 2);
            if ($qty <= 0 || $used[$id] > $source['qty'] || $usedByOrderItem[$key] > $source['loaded']) {
                throw ValidationException::withMessages(['details' => 'Jumlah tagihan melebihi jumlah dari SO atau muatan yang dipilih.']);
            }
            $result[] = [
                'barang_id' => $source['barang_id'], 'sales_order_detail_id' => $id,
                'qty' => $qty, 'unit_price' => $source['unit_price'], 'dpp' => round($qty * $source['unit_price'], 2),
                'ppn' => $source['ppn'], 'disc' => $source['disc'],
            ];
        }
        return $result;
    }
}
