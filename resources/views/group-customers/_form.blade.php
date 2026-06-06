<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Group Customer" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $groupCustomer->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Group Customer" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $groupCustomer->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>
</div>
