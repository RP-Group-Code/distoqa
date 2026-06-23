<x-app-layout title="Detail Stok Kartu">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Detail Stok Kartu</h1>
                        <p class="text-sm text-gray-500">Audit histori transaksi stok kartu berdasarkan dokumen sumber.</p>
                    </div>
                    <a href="{{ route('stock-movements.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Stok Kartu</a>
                </div>

                @php
                    $transactionLabel = match ($stockMovement->trx_type) {
                        'purchase_invoice' => 'Pembelian Masuk',
                        'sales_order' => 'Reserve Sales Order',
                        'warehouse_load' => 'Transfer ke Load Gudang',
                        'sales_invoice' => 'Penjualan Final',
                        default => $stockMovement->trx_type ?: '-',
                    };
                @endphp

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Doc No Stok Kartu</div>
                        <div class="mt-2 text-sm font-semibold text-slate-900">{{ $stockMovement->doc_no ?: '-' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe Transaksi</div>
                        <div class="mt-2 text-sm font-semibold text-slate-900">{{ $transactionLabel }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</div>
                        <div class="mt-2 text-sm font-semibold text-slate-900">{{ $stockMovement->trx_at?->format('d-m-Y H:i') ?: '-' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Referensi Trx</div>
                        <div class="mt-2 text-sm font-semibold text-slate-900">{{ $stockMovement->trx_id ?: '-' }}</div>
                    </div>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <div class="rounded-xl border border-gray-100 bg-white shadow-sm">
                        <div class="border-b border-gray-100 px-5 py-4">
                            <h2 class="text-base font-semibold text-gray-900">History Dokumen</h2>
                            <p class="text-sm text-gray-500">Urutan dokumen dari awal transaksi sampai dokumen final terkait.</p>
                        </div>
                        <div class="p-5">
                            @if (count($documentHistory) > 0)
                                <div class="space-y-4">
                                    @foreach ($documentHistory as $history)
                                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $history['label'] }}</div>
                                            <div class="mt-1 text-sm font-semibold text-slate-900">{{ $history['doc_no'] }}</div>
                                            <div class="mt-1 text-xs text-slate-500">Status: {{ $history['status'] ?: '-' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-lg border border-dashed border-slate-200 px-4 py-5 text-sm text-slate-500">
                                    Belum ada histori dokumen terkait yang bisa ditampilkan.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white shadow-sm">
                        <div class="border-b border-gray-100 px-5 py-4">
                            <h2 class="text-base font-semibold text-gray-900">Barang Final Transaksi</h2>
                            <p class="text-sm text-gray-500">Daftar barang dan qty final dari dokumen sumber transaksi yang membentuk stok kartu.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">SKU</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Final</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @forelse ($transactionItems as $transactionItem)
                                        <tr>
                                            <td class="px-4 py-3 text-sm text-gray-900">{{ $transactionItem['name'] }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-600">{{ $transactionItem['sku'] ?: '-' }}</td>
                                            <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">{{ number_format((float) $transactionItem['qty'], 2, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada detail barang transaksi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mt-8 rounded-xl border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-5 py-4">
                        <h2 class="text-base font-semibold text-gray-900">Baris Mutasi Stok Kartu</h2>
                        <p class="text-sm text-gray-500">Tampilan audit saldo sebelum transaksi, nomor dokumen terkait, perubahan qty, dan saldo sesudah transaksi.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Tanggal</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Doc Terkait</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Gudang Asal</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Gudang Tujuan</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Saldo Sebelum</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Masuk</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Keluar</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Saldo Sesudah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($movementGroup as $movement)
                                    @php
                                        $qtyIn = (float) $movement->qty_in;
                                        $qtyOut = (float) $movement->qty_out;
                                        $afterBalance = (float) $movement->balance;
                                        $beforeBalance = $afterBalance - $qtyIn + $qtyOut;
                                        $beforeBalanceClass = $beforeBalance < 0 ? 'text-rose-700' : 'text-gray-900';
                                        $afterBalanceClass = $afterBalance < 0 ? 'text-rose-700' : 'text-gray-900';
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->trx_at?->format('d-m-Y H:i') ?: '-' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            <div class="font-medium text-gray-900">{{ $latestTransactionDocument['doc_no'] ?? '-' }}</div>
                                            <div class="text-xs text-gray-500">{{ $latestTransactionDocument['label'] ?? $transactionLabel }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ $movement->item?->nama ?: '-' }}
                                            @if ($movement->item?->sku)
                                                <div class="text-xs text-gray-500">{{ $movement->item->sku }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            {{ $warehouseFlow['source'] ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouseFlow['target'] ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-medium {{ $beforeBalanceClass }}">{{ number_format($beforeBalance, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-sm text-emerald-700">{{ number_format((float) $movement->qty_in, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-sm text-rose-700">{{ number_format((float) $movement->qty_out, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right text-sm font-semibold {{ $afterBalanceClass }}">{{ number_format($afterBalance, 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada baris mutasi untuk transaksi ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
