<?php

namespace App\Http\Controllers;

use App\Models\BadStock;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BadStockController extends Controller
{
    public function index(): View
    {
        $badStocks = BadStock::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama'])
            ->latest()
            ->get();

        return view('warehouse-bad-stocks.index', compact('badStocks'));
    }

    public function create(): View
    {
        return view('warehouse-bad-stocks.create', [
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
                Rule::unique('bad_stok', 'barang_id')->where(fn ($query) => $query->where('gudang_id', $request->input('gudang_id'))),
            ],
        ], [
            'barang_id.unique' => 'Kombinasi barang dan gudang sudah ada di BadStock.',
        ]);

        BadStock::create($validated);

        return redirect()->route('bad-stocks.index')->with('success', 'BadStock gudang berhasil ditambahkan.');
    }

    public function edit(BadStock $bad_stock): View
    {
        return view('warehouse-bad-stocks.edit', [
            'badStock' => $bad_stock,
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, BadStock $bad_stock): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'qty' => ['required', 'numeric', 'min:0'],
        ]);

        $existsDuplicate = BadStock::query()
            ->where('barang_id', $validated['barang_id'])
            ->where('gudang_id', $validated['gudang_id'])
            ->where('id', '!=', $bad_stock->id)
            ->exists();

        if ($existsDuplicate) {
            return back()
                ->withErrors(['barang_id' => 'Kombinasi barang dan gudang sudah ada di BadStock.'])
                ->withInput();
        }

        $bad_stock->update($validated);

        return redirect()->route('bad-stocks.index')->with('success', 'BadStock gudang berhasil diubah.');
    }

    public function destroy(BadStock $bad_stock): RedirectResponse
    {
        $bad_stock->delete();

        return redirect()->route('bad-stocks.index')->with('success', 'BadStock gudang berhasil dihapus.');
    }
}
