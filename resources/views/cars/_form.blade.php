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
</div>

