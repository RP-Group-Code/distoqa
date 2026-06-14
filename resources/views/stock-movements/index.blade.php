<x-app-layout title="Stok Kartu">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <h1 class="text-xl font-semibold text-gray-900">Stok Kartu</h1>
                    <p class="text-sm text-gray-500">Riwayat pergerakan stok otomatis dari transaksi masuk dan keluar</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Gudang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tipe Transaksi</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Trx ID</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Masuk</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Keluar</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Saldo</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($stockMovements as $stockMovement)
                                @php
                                    $transactionLabel = match ($stockMovement->trx_type) {
                                        'purchase_invoice' => 'Pembelian Masuk',
                                        'sales_order' => 'Reserve Sales Order',
                                        'warehouse_load' => 'Transfer ke Load Gudang',
                                        'sales_invoice' => 'Penjualan Final',
                                        default => $stockMovement->trx_type ?: '-',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stockMovement->trx_at?->format('d-m-Y H:i') ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $stockMovement->item?->nama ?: '-' }}
                                        @if ($stockMovement->item?->sku)
                                            <div class="text-xs text-gray-500">{{ $stockMovement->item->sku }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stockMovement->warehouse?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $transactionLabel }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $stockMovement->trx_id ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stockMovement->qty_in, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stockMovement->qty_out, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $stockMovement->balance, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('stock-movements.edit', $stockMovement) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            <form method="POST" action="{{ route('stock-movements.destroy', $stockMovement) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data stok kartu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
