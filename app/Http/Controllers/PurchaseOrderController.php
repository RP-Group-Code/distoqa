<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchasePrice;
use App\Models\Supplier;
use App\Support\DocumentNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier'])
            ->withCount('details')
            ->latest()
            ->get();

        return view('purchase-orders.index', compact('purchaseOrders'));
    }

    public function create(): View
    {
        return view('purchase-orders.create', array_merge(
            ['docNo' => $this->generateDocNo()],
            $this->formOptions()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchaseOrder($request);

        DB::transaction(function () use ($validated): void {
            $purchaseOrder = PurchaseOrder::create([
                'supplier_id' => $validated['supplier_id'],
                'doc_no' => $this->generateDocNo(),
                'status' => $validated['status'],
                'created_by' => Auth::id(),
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

            $purchaseOrder->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil ditambahkan.');
    }

    public function edit(PurchaseOrder $purchaseOrder): View
    {
        return view('purchase-orders.edit', array_merge(
            [
                'purchaseOrder' => $purchaseOrder->load('details'),
                'docNo' => $purchaseOrder->doc_no,
            ],
            $this->formOptions()
        ));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $validated = $this->validatePurchaseOrder($request);

        DB::transaction(function () use ($purchaseOrder, $validated): void {
            $purchaseOrder->update([
                'supplier_id' => $validated['supplier_id'],
                'status' => $validated['status'],
            ]);

            $purchaseOrder->details()->delete();

            $details = collect($validated['details'])->map(function (array $detail): array {
                return [
                    'barang_id' => $detail['barang_id'],
                    'qty' => $detail['qty'],
                    'dpp' => $detail['dpp'],
                    'ppn' => $detail['ppn'] ?? 11,
                    'disc' => $detail['disc'] ?? 0,
                ];
            })->all();

            $purchaseOrder->details()->createMany($details);
        });

        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase Order berhasil diubah.');
    }

    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        try {
            $purchaseOrder->delete();

            return redirect()
                ->route('purchase-orders.index')
                ->with('success', 'Purchase Order berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('purchase-orders.index')
                ->with('error', 'Purchase Order tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validatePurchaseOrder(Request $request): array
    {
        return $request->validate([
            'supplier_id' => ['required', 'exists:supplier,id'],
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
            'suppliers' => Supplier::query()->orderBy('nama')->get(['id', 'nama']),
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'purchasePrices' => PurchasePrice::query()
                ->orderByDesc('id')
                ->get(['id', 'barang_id', 'kode_harga', 'nominal', 'keterangan']),
        ];
    }

    private function generateDocNo(): string
    {
        return DocumentNumberGenerator::next('purchase_order_head', 'PO', 'B');
    }
}
