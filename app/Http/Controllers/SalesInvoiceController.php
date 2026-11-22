<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\SalesInvoice;
use App\Models\SalesPrice;
use App\Models\WarehouseLoad;
use App\Support\DocumentNumberGenerator;
use App\Support\TransactionEditLock;
use App\Support\StockMutationSync;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $validated = $this->validateSalesInvoice($request);

        DB::transaction(function () use ($validated): void {
            $salesInvoice = SalesInvoice::create([
                'customer_id' => $validated['customer_id'],
                'load_barang_head_id' => $validated['load_barang_head_id'],
                'doc_no' => $this->generateDocNo(),
                'payment_status' => 'draft',
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $salesInvoice->details()->createMany($details);
            StockMutationSync::syncSalesInvoice($salesInvoice->fresh(['details', 'warehouseLoad']));

            $this->syncFinalSalesFromInvoices([$salesInvoice->id]);
        });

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
        DB::transaction(function () use ($request, $salesInvoice): void {
            $salesInvoice = SalesInvoice::query()->lockForUpdate()->findOrFail($salesInvoice->getKey());
            TransactionEditLock::ensureEditable($salesInvoice->payment_status);

            $validated = $this->validateSalesInvoice($request);

            $salesInvoice->update([
                'customer_id' => $validated['customer_id'],
                'load_barang_head_id' => $validated['load_barang_head_id'],
                'payment_status' => $validated['payment_status'],
            ]);

            $salesInvoice->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $salesInvoice->details()->createMany($details);
            StockMutationSync::syncSalesInvoice($salesInvoice->fresh(['details', 'warehouseLoad']));

            if ($validated['payment_status'] === 'paid') {
                $this->markWarehouseLoadsAsPosted([$validated['load_barang_head_id']]);
            }

            $this->syncFinalSalesFromInvoices([$salesInvoice->id]);
        });

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', 'Sales Invoice berhasil diubah.');
    }

    public function destroy(SalesInvoice $salesInvoice): RedirectResponse
    {
        try {
            DB::transaction(function () use ($salesInvoice): void {
                StockMutationSync::clearTransaction('sales_invoice', (int) $salesInvoice->id);
                $salesInvoice->delete();
            });

            return redirect()
                ->route('sales-invoices.index')
                ->with('success', 'Sales Invoice berhasil dihapus.');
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

        DB::transaction(function () use ($validated): void {
            TransactionEditLock::ensureBulkEditable(SalesInvoice::query(), $validated['ids'], 'payment_status');

            $warehouseLoadIds = SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->pluck('load_barang_head_id')
                ->filter()
                ->all();

            SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->update(['payment_status' => $validated['payment_status']]);

            if ($validated['payment_status'] === 'paid') {
                $this->markWarehouseLoadsAsPosted($warehouseLoadIds);
            }

            SalesInvoice::query()
                ->whereIn('id', $validated['ids'])
                ->with(['details', 'warehouseLoad'])
                ->get()
                ->each(fn (SalesInvoice $salesInvoice) => StockMutationSync::syncSalesInvoice($salesInvoice));

            $this->syncFinalSalesFromInvoices($validated['ids']);
        });

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', count($validated['ids']).' Sales Invoice berhasil diubah status.');
    }

    protected function validateSalesInvoice(Request $request): array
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
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $validated['details'] = $this->normalizeDetailsFromWarehouseLoad(
            (int) $validated['load_barang_head_id'],
            $validated['details']
        );
        $validated['details'] = $this->applySalesPriceAmounts(
            (int) $validated['customer_id'],
            $validated['details']
        );

        $sourceCustomerId = BranchData::table('load_barang_head')
            ->join('delivery_head', 'delivery_head.id', '=', 'load_barang_head.delivery_head_id')
            ->join('sales_order_head', 'sales_order_head.id', '=', 'delivery_head.sales_order_head_id')
            ->where('load_barang_head.id', $validated['load_barang_head_id'])
            ->where('load_barang_head.status', 'loaded')
            ->whereNull('load_barang_head.deleted_at')
            ->value('sales_order_head.customer_id');

        if ((int) $sourceCustomerId !== (int) $validated['customer_id']) {
            throw ValidationException::withMessages([
                'customer_id' => ['Customer harus sama dengan customer pada Load Gudang yang dipilih.'],
            ]);
        }

        if (empty($validated['details'])) {
            throw ValidationException::withMessages([
                'load_barang_head_id' => ['Load Gudang tidak memiliki detail barang untuk Sales Invoice.'],
            ]);
        }

        return $validated;
    }

    protected function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'warehouseLoads' => WarehouseLoad::query()
                ->where('status', 'loaded')
                ->with([
                    'delivery.salesOrder:id,doc_no,customer_id',
                    'details' => fn ($query) => $query->with('item:id,nama,sku')->orderBy('id'),
                ])
                ->orderByDesc('id')
                ->get(['id', 'delivery_head_id', 'doc_no', 'status']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'salesPrices' => SalesPrice::query()
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'gorup_customer_id', 'harga', 'berlaku_mulai', 'berlaku_sampai']),
        ];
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
                'details:id,sales_invoice_head_id,barang_id,qty,dpp,ppn,disc',
            ])
            ->whereIn('id', $ids)
            ->whereIn('payment_status', ['paid', 'partial_paid'])
            ->get()
            ->each(function (SalesInvoice $salesInvoice): void {
                $salesOrderId = $salesInvoice->warehouseLoad?->delivery?->salesOrder?->id;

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

                $details = $salesInvoice->details->map(function ($detail): array {
                    return [
                        'barang_id' => $detail->barang_id,
                        'qty' => $detail->qty,
                        'dpp' => $detail->dpp,
                        'ppn' => $detail->ppn ?? 11,
                        'disc' => $detail->disc ?? 0,
                    ];
                })->all();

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

        WarehouseLoad::query()
            ->whereIn('id', $ids)
            ->update(['status' => 'post']);
    }

    /**
     * @param array<int, array{barang_id:mixed, qty:mixed, dpp:mixed, ppn?:mixed, disc?:mixed}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function normalizeDetailsFromWarehouseLoad(int $warehouseLoadId, array $details): array
    {
        $loadDetails = DB::table('load_barang_detail')
            ->where('load_barang_head_id', $warehouseLoadId)
            ->select('barang_id', DB::raw('SUM(qty) as qty_load'))
            ->groupBy('barang_id')
            ->get();

        $allowedBarangIds = $loadDetails
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $inputByBarang = collect($details)
            ->keyBy(fn (array $detail) => (int) ($detail['barang_id'] ?? 0));

        $normalized = [];
        foreach ($allowedBarangIds as $barangId) {
            $detail = $inputByBarang->get($barangId, []);
            $normalized[] = [
                'barang_id' => $barangId,
                'qty' => (float) ($detail['qty'] ?? 0),
                'dpp' => (float) ($detail['dpp'] ?? 0),
                'ppn' => (float) ($detail['ppn'] ?? 11),
                'disc' => (float) ($detail['disc'] ?? 0),
            ];
        }

        return $normalized;
    }

    /**
     * @param array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}> $details
     * @return array<int, array{barang_id:int, qty:float, dpp:float, ppn:float, disc:float}>
     */
    private function applySalesPriceAmounts(int $customerId, array $details): array
    {
        $groupCustomerId = Customer::query()->whereKey($customerId)->value('group_customer_id');

        if (! $groupCustomerId) {
            return $details;
        }

        $today = Carbon::today()->toDateString();
        $barangIds = collect($details)
            ->pluck('barang_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $prices = SalesPrice::query()
            ->where('gorup_customer_id', $groupCustomerId)
            ->whereIn('barang_id', $barangIds->all())
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_mulai')
                    ->orWhere('berlaku_mulai', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('berlaku_sampai')
                    ->orWhere('berlaku_sampai', '>=', $today);
            })
            ->orderByDesc('berlaku_mulai')
            ->orderByDesc('id')
            ->get(['barang_id', 'harga'])
            ->unique('barang_id')
            ->keyBy('barang_id');

        return collect($details)->map(function (array $detail) use ($prices): array {
            $barangId = (int) ($detail['barang_id'] ?? 0);
            $price = $prices->get($barangId);

            if (! $price) {
                return $detail;
            }

            $detail['dpp'] = round((float) $detail['qty'] * (float) $price->harga, 2);

            return $detail;
        })->all();
    }
}
