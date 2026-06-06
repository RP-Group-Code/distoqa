<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesInvoice;
use App\Models\SalesPrice;
use App\Models\WarehouseLoad;
use App\Support\DocumentNumberGenerator;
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
        $salesInvoices = SalesInvoice::query()
            ->with(['customer', 'warehouseLoad'])
            ->withCount('details')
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
        });

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', 'Sales Invoice berhasil ditambahkan.');
    }

    public function edit(SalesInvoice $salesInvoice): View
    {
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
        $validated = $this->validateSalesInvoice($request);

        DB::transaction(function () use ($salesInvoice, $validated): void {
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

            if ($validated['payment_status'] === 'paid') {
                $this->markWarehouseLoadsAsPosted([$validated['load_barang_head_id']]);
            }
        });

        return redirect()
            ->route('sales-invoices.index')
            ->with('success', 'Sales Invoice berhasil diubah.');
    }

    public function destroy(SalesInvoice $salesInvoice): RedirectResponse
    {
        try {
            $salesInvoice->delete();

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

        $sourceCustomerId = DB::table('load_barang_head')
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
}
