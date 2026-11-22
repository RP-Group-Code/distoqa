<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(): View
    {
        $units = Unit::query()->latest()->get();

        return view('units.index', compact('units'));
    }

    public function create(): View
    {
        return view('units.create');
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('satuan', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_penggunaan' => ['nullable', 'string', 'max:255'],
            'keterangan_standar' => ['nullable', 'string'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        Unit::create($validated);

        return redirect()->route('units.index')->with('success', 'Satuan barang berhasil ditambahkan.');
    }

    public function edit(Unit $satuan_barang): View
    {
        return view('units.edit', ['unit' => $satuan_barang]);
    }

    public function update(Request $request, Unit $satuan_barang): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('satuan', 'kode')->ignore($satuan_barang->id)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_penggunaan' => ['nullable', 'string', 'max:255'],
            'keterangan_standar' => ['nullable', 'string'],
        ]);

        $satuan_barang->update($validated);

        return redirect()->route('units.index')->with('success', 'Satuan barang berhasil diubah.');
    }

    public function destroy(Unit $satuan_barang): RedirectResponse
    {
        try {
            $satuan_barang->delete();

            return redirect()->route('units.index')->with('success', 'Satuan barang berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('units.index')->with('error', 'Satuan barang tidak bisa dihapus karena masih dipakai data lain.');
        }
    }
}
