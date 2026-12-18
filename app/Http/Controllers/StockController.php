<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Item;
use App\Models\Warehouse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $quantityLabels = ['qty_available' => 'Stok Tersedia', 'qty_reserved' => 'Qty Reserved', 'qty_damaged' => 'Qty Damaged'];
        $filters = $request->validate([
            'gudang_id' => ['nullable', 'integer'],
            'barang_id' => ['nullable', 'integer'],
            'barang' => ['nullable', 'string', 'max:100'],
            'columns' => ['required_with:filter', 'array', 'min:1'],
            'columns.*' => ['string', Rule::in(array_keys($quantityLabels))],
        ], ['columns.required_with' => 'Pilih minimal satu kolom jumlah.']);
        $columns = array_intersect_key($quantityLabels, array_flip($filters['columns'] ?? array_keys($quantityLabels)));
        $warehouseOptions = Warehouse::query()
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama']);

        $itemOptions = Item::query()->orderBy('nama')->orderBy('sku')->get(['id', 'nama', 'sku']);
        $warehouseId = $filters['gudang_id'] ?? null;
        $warehouses = $warehouseId === null ? $warehouseOptions : $warehouseOptions->where('id', $warehouseId);
        $stockQuery = Stock::query()
            ->join('barang', 'barang.id', '=', 'stok_barang.barang_id')
            ->when($warehouseId !== null, fn ($query) => $query->where('stok_barang.gudang_id', $warehouseId))
            ->when(isset($filters['barang_id']), fn ($query) => $query->where('stok_barang.barang_id', $filters['barang_id']))
            ->when(isset($filters['barang']), function ($query) use ($filters) {
                $pattern = '%'.$filters['barang'].'%';
                $query->where(fn ($item) => $item->where('barang.nama', 'like', $pattern)->orWhere('barang.sku', 'like', $pattern));
            });

        $stocks = (clone $stockQuery)
            ->with([
                'item:id,nama,sku,satuan_id',
                'item.satuan1:id,kode,nama',
                'warehouse:id,kode,nama',
            ])
            ->join('gudang', 'gudang.id', '=', 'stok_barang.gudang_id')
            ->orderBy('barang.nama')
            ->orderBy('gudang.kode')
            ->select('stok_barang.*')
            ->get();

        $stockSubtotals = (clone $stockQuery)
            ->with(['item:id,nama,sku,satuan_id', 'item.satuan1:id,kode,nama'])
            ->selectRaw('stok_barang.barang_id, SUM(stok_barang.qty_available + stok_barang.qty_reserved) as subtotal_qty')
            ->groupBy('stok_barang.barang_id')
            ->orderBy('barang.nama')
            ->get();
  
        $stockWarehouseMap = (clone $stockQuery)
            ->selectRaw('stok_barang.barang_id, stok_barang.gudang_id, (qty_available + qty_reserved) as subtotal_qty')
            ->get()
            ->groupBy('barang_id')
            ->map(function ($rows) {
                return $rows->mapWithKeys(function ($row) {
                    return [(int) $row->gudang_id => (float) $row->subtotal_qty];
                });
            });

        return view('stocks.index', compact('stocks', 'stockSubtotals', 'warehouses', 'stockWarehouseMap', 'warehouseOptions', 'itemOptions', 'columns', 'quantityLabels'));
    }

    public function edit(Stock $stock): View
    {
        return view('stocks.edit', [
            'stock' => $stock,
            'items' => Item::query()->with('satuan1:id,kode,nama')->orderBy('nama')->get(['id', 'nama', 'sku', 'satuan_id']),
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
