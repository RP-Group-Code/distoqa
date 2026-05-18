<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="barang_id" value="Barang" />
        <select id="barang_id" name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">Pilih barang</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected((string) old('barang_id', $purchasePrice->barang_id ?? '') === (string) $item->id)>
                    {{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="barang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="kode_harga" value="Kode Harga" />
        <x-input id="kode_harga" name="kode_harga" type="text" class="mt-1 block w-full" :value="old('kode_harga', $purchasePrice->kode_harga ?? '')" required />
        <x-input-error for="kode_harga" class="mt-2" />
    </div>

    <div>
        <x-label for="nominal" value="Nominal" />
        <x-input id="nominal" name="nominal" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('nominal', $purchasePrice->nominal ?? 0)" required />
        <x-input-error for="nominal" class="mt-2" />
    </div>

    <div>
        <x-label for="keterangan" value="Keterangan" />
        <x-input id="keterangan" name="keterangan" type="text" class="mt-1 block w-full" :value="old('keterangan', $purchasePrice->keterangan ?? '')" />
        <x-input-error for="keterangan" class="mt-2" />
    </div>
</div>
