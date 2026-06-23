<x-app-layout title="Edit Stok Kartu">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Stok Kartu</h1>
                        <p class="text-sm text-gray-500">Ubah data histori stok kartu yang sudah terbentuk dari transaksi</p>
                    </div>
                    <a href="{{ route('stock-movements.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Stok Kartu</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('stock-movements.update', $stockMovement) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <x-label for="barang_id" value="Barang" />
                            <select id="barang_id" name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">- Pilih Barang -</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected(old('barang_id', $stockMovement->barang_id) == $item->id)>
                                        {{ $item->nama }} ({{ $item->sku }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error for="barang_id" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="gudang_id" value="Gudang" />
                            <select id="gudang_id" name="gudang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">- Pilih Gudang -</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('gudang_id', $stockMovement->gudang_id) == $warehouse->id)>
                                        {{ $warehouse->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error for="gudang_id" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="trx_at" value="Tanggal Transaksi" />
                            <x-input id="trx_at" name="trx_at" type="datetime-local" class="mt-1 block w-full" :value="old('trx_at', $stockMovement->trx_at?->format('Y-m-d\\TH:i'))" />
                            <x-input-error for="trx_at" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="trx_type" value="Tipe Transaksi" />
                            <x-input id="trx_type" name="trx_type" type="text" class="mt-1 block w-full" :value="old('trx_type', $stockMovement->trx_type)" />
                            <x-input-error for="trx_type" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="trx_id" value="ID Transaksi" />
                            <x-input id="trx_id" name="trx_id" type="number" min="0" class="mt-1 block w-full" :value="old('trx_id', $stockMovement->trx_id)" />
                            <x-input-error for="trx_id" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="doc_no" value="Doc No" />
                            <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full" :value="old('doc_no', $stockMovement->doc_no)" />
                            <x-input-error for="doc_no" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="qty_in" value="Qty Masuk" />
                            <x-input id="qty_in" name="qty_in" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('qty_in', $stockMovement->qty_in)" required />
                            <x-input-error for="qty_in" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="qty_out" value="Qty Keluar" />
                            <x-input id="qty_out" name="qty_out" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('qty_out', $stockMovement->qty_out)" required />
                            <x-input-error for="qty_out" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="balance" value="Saldo" />
                            <x-input id="balance" name="balance" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('balance', $stockMovement->balance)" required />
                            <x-input-error for="balance" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Stok Kartu</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
