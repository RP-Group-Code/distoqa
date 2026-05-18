<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Penjualan;
use App\Models\SalesOrder;
use App\Models\SalesPrice;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    public function index(): View
    {
        $penjualans = Penjualan::query()
            ->with(['customer', 'salesOrder'])
            ->withCount('details')
            ->latest()
            ->get();

        return view('penjualans.index', compact('penjualans'));
    }

    public function create(): View
    {
        return view('penjualans.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePenjualan($request);

        DB::transaction(function () use ($validated): void {
            $penjualan = Penjualan::create([
                'customer_id' => $validated['customer_id'],
                'sales_order_head_id' => $validated['sales_order_head_id'] ?? null,
                'doc_no' => $this->generateDocNo(),
                'status' => $validated['status'],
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

            $penjualan->details()->createMany($details);
        });

        return redirect()
            ->route('penjualans.index')
            ->with('success', 'Data Penjualan berhasil ditambahkan.');
    }

    public function edit(Penjualan $penjualan): View
    {
        return view('penjualans.edit', array_merge(
            [
                'penjualan' => $penjualan->load('details'),
                'docNo' => $penjualan->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, Penjualan $penjualan): RedirectResponse
    {
        $validated = $this->validatePenjualan($request);

        DB::transaction(function () use ($penjualan, $validated): void {
            $penjualan->update([
                'customer_id' => $validated['customer_id'],
                'sales_order_head_id' => $validated['sales_order_head_id'] ?? null,
                'status' => $validated['status'],
            ]);

            $penjualan->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $penjualan->details()->createMany($details);
        });

        return redirect()
            ->route('penjualans.index')
            ->with('success', 'Data Penjualan berhasil diubah.');
    }

    public function destroy(Penjualan $penjualan): RedirectResponse
    {
        try {
            $penjualan->delete();

            return redirect()
                ->route('penjualans.index')
                ->with('success', 'Data Penjualan berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('penjualans.index')
                ->with('error', 'Data Penjualan tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validatePenjualan(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customer,id'],
            'sales_order_head_id' => ['nullable', 'exists:sales_order_head,id'],
            'status' => ['required', 'string', 'max:50'],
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
            'salesOrders' => SalesOrder::query()->orderByDesc('id')->get(['id', 'doc_no', 'customer_id', 'status']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'salesPrices' => SalesPrice::query()
                ->orderByDesc('berlaku_mulai')
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'gorup_customer_id', 'harga', 'berlaku_mulai', 'berlaku_sampai']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('penjualan_head', 'RKPJ', 'J');
    }
}
