<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(): View
    {
        $cars = Car::query()
            ->with('carType:id,kode,nama')
            ->latest()
            ->get();

        return view('cars.index', compact('cars'));
    }

    public function create(): View
    {
        return view('cars.create', [
            'carTypes' => CarType::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_mobil_id' => ['nullable', 'exists:jenis_mobil,id'],
            'plat_nomor' => ['required', 'string', 'max:100', Rule::unique('mobil', 'plat_nomor')],
            'nama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['status'] = 'active';

        Car::create($validated);

        return redirect()->route('cars.index')->with('success', 'Data mobil berhasil ditambahkan.');
    }

    public function edit(Car $car): View
    {
        return view('cars.edit', [
            'car' => $car,
            'carTypes' => CarType::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
        ]);
    }

    public function update(Request $request, Car $car): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_mobil_id' => ['nullable', 'exists:jenis_mobil,id'],
            'plat_nomor' => ['required', 'string', 'max:100', Rule::unique('mobil', 'plat_nomor')->ignore($car->id)],
            'nama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $car->update($validated);

        return redirect()->route('cars.index')->with('success', 'Data mobil berhasil diubah.');
    }

    public function destroy(Car $car): RedirectResponse
    {
        try {
            $car->delete();

            return redirect()->route('cars.index')->with('success', 'Data mobil berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('cars.index')->with('error', 'Data mobil tidak bisa dihapus karena masih dipakai data lain.');
        }
    }

    public function toggleStatus(Car $car): RedirectResponse
    {
        $car->update([
            'status' => $car->status === 'active' ? 'inactive' : 'active',
        ]);

        return redirect()->route('cars.index')->with('success', 'Status mobil berhasil diubah.');
    }
}
