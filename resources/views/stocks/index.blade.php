<x-app-layout title="Saldo Stok">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <h1 class="text-xl font-semibold text-gray-900">Saldo Stok</h1>
                    <p class="text-sm text-gray-500">Semua qty menggunakan satuan terkecil barang. Stok tersedia belum termasuk qty reserved; SO mengambil stok dari GDG-M01.</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                <form method="GET" action="{{ route('stocks.index') }}" class="mb-5 flex flex-wrap items-end gap-4">
                    <input type="hidden" name="filter" value="1">
                    <label class="text-sm">Gudang
                        <select name="gudang_id" class="block rounded-md border-gray-300">
                            <option value="">Semua gudang</option>
                            @foreach ($warehouseOptions as $option)
                                <option value="{{ $option->id }}" @selected(request('gudang_id') == $option->id)>{{ $option->kode }} · {{ $option->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Nama barang
                        <select name="barang_id" class="block rounded-md border-gray-300">
                            <option value="">Semua barang</option>
                            @foreach ($itemOptions as $item)
                                <option value="{{ $item->id }}" @selected(request('barang_id') == $item->id)>{{ $item->nama }} · {{ $item->sku }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Kata kunci nama atau SKU
                        <input name="barang" value="{{ request('barang') }}" maxlength="100" class="block rounded-md border-gray-300">
                    </label>
                    <fieldset class="text-sm">
                        <legend>Kolom jumlah pada rincian dan unduhan</legend>
                        @foreach ($quantityLabels as $key => $label)
                            <label class="mr-2"><input type="checkbox" name="columns[]" value="{{ $key }}" @checked(isset($columns[$key]))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <x-button type="submit">Terapkan</x-button>
                    <a href="{{ route('stocks.index') }}" class="text-sm text-indigo-600">Reset filter</a>
                </form>

                <div class="overflow-x-auto">
                    <table data-stock-report data-datatable-title="Saldo Stok" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode Gudang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tipe Gudang</th>
                                @foreach ($columns as $label)
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $label }}</th>
                                @endforeach
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($stocks as $stock)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $stock->item?->nama ?: '-' }}
                                        @if ($stock->item?->sku)
                                            <div class="text-xs text-gray-500">{{ $stock->item->sku }}</div>
                                        @endif
                                        <div class="text-xs text-gray-500">Satuan terkecil: {{ $stock->item?->satuan1?->nama ?? 'Belum diatur' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stock->warehouse?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stock->warehouse?->nama ?: '-' }}</td>
                                    @foreach ($columns as $key => $label)
                                        <td data-quantity="{{ $stock->{$key} }}" class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stock->{$key}, 2, ',', '.') }}</td>
                                    @endforeach
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('stocks.edit', $stock) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            <form method="POST" action="{{ route('stocks.destroy', $stock) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 4 + count($columns) }}" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data saldo stok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-10 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Subtotal Stok Per Barang</h2>
                    <p class="text-sm text-gray-500">Jumlah stok tersedia dan reserved pada gudang sesuai filter, dalam satuan terkecil setiap barang.</p>
                </div>

                <div class="overflow-x-auto">
                    <table data-stock-report data-datatable-title="Subtotal Stok Per Barang" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Subtotal Qty</th>
                                @foreach ($warehouses as $warehouse)
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $warehouse->kode }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($stockSubtotals as $stockSubtotal)
                                @php
                                    $warehouseQuantities = $stockWarehouseMap->get((int) $stockSubtotal->barang_id, collect());
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $stockSubtotal->item?->nama ?: '-' }}
                                        @if ($stockSubtotal->item?->sku)
                                            <div class="text-xs text-gray-500">{{ $stockSubtotal->item->sku }}</div>
                                        @endif
                                        <div class="text-xs text-gray-500">Satuan terkecil: {{ $stockSubtotal->item?->satuan1?->nama ?? 'Belum diatur' }}</div>
                                    </td>
                                    <td data-quantity="{{ $stockSubtotal->subtotal_qty }}" class="px-4 py-3 text-sm font-medium text-gray-900">{{ number_format((float) $stockSubtotal->subtotal_qty, 2, ',', '.') }}</td>
                                    @foreach ($warehouses as $warehouse)
                                        <td data-quantity="{{ $warehouseQuantities->get((int) $warehouse->id, 0) }}" class="px-4 py-3 text-sm text-gray-700">
                                            {{ number_format((float) ($warehouseQuantities->get((int) $warehouse->id, 0)), 2, ',', '.') }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 2 + $warehouses->count() }}" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada subtotal saldo stok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
