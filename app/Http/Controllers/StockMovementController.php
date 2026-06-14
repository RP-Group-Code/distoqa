<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(): View
    {
        $stockMovements = StockMovement::query()
            ->with(['item:id,nama,sku', 'warehouse:id,nama'])
            ->orderByDesc('trx_at')
            ->orderByDesc('id')
            ->get();

        return view('stock-movements.index', compact('stockMovements'));
    }

    public function edit(StockMovement $stockMovement): View
    {
        return view('stock-movements.edit', [
            'stockMovement' => $stockMovement,
            'items' => Item::query()->orderBy('nama')->get(['id', 'nama', 'sku']),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, StockMovement $stockMovement): RedirectResponse
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barang,id'],
            'gudang_id' => ['required', 'exists:gudang,id'],
            'trx_at' => ['nullable', 'date'],
            'trx_type' => ['nullable', 'string', 'max:100'],
            'trx_id' => ['nullable', 'integer', 'min:0'],
            'qty_in' => ['required', 'numeric', 'min:0'],
            'qty_out' => ['required', 'numeric', 'min:0'],
            'balance' => ['required', 'numeric', 'min:0'],
        ]);

        $stockMovement->update($validated);

        return redirect()
            ->route('stock-movements.index')
            ->with('success', 'Stok kartu berhasil diubah.');
    }

    public function destroy(StockMovement $stockMovement): RedirectResponse
    {
        $stockMovement->delete();

        return redirect()
            ->route('stock-movements.index')
            ->with('success', 'Stok kartu berhasil dihapus.');
    }
}
