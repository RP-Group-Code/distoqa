<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarType;
use App\Models\User;
use App\Support\BranchData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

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
            'drivers' => $this->drivers(),
        ]);
    }

    public function validateCreation(Request $request): array
    {
        return $request->validate([
            'jenis_mobil_id' => ['nullable', 'exists:jenis_mobil,id'],
            'plat_nomor' => ['required', 'string', 'max:100', Rule::unique('mobil', 'plat_nomor')],
            'nama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'driver_user_id' => $this->driverRule(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCreation($request);

        $validated['status'] = 'active';

        Car::create($validated);

        return redirect()->route('cars.index')->with('success', 'Data mobil berhasil ditambahkan.');
    }

    public function edit(Car $car): View
    {
        return view('cars.edit', [
            'car' => $car,
            'carTypes' => CarType::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
            'drivers' => $this->drivers(),
        ]);
    }

    public function update(Request $request, Car $car): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_mobil_id' => ['nullable', 'exists:jenis_mobil,id'],
            'plat_nomor' => ['required', 'string', 'max:100', Rule::unique('mobil', 'plat_nomor')->ignore($car->id)],
            'nama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'driver_user_id' => $this->driverRule(),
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

    private function drivers(): Collection
    {
        return User::query()->where('cabang_id', BranchData::id())
            ->where('role_id', $this->driverRoleId())
            ->orderBy('name')->get(['id', 'name', 'username']);
    }

    private function driverRule(): array
    {
        return ['nullable', 'integer', Rule::exists('users', 'id')
            ->where('cabang_id', BranchData::id())->where('role_id', $this->driverRoleId())];
    }

    private function driverRoleId(): int
    {
        return (int) Role::query()->where('name', 'Driver')->where('guard_name', 'web')->value('id');
    }
}
