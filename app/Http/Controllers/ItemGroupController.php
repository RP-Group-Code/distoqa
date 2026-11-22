<?php

namespace App\Http\Controllers;

use App\Models\ItemGroup;
use App\Models\ItemType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemGroupController extends Controller
{
    public function index(): View
    {
        $itemGroups = ItemGroup::query()
            ->with('itemType:id,nama')
            ->latest()
            ->get();

        return view('item-groups.index', compact('itemGroups'));
    }

    public function create(): View
    {
        $itemTypes = ItemType::query()->orderBy('nama')->get();

        return view('item-groups.create', compact('itemTypes'));
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'jenis_barang_id' => ['nullable', 'exists:jenis_barang,id'],
            'kode' => ['required', 'string', 'max:100', Rule::unique('group_barang', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        ItemGroup::create($validated);

        return redirect()->route('item-groups.index')->with('success', 'Group barang berhasil ditambahkan.');
    }

    public function edit(ItemGroup $group_barang): View
    {
        $itemTypes = ItemType::query()->orderBy('nama')->get();

        return view('item-groups.edit', [
            'itemGroup' => $group_barang,
            'itemTypes' => $itemTypes,
        ]);
    }

    public function update(Request $request, ItemGroup $group_barang): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_barang_id' => ['nullable', 'exists:jenis_barang,id'],
            'kode' => ['required', 'string', 'max:100', Rule::unique('group_barang', 'kode')->ignore($group_barang->id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $group_barang->update($validated);

        return redirect()->route('item-groups.index')->with('success', 'Group barang berhasil diubah.');
    }

    public function destroy(ItemGroup $group_barang): RedirectResponse
    {
        try {
            $group_barang->delete();

            return redirect()->route('item-groups.index')->with('success', 'Group barang berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('item-groups.index')->with('error', 'Group barang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }
}
