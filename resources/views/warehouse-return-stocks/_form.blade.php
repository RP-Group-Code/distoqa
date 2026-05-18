<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <x-label for="barang_id" value="Barang" />
        <select id="barang_id" name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">Pilih barang</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected(old('barang_id', $returnStock->barang_id ?? '') == $item->id)>
                    {{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="barang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="gudang_id" value="Gudang" />
        <select id="gudang_id" name="gudang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">Pilih gudang</option>
            @foreach ($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected(old('gudang_id', $returnStock->gudang_id ?? '') == $warehouse->id)>
                    {{ $warehouse->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="gudang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="qty" value="Qty Retur Stock" />
        <x-input id="qty" name="qty" type="number" min="0" step="0.01" class="mt-1 block w-full" :value="old('qty', $returnStock->qty ?? 0)" required />
        <x-input-error for="qty" class="mt-2" />
    </div>
</div>

