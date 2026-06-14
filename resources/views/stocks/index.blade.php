<x-app-layout title="Saldo Stok">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <h1 class="text-xl font-semibold text-gray-900">Saldo Stok</h1>
                    <p class="text-sm text-gray-500">Ketersediaan barang pada setiap gudang di master gudang</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode Gudang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tipe Gudang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stok Tersedia</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Reserved</th>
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
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stock->warehouse?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stock->warehouse?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stock->qty_available, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stock->qty_reserved, 2, ',', '.') }}</td>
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
                                    <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data saldo stok.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-10 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Subtotal Stok Per Barang</h2>
                    <p class="text-sm text-gray-500">Ringkasan total stok per barang dari seluruh gudang, termasuk qty tersedia dan qty reserved</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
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
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ number_format((float) $stockSubtotal->subtotal_qty, 2, ',', '.') }}</td>
                                    @foreach ($warehouses as $warehouse)
                                        <td class="px-4 py-3 text-sm text-gray-700">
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
