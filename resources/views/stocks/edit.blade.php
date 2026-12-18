<x-app-layout title="Edit Saldo Stok">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Saldo Stok</h1>
                        <p class="text-sm text-gray-500">Masukkan semua qty dalam satuan terkecil barang yang dipilih, bukan jumlah pack/dus. Stok tersedia belum termasuk qty reserved.</p>
                    </div>
                    <a href="{{ route('stocks.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Saldo Stok</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('stocks.update', $stock) }}">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <x-label for="barang_id" value="Barang" />
                            <select id="barang_id" name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">- Pilih Barang -</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected(old('barang_id', $stock->barang_id) == $item->id)>
                                        {{ $item->nama }} ({{ $item->sku }}) · Satuan terkecil: {{ $item->satuan1?->nama ?? 'Belum diatur' }}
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
                                    <option value="{{ $warehouse->id }}" @selected(old('gudang_id', $stock->gudang_id) == $warehouse->id)>
                                        {{ $warehouse->nama }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error for="gudang_id" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="qty_available" value="Stok Tersedia (satuan terkecil)" />
                            <x-input id="qty_available" name="qty_available" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('qty_available', $stock->qty_available)" required />
                            <x-input-error for="qty_available" class="mt-2" />
                        </div>

                        <div>
                            <x-label for="qty_reserved" value="Qty Reserved" />
                            <x-input id="qty_reserved" name="qty_reserved" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('qty_reserved', $stock->qty_reserved)" required />
                            <x-input-error for="qty_reserved" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Saldo Stok</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
