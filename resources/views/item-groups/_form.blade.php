<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Group Barang" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $itemGroup->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Group Barang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $itemGroup->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-label for="jenis_barang_id" value="Jenis Barang" />
        <select id="jenis_barang_id" name="jenis_barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Jenis Barang (Opsional) -</option>
            @foreach ($itemTypes as $itemType)
                <option value="{{ $itemType->id }}" @selected(old('jenis_barang_id', $itemGroup->jenis_barang_id ?? '') == $itemType->id)>
                    {{ $itemType->nama }} ({{ $itemType->kode }})
                </option>
            @endforeach
        </select>
        <x-input-error for="jenis_barang_id" class="mt-2" />
    </div>
</div>
