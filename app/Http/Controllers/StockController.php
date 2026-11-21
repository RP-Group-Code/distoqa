<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::query()
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama']);

        $stocks = Stock::query()
            ->with([
                'item:id,nama,sku',
                'warehouse:id,kode,nama',
            ])
            ->join('barang', 'barang.id', '=', 'stok_barang.barang_id')
            ->join('gudang', 'gudang.id', '=', 'stok_barang.gudang_id')
            ->orderBy('barang.nama')
            ->orderBy('gudang.kode')
            ->select('stok_barang.*')
            ->get();

        $stockSubtotals = Stock::query()
            ->with('item:id,nama,sku')
            ->join('barang', 'barang.id', '=', 'stok_barang.barang_id')
            ->selectRaw('stok_barang.barang_id, SUM(stok_barang.qty_available + stok_barang.qty_reserved) as subtotal_qty')
            ->groupBy('stok_barang.barang_id')
            ->orderBy('barang.nama')
            ->get();
  
        $stockWarehouseMap = Stock::query()
            ->selectRaw('barang_id, gudang_id, (qty_available + qty_reserved) as subtotal_qty')
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                return $rows->mapWithKeys(function ($row) {
                    return [(int) $row->gudang_id => (float) $row->subtotal_qty];
                });
            });

        return view('stocks.index', compact('stocks', 'stockSubtotals', 'warehouses', 'stockWarehouseMap'));
    }

    public function edit(Stock $stock): View
    {
        return view('stocks.edit', [
            'stock' => $stock,
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // awd
    public function update(Request $request, Stock $stock): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'qty_available' => ['required', 'numeric', 'min:0'],
            'qty_reserved' => ['required', 'numeric', 'min:0'],
        ]);

        $stock->update($validated);

        return redirect()->route('stocks.index')->with('success', 'Saldo stok berhasil diubah.');
    }

    public function destroy(Stock $stock): RedirectResponse
    {
        $stock->delete();

        return redirect()->route('stocks.index')->with('success', 'Saldo stok berhasil dihapus.');
    }
}
