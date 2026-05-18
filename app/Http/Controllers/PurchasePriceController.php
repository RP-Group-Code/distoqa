<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchasePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchasePriceController extends Controller
{
    public function index(): View
    {
        $purchasePrices = PurchasePrice::query()
            ->with('item')
            ->latest()
            ->get();

        return view('purchase-prices.index', compact('purchasePrices'));
    }

    public function create(): View
    {
        return view('purchase-prices.create', $this->formOptions());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchasePrice($request);

        PurchasePrice::create($validated);

        return redirect()
            ->route('purchase-prices.index')
            ->with('success', 'Harga Beli berhasil ditambahkan.');
    }

    public function edit(PurchasePrice $purchasePrice): View
    {
        return view('purchase-prices.edit', array_merge(
            ['purchasePrice' => $purchasePrice],
            $this->formOptions()
        ));
    }

    public function update(Request $request, PurchasePrice $purchasePrice): RedirectResponse
    {
        $validated = $this->validatePurchasePrice($request, $purchasePrice->id);

        $purchasePrice->update($validated);

        return redirect()
            ->route('purchase-prices.index')
            ->with('success', 'Harga Beli berhasil diubah.');
    }

    public function destroy(PurchasePrice $purchasePrice): RedirectResponse
    {
        try {
            $purchasePrice->delete();

            return redirect()
                ->route('purchase-prices.index')
                ->with('success', 'Harga Beli berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('purchase-prices.index')
                ->with('error', 'Harga Beli tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    protected function validatePurchasePrice(Request $request, ?int $purchasePriceId = null): array
    {
        return $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'kode_harga' => ['required', 'string', 'max:100', Rule::unique('harga_beli', 'kode_harga')->ignore($purchasePriceId)],
            'nominal' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);
    }

    protected function formOptions(): array
    {
        return [
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
        ];
    }
}
