<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Satuan Barang" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $unit->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Satuan Barang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $unit->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div>
        <x-label for="jenis_penggunaan" value="Jenis Penggunaan" />
        <x-input id="jenis_penggunaan" name="jenis_penggunaan" type="text" class="mt-1 block w-full" :value="old('jenis_penggunaan', $unit->jenis_penggunaan ?? '')" />
        <x-input-error for="jenis_penggunaan" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-label for="keterangan_standar" value="Keterangan Standar" />
        <textarea id="keterangan_standar" name="keterangan_standar" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('keterangan_standar', $unit->keterangan_standar ?? '') }}</textarea>
        <x-input-error for="keterangan_standar" class="mt-2" />
    </div>
</div>
