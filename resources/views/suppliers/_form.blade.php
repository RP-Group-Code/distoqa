<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Supplier" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $supplier->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Supplier" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $supplier->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>
</div>
