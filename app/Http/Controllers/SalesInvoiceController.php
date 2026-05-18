<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\SalesInvoice;
use App\Models\SalesPrice;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesInvoiceController extends Controller
{
    public function index(): View
    {
        $salesInvoices = SalesInvoice::query()
            ->with(['customer', 'penjualan'])
            ->withCount('details')
            ->latest()
            ->get();

        return view('sales-invoices.index', compact('salesInvoices'));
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
                'penjualan_head_id' => $validated['penjualan_head_id'] ?? null,
                'doc_no' => $this->generateDocNo(),
                'payment_status' => $validated['payment_status'],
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
                'penjualan_head_id' => $validated['penjualan_head_id'] ?? null,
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

    protected function validateSalesInvoice(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'penjualan_head_id' => ['nullable', 'exists:penjualan_head,id'],
            'payment_status' => ['required', 'string', 'max:50'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.barang_id' => ['required', 'exists:barang,id'],
            'details.*.qty' => ['required', 'numeric', 'gt:0'],
            'details.*.dpp' => ['required', 'numeric', 'min:0'],
            'details.*.ppn' => ['nullable', 'numeric', 'min:0'],
            'details.*.disc' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
    }

    protected function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->with('groupCustomer:id,kode,nama')
                ->orderBy('nama')
                ->get(['id', 'nama', 'group_customer_id']),
            'penjualans' => Penjualan::query()->orderByDesc('id')->get(['id', 'doc_no', 'customer_id', 'status']),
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
}
