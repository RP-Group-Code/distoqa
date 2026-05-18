<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Jenis Barang" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $itemType->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Jenis Barang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $itemType->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>
</div>
