<?php

namespace App\Http\Controllers;

use App\Models\CarType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarTypeController extends Controller
{
    public function index(): View
    {
        $carTypes = CarType::query()->latest()->get();

        return view('car-types.index', compact('carTypes'));
    }

    public function create(): View
    {
        return view('car-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('jenis_mobil', 'kode')],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        CarType::create($validated);

        return redirect()->route('car-types.index')->with('success', 'Jenis mobil berhasil ditambahkan.');
    }

    public function edit(CarType $car_type): View
    {
        return view('car-types.edit', ['carType' => $car_type]);
    }

    public function update(Request $request, CarType $car_type): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('jenis_mobil', 'kode')->ignore($car_type->id)],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        $car_type->update($validated);

        return redirect()->route('car-types.index')->with('success', 'Jenis mobil berhasil diubah.');
    }

    public function destroy(CarType $car_type): RedirectResponse
    {
        try {
            $car_type->delete();

            return redirect()->route('car-types.index')->with('success', 'Jenis mobil berhasil dihapus.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('car-types.index')->with('error', 'Jenis mobil tidak bisa dihapus karena masih dipakai data lain.');
        }
    }
}

