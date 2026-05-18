<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ReturnStock;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReturnStockController extends Controller
{
    public function index(): View
    {
        $returnStocks = ReturnStock::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama'])
            ->latest()
            ->get();

        return view('warehouse-return-stocks.index', compact('returnStocks'));
    }

    public function create(): View
    {
        return view('warehouse-return-stocks.create', [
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
                Rule::unique('retur_stok', 'barang_id')->where(fn ($query) => $query->where('gudang_id', $request->input('gudang_id'))),
            ],
        ], [
            'barang_id.unique' => 'Kombinasi barang dan gudang sudah ada di Retur Stock.',
        ]);

        ReturnStock::create($validated);

        return redirect()->route('return-stocks.index')->with('success', 'Retur Stock gudang berhasil ditambahkan.');
    }

    public function edit(ReturnStock $retur_stock): View
    {
        return view('warehouse-return-stocks.edit', [
            'returnStock' => $retur_stock,
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, ReturnStock $retur_stock): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $existsDuplicate = ReturnStock::query()
            ->where('barang_id', $validated['barang_id'])
            ->where('gudang_id', $validated['gudang_id'])
            ->where('id', '!=', $retur_stock->id)
            ->exists();

        if ($existsDuplicate) {
            return back()
                ->withErrors(['barang_id' => 'Kombinasi barang dan gudang sudah ada di Retur Stock.'])
                ->withInput();
        }

        $retur_stock->update($validated);

        return redirect()->route('return-stocks.index')->with('success', 'Retur Stock gudang berhasil diubah.');
    }

    public function destroy(ReturnStock $retur_stock): RedirectResponse
    {
        $retur_stock->delete();

        return redirect()->route('return-stocks.index')->with('success', 'Retur Stock gudang berhasil dihapus.');
    }
}

