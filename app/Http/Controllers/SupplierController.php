<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        $suppliers = Supplier::query()->latest()->get();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('supplier', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        $validated['status'] = 'inactive';

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('supplier', 'kode')->ignore($supplier->id)],
            'nama' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil diubah.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        try {
            $supplier->delete();

            return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('suppliers.index')->with('error', 'Supplier tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function toggleStatus(Supplier $supplier): RedirectResponse
    {
        $supplier->update([
            'status' => $supplier->status === 'active' ? 'inactive' : 'active',
        ]);

        return redirect()->route('suppliers.index')->with('success', 'Status supplier berhasil diubah.');
    }
}
