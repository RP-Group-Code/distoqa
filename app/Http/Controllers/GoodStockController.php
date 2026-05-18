<?php

namespace App\Http\Controllers;

use App\Models\GoodStock;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GoodStockController extends Controller
{
    public function index(): View
    {
        $goodStocks = GoodStock::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama'])
            ->latest()
            ->get();

        return view('warehouse-good-stocks.index', compact('goodStocks'));
    }

    public function create(): View
    {
        return view('warehouse-good-stocks.create', [
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $request->validate([
            'barang_id' => [
                Rule::unique('good_stok', 'barang_id')->where(fn ($query) => $query->where('gudang_id', $request->input('gudang_id'))),
            ],
        ], [
            'barang_id.unique' => 'Kombinasi barang dan gudang sudah ada di GoodStock.',
        ]);

        GoodStock::create($validated);

        return redirect()->route('good-stocks.index')->with('success', 'GoodStock gudang berhasil ditambahkan.');
    }

    public function edit(GoodStock $good_stock): View
    {
        return view('warehouse-good-stocks.edit', [
            'goodStock' => $good_stock,
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, GoodStock $good_stock): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $existsDuplicate = GoodStock::query()
            ->where('barang_id', $validated['barang_id'])
            ->where('gudang_id', $validated['gudang_id'])
            ->where('id', '!=', $good_stock->id)
            ->exists();

        if ($existsDuplicate) {
            return back()
                ->withErrors(['barang_id' => 'Kombinasi barang dan gudang sudah ada di GoodStock.'])
                ->withInput();
        }

        $good_stock->update($validated);

        return redirect()->route('good-stocks.index')->with('success', 'GoodStock gudang berhasil diubah.');
    }

    public function destroy(GoodStock $good_stock): RedirectResponse
    {
        $good_stock->delete();

        return redirect()->route('good-stocks.index')->with('success', 'GoodStock gudang berhasil dihapus.');
    }
}
