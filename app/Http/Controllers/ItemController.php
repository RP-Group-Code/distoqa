<?php

namespace App\Http\Controllers;

use App\Support\BranchData;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $items = Item::query()
            ->with(['supplier', 'satuan1', 'satuanDua', 'satuanTiga', 'satuanEmpat'])
            ->latest()
            ->get();

        return view('items.index', compact('items'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('items.create', $this->formOptions());
    }

    /**
     * Store a newly creatGit Push origin mained resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateItem($request);

        $validated['status'] = 'active';

        Item::create($validated);

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function edit(Item $item)
    {
        return view('items.edit', array_merge(
            ['item' => $item->load(['supplier', 'gudang', 'satuan1', 'satuanDua', 'satuanTiga', 'satuanEmpat'])],
            $this->formOptions()
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Item $item)
    {
        $validated = $this->validateItem($request, $item->id);

        $item->update($validated);

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil diubah.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Item $item)
    {
        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    /**
     * Validate request for creating/updating item.
     */
    public function validateItem(Request $request, ?int $itemId = null): array
    {
        return $request->validate([
            'Kdbrg' => ['nullable', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('barang', 'sku')->ignore($itemId)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('barang', 'barcode')->ignore($itemId)],
            'track_expiry' => ['sometimes', 'boolean'],
            'shelf_life_days' => ['nullable', 'integer', 'between:1,65535'],
            'nama' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'supplier_id' => ['nullable', 'exists:supplier,id'],
            'gudang_id' => ['nullable', 'exists:gudang,id'],
            'satuan_id' => ['nullable', 'exists:satuan,id'],
            'satuan2' => ['nullable', 'exists:satuan,id'],
            'satuan3' => ['nullable', 'exists:satuan,id'],
            'satuan4' => ['nullable', 'exists:satuan,id'],
            'isi1' => ['nullable', 'numeric', 'min:0'],
            'isi2' => ['nullable', 'numeric', 'min:0'],
            'isi3' => ['nullable', 'numeric', 'min:0'],
            'isi4' => ['nullable', 'numeric', 'min:0'],
            'harga_beli' => ['nullable', 'numeric', 'min:0'],
            'ppn' => ['nullable', 'numeric', 'min:0'],
            'jenis_barang_id' => ['nullable', 'exists:jenis_barang,id'],
            'group_barang_id' => ['nullable', 'exists:group_barang,id'],
        ]);
    }

    /**
     * Common options for item form.
     *
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'suppliers' => Supplier::query()->orderBy('nama')->get(),
            'warehouses' => Warehouse::query()->orderBy('nama')->get(),
            'units' => Unit::query()->orderBy('nama')->get(),
            'itemTypes' => BranchData::table('jenis_barang')->orderBy('nama')->get(),
            'itemGroups' => BranchData::table('group_barang')->orderBy('nama')->get(),
        ];
    }

    public function toggleStatus(Item $item)
    {
        $item->update([
            'status' => $item->status === 'active' ? 'inactive' : 'active',
        ]);

        return redirect()
            ->route('items.index')
            ->with('success', 'Status barang berhasil diubah.');
    }
}
