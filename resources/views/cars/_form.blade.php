@php
    $editing = isset($car);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="plat_nomor" value="Plat Nomor" />
        <x-input id="plat_nomor" name="plat_nomor" type="text" class="mt-1 block w-full" :value="old('plat_nomor', $car->plat_nomor ?? '')" required />
        <x-input-error for="plat_nomor" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Mobil (Opsional)" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $car->nama ?? '')" />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-label for="jenis_mobil_id" value="Jenis Mobil" />
        <select id="jenis_mobil_id" name="jenis_mobil_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Jenis Mobil (Opsional) -</option>
            @foreach ($carTypes as $carType)
                <option value="{{ $carType->id }}" @selected(old('jenis_mobil_id', $car->jenis_mobil_id ?? '') == $carType->id)>
                    {{ $carType->nama }} ({{ $carType->kode }})
                </option>
            @endforeach
        </select>
        <x-input-error for="jenis_mobil_id" class="mt-2" />
    </div>

    <div>
        <x-label for="driver_user_id" value="Driver" />
        <select id="driver_user_id" name="driver_user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            <option value="">Belum ditugaskan</option>
            @foreach ($drivers as $driver)
                <option value="{{ $driver->id }}" @selected((string) old('driver_user_id', $car->driver_user_id ?? '') === (string) $driver->id)>
                    {{ $driver->name }} ({{ $driver->username }})
                </option>
            @endforeach
        </select>
        <x-input-error for="driver_user_id" class="mt-2" />
    </div>

    @if ($editing)
        <div class="md:col-span-2">
            <x-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach (['active' => 'Aktif', 'inactive' => 'Non-Aktif'] as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', $car->status ?? 'active') === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <x-input-error for="status" class="mt-2" />
        </div>
    @else
        <input type="hidden" name="status" value="active">
        <div class="md:col-span-2">
            <x-label value="Status" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" value="Aktif" readonly />
        </div>
    @endif
</div>
