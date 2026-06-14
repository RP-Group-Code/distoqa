<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::query()
            ->leftJoin('cabang', 'cabang.id', '=', 'gudang.cabang_id')
            ->select('gudang.*', 'cabang.nama as cabang_nama')
            ->orderByDesc('gudang.id')
            ->get();

        return view('warehouses.index', compact('warehouses'));
    }

    public function create(): View
    {
        $branches = DB::table('cabang')->orderBy('nama')->get();

        return view('warehouses.create', compact('branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('gudang', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['status'] = 'inactive';

        Warehouse::create($validated);

        return redirect()->route('warehouses.index')->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function edit(Warehouse $warehouse): View
    {
        $branches = DB::table('cabang')->orderBy('nama')->get();

        return view('warehouses.edit', compact('warehouse', 'branches'));
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('gudang', 'kode')->ignore($warehouse->id)],
            'nama' => ['required', 'string', 'max:255'],
            'cabang_id' => ['nullable', 'exists:cabang,id'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')->with('success', 'Gudang berhasil diubah.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        try {
            $warehouse->delete();

            return redirect()->route('warehouses.index')->with('success', 'Gudang berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('warehouses.index')->with('error', 'Gudang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function toggleStatus(Warehouse $warehouse): RedirectResponse
    {
        $warehouse->update([
            'status' => $warehouse->status === 'active' ? 'inactive' : 'active',
        ]);

        return redirect()->route('warehouses.index')->with('success', 'Status gudang berhasil diubah.');
    }
}
