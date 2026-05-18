<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="barang_id" value="Barang" />
        <select id="barang_id" name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">Pilih barang</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected((string) old('barang_id', $salesPrice->barang_id ?? '') === (string) $item->id)>
                    {{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="barang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="gorup_customer_id" value="Group Customer" />
        <select id="gorup_customer_id" name="gorup_customer_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">Semua Group Customer</option>
            @foreach ($groupCustomers as $groupCustomer)
                <option value="{{ $groupCustomer->id }}" @selected((string) old('gorup_customer_id', $salesPrice->gorup_customer_id ?? '') === (string) $groupCustomer->id)>
                    {{ $groupCustomer->nama }}{{ $groupCustomer->kode ? ' (' . $groupCustomer->kode . ')' : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="gorup_customer_id" class="mt-2" />
    </div>

    <div>
        <x-label for="harga" value="Harga" />
        <x-input id="harga" name="harga" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('harga', $salesPrice->harga ?? 0)" required />
        <x-input-error for="harga" class="mt-2" />
    </div>

    <div>
        <x-label for="berlaku_mulai" value="Berlaku Mulai" />
        <x-input id="berlaku_mulai" name="berlaku_mulai" type="date" class="mt-1 block w-full" :value="old('berlaku_mulai', optional($salesPrice->berlaku_mulai ?? null)->format('Y-m-d'))" />
        <x-input-error for="berlaku_mulai" class="mt-2" />
    </div>

    <div>
        <x-label for="berlaku_sampai" value="Berlaku Sampai" />
        <x-input id="berlaku_sampai" name="berlaku_sampai" type="date" class="mt-1 block w-full" :value="old('berlaku_sampai', optional($salesPrice->berlaku_sampai ?? null)->format('Y-m-d'))" />
        <x-input-error for="berlaku_sampai" class="mt-2" />
    </div>
</div>
