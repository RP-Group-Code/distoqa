<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="kode" value="Kode Gudang" />
        <x-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $warehouse->kode ?? '')" required />
        <x-input-error for="kode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Gudang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $warehouse->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-label for="cabang_id" value="Cabang" />
        <select id="cabang_id" name="cabang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Cabang (Opsional) -</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected(old('cabang_id', $warehouse->cabang_id ?? '') == $branch->id)>
                    {{ $branch->nama }} ({{ $branch->kode }})
                </option>
            @endforeach
        </select>
        <x-input-error for="cabang_id" class="mt-2" />
    </div>
</div>
