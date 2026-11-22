<x-app-layout title="Data Pembelian">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <h1 class="text-xl font-semibold text-gray-900">Data Pembelian</h1>
                    <p class="text-sm text-gray-500">Transaksi pembelian final yang terbentuk otomatis dari invoice pembelian</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Doc No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Order</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Invoice Pembelian</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jatuh Tempo</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Detail</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total DPP</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Diskon</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total PPN</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Harga</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($pembelians as $pembelian)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $pembelian->doc_no }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->supplier?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->purchaseOrder?->doc_no ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->purchaseInvoice?->doc_no ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->overdue_date ? \Carbon\Carbon::parse($pembelian->overdue_date)->format('d/m/Y') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->status }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $pembelian->details_count }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $pembelian->total_dpp, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $pembelian->total_disc, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $pembelian->total_ppn, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ number_format((float) $pembelian->grand_total, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @include('transactions._print-button', ['type' => 'pembelians', 'transaction' => $pembelian])
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data pembelian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
