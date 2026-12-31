@php
    $editing = isset($item);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="Kdbrg" value="Kdbarang" />
        <x-input id="Kdbrg" name="Kdbrg" type="text" class="mt-1 block w-full" :value="old('Kdbrg', $item->Kdbrg ?? '')" />
        <x-input-error for="Kdbrg" class="mt-2" />
    </div>

    <div>
        <x-label for="sku" value="SKU" />
        <x-input id="sku" name="sku" type="text" class="mt-1 block w-full" :value="old('sku', $item->sku ?? '')" required />
        <x-input-error for="sku" class="mt-2" />
    </div>

    <div>
        <x-label for="barcode" value="Barcode" />
        <x-input id="barcode" name="barcode" type="text" class="mt-1 block w-full" :value="old('barcode', $item->barcode ?? '')" />
        @unless ($editing)
            <p class="mt-1 text-sm text-gray-500">Kosongkan untuk membuat barcode internal saat disimpan.</p>
        @endunless
        <x-input-error for="barcode" class="mt-2" />
    </div>

    <div>
        <x-label for="nama" value="Nama Barang" />
        <x-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $item->nama ?? '')" required />
        <x-input-error for="nama" class="mt-2" />
    </div>

    <div>
        <x-label for="track_expiry" value="Pantau Kedaluwarsa per Batch" />
        <select id="track_expiry" name="track_expiry" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="0">Tidak</option>
            <option value="1" @selected(old('track_expiry', $item->track_expiry ?? false))>Ya</option>
        </select>
        <x-input-error for="track_expiry" class="mt-2" />
    </div>

    <div>
        <x-label for="shelf_life_days" value="Masa Simpan (Hari)" />
        <x-input id="shelf_life_days" name="shelf_life_days" type="number" min="1" max="65535" class="mt-1 block w-full" :value="old('shelf_life_days', $item->shelf_life_days ?? '')" />
        <x-input-error for="shelf_life_days" class="mt-2" />
    </div>

    <div>
        <x-label for="jenis_barang_id" value="Jenis Barang" />
        <select id="jenis_barang_id" name="jenis_barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Jenis Barang -</option>
            @foreach ($itemTypes as $itemType)
                <option value="{{ $itemType->id }}" @selected(old('jenis_barang_id', $item->jenis_barang_id ?? '') == $itemType->id)>
                    {{ $itemType->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="jenis_barang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="group_barang_id" value="Group Barang" />
        <select id="group_barang_id" name="group_barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Group Barang -</option>
            @foreach ($itemGroups as $itemGroup)
                <option value="{{ $itemGroup->id }}" @selected(old('group_barang_id', $item->group_barang_id ?? '') == $itemGroup->id)>
                    {{ $itemGroup->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="group_barang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="supplier_id" value="Supplier" />
        <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Supplier -</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected(old('supplier_id', $item->supplier_id ?? '') == $supplier->id)>
                    {{ $supplier->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="supplier_id" class="mt-2" />
    </div>

    <div>
        <x-label for="gudang_id" value="Gudang" />
        <select id="gudang_id" name="gudang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Gudang -</option>
            @foreach ($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected(old('gudang_id', $item->gudang_id ?? '') == $warehouse->id)>
                    {{ $warehouse->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="gudang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="satuan_id" value="Satuan 1" />
        <select id="satuan_id" name="satuan_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Satuan -</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('satuan_id', $item->satuan_id ?? '') == $unit->id)>
                    {{ $unit->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="satuan_id" class="mt-2" />
    </div>

    <div>
        <x-label for="satuan2" value="Satuan 2 (nullable)" />
        <select id="satuan2" name="satuan2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Satuan -</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('satuan2', $item->satuan2 ?? '') == $unit->id)>
                    {{ $unit->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="satuan2" class="mt-2" />
    </div>

    <div>
        <x-label for="satuan3" value="Satuan 3 (nullable)" />
        <select id="satuan3" name="satuan3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Satuan -</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('satuan3', $item->satuan3 ?? '') == $unit->id)>
                    {{ $unit->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="satuan3" class="mt-2" />
    </div>

    <div>
        <x-label for="satuan4" value="Satuan 4 (nullable)" />
        <select id="satuan4" name="satuan4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Satuan -</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}" @selected(old('satuan4', $item->satuan4 ?? '') == $unit->id)>
                    {{ $unit->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="satuan4" class="mt-2" />
    </div>

    <div>
        <x-label for="isi1" value="Isi 1" />
        <x-input id="isi1" name="isi1" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('isi1', $item->isi1 ?? 0)" />
        <x-input-error for="isi1" class="mt-2" />
    </div>

    <div>
        <x-label for="isi2" value="Isi 2" />
        <x-input id="isi2" name="isi2" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('isi2', $item->isi2 ?? 0)" />
        <x-input-error for="isi2" class="mt-2" />
    </div>

    <div>
        <x-label for="isi3" value="Isi 3" />
        <x-input id="isi3" name="isi3" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('isi3', $item->isi3 ?? 0)" />
        <x-input-error for="isi3" class="mt-2" />
    </div>

    <div>
        <x-label for="isi4" value="Isi 4" />
        <x-input id="isi4" name="isi4" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('isi4', $item->isi4 ?? 0)" />
        <x-input-error for="isi4" class="mt-2" />
    </div>

    <div>
        <x-label for="harga_beli" value="Harga Beli" />
        <x-input id="harga_beli" name="harga_beli" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('harga_beli', $item->harga_beli ?? 0)" />
        <x-input-error for="harga_beli" class="mt-2" />
    </div>

    <div>
        <x-label for="ppn" value="PPN (%)" />
        <x-input id="ppn" name="ppn" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('ppn', $item->ppn ?? 0)" />
        <x-input-error for="ppn" class="mt-2" />
    </div>

    @if ($editing)
        <div>
            <x-label for="status" value="Status" />
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach (['active' => 'Aktif', 'inactive' => 'Non-Aktif'] as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', $item->status ?? 'active') === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <x-input-error for="status" class="mt-2" />
        </div>
    @else
        <input type="hidden" name="status" value="active">
        <div>
            <x-label value="Status" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" value="Aktif" readonly />
        </div>
    @endif

    @if ($editing)
        <div>
            <x-label value="User Input (kdUser)" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" :value="$item->inputBy?->name ? $item->inputBy->name.' (#'.$item->kdUser.')' : ($item->kdUser ?: '-')" readonly />
        </div>

        <div>
            <x-label value="Created At" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" :value="optional($item->created_at)->format('Y-m-d H:i:s')" readonly />
        </div>

        <div>
            <x-label value="Updated At" />
            <x-input type="text" class="mt-1 block w-full bg-gray-50" :value="optional($item->updated_at)->format('Y-m-d H:i:s')" readonly />
        </div>
    @endif
</div>
