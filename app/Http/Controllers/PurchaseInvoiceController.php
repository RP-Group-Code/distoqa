<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchasePrice;
use App\Models\Supplier;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseInvoiceController extends Controller
{
    public function index(): View
    {
        $purchaseInvoices = PurchaseInvoice::query()
            ->with(['supplier', 'purchaseOrder'])
            ->withCount('details')
            ->latest()
            ->get();

        return view('purchase-invoices.index', compact('purchaseInvoices'));
    }

    public function create(): View
    {
        return view('purchase-invoices.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchaseInvoice($request);
        $this->validatePriceAgainstItem($validated['details']);

        DB::transaction(function () use ($validated): void {
            $purchaseInvoice = PurchaseInvoice::create([
                'supplier_id' => $validated['supplier_id'],
                'purchase_order_head_id' => $validated['purchase_order_head_id'] ?? null,
                'doc_no' => $this->generateDocNo(),
                'status' => $validated['status'],
            ]);

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'hargabeli_id' => $detail['hargabeli_id'] ?? null,
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseInvoice->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', 'Invoice Pembelian berhasil ditambahkan.');
    }

    public function edit(PurchaseInvoice $purchaseInvoice): View
    {
        return view('purchase-invoices.edit', array_merge(
            [
                'purchaseInvoice' => $purchaseInvoice->load('details'),
                'docNo' => $purchaseInvoice->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        $validated = $this->validatePurchaseInvoice($request);
        $this->validatePriceAgainstItem($validated['details']);

        DB::transaction(function () use ($purchaseInvoice, $validated): void {
            $purchaseInvoice->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_order_head_id' => $validated['purchase_order_head_id'] ?? null,
                'status' => $validated['status'],
            ]);

            $purchaseInvoice->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'hargabeli_id' => $detail['hargabeli_id'] ?? null,
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseInvoice->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', 'Invoice Pembelian berhasil diubah.');
    }

    public function destroy(PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        try {
            $purchaseInvoice->delete();

            return redirect()
                ->route('purchase-invoices.index')
                ->with('success', 'Invoice Pembelian berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('purchase-invoices.index')
                ->with('error', 'Invoice Pembelian tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validatePurchaseInvoice(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
            'purchase_order_head_id' => ['nullable', 'exists:purchase_order_head,id'],
            'status' => ['required', 'string', 'max:50'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.hargabeli_id' => ['nullable', 'exists:harga_beli,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    protected function validatePriceAgainstItem(array $details): void
    {
        $priceIds = collect($details)
            ->pluck('hargabeli_id')
            ->filter()
            ->unique()
            ->values();

        if ($priceIds->isEmpty()) {
            return;
        }

        $prices = PurchasePrice::query()
            ->whereIn('id', $priceIds->all())
            ->get(['id', 'barang_id'])
            ->keyBy('id');

        foreach ($details as $index => $detail) {
            $priceId = $detail['hargabeli_id'] ?? null;

            if (!$priceId) {
                continue;
            }

            $price = $prices->get($priceId);

            if (!$price || (int) $price->barang_id !== (int) $detail['barang_id']) {
                throw ValidationException::withMessages([
                    "details.$index.hargabeli_id" => 'Harga beli harus sesuai dengan barang pada baris yang sama.',
                ]);
            }
        }
    }

    protected function formOptions(): array
    {
        return [
            'suppliers' => Supplier::query()->orderBy('nama')->get(['id', 'nama']),
            'purchaseOrders' => PurchaseOrder::query()
                ->orderByDesc('id')
                ->get(['id', 'doc_no', 'supplier_id', 'status']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'purchasePrices' => PurchasePrice::query()
                ->orderBy('kode_harga')
                ->get(['id', 'barang_id', 'kode_harga', 'nominal', 'keterangan']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('pembelian_invoice_head', 'BINV', 'B');
    }
}
