<?php

namespace App\Http\Controllers;

use App\Models\ItemType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemTypeController extends Controller
{
    public function index(): View
    {
        $itemTypes = ItemType::query()->latest()->get();

        return view('item-types.index', compact('itemTypes'));
    }

    public function create(): View
    {
        return view('item-types.create');
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('jenis_barang', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        ItemType::create($validated);

        return redirect()->route('item-types.index')->with('success', 'Jenis barang berhasil ditambahkan.');
    }

    public function edit(ItemType $jenis_barang): View
    {
        return view('item-types.edit', ['itemType' => $jenis_barang]);
    }

    public function update(Request $request, ItemType $jenis_barang): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('jenis_barang', 'kode')->ignore($jenis_barang->id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $jenis_barang->update($validated);

        return redirect()->route('item-types.index')->with('success', 'Jenis barang berhasil diubah.');
    }

    public function destroy(ItemType $jenis_barang): RedirectResponse
    {
        try {
            $jenis_barang->delete();

            return redirect()->route('item-types.index')->with('success', 'Jenis barang berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('item-types.index')->with('error', 'Jenis barang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }
}
