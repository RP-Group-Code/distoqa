<x-app-layout title="Invoice Pembelian">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Invoice Pembelian</h1>
                        <p class="text-sm text-gray-500">Transaksi invoice pembelian</p>
                    </div>

                    <a href="{{ route('purchase-invoices.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Tambah Invoice Pembelian</a>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
                @endif

                <form id="purchase-invoice-bulk-status-form" method="POST" action="{{ route('purchase-invoices.bulk-status') }}" class="mb-4 hidden rounded-md border border-indigo-200 bg-indigo-50 px-4 py-3" data-bulk-status-bar>
                    @csrf
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm font-medium text-indigo-800"><span data-selected-count>0</span> data dipilih</p>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <select name="status" class="rounded-md border-indigo-200 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                @foreach ($statusOptions as $statusOption)
                                    <option value="{{ $statusOption }}">{{ ucfirst(str_replace('_', ' ', $statusOption)) }}</option>
                                @endforeach
                            </select>
                            <x-button type="submit">Update Status</x-button>
                        </div>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left">
                                    <input type="checkbox" data-check-all class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                </th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Doc No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Order</th>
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
                            @forelse ($purchaseInvoices as $purchaseInvoice)
                                @php($editLocked = \App\Support\TransactionEditLock::isLocked($purchaseInvoice->status))
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="ids[]" value="{{ $purchaseInvoice->id }}" form="purchase-invoice-bulk-status-form" @disabled($editLocked) @unless($editLocked) data-row-check @endunless class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $purchaseInvoice->doc_no }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $purchaseInvoice->purchaseOrder?->supplier?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $purchaseInvoice->purchaseOrder?->doc_no ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $purchaseInvoice->overdue_date ? \Carbon\Carbon::parse($purchaseInvoice->overdue_date)->format('d/m/Y') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $purchaseInvoice->status }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $purchaseInvoice->details_count }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $purchaseInvoice->total_dpp, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $purchaseInvoice->total_disc, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $purchaseInvoice->total_ppn, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ number_format((float) $purchaseInvoice->grand_total, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            @include('transactions._print-button', ['type' => 'purchase-invoices', 'transaction' => $purchaseInvoice])

                                            @if ($editLocked)
                                                <button type="button" disabled class="inline-flex items-center rounded-md border border-gray-200 bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-500">Edit</button>
                                            @else
                                                <a href="{{ route('purchase-invoices.edit', $purchaseInvoice) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            @endif

                                            @unless ($editLocked)
                                                <form method="POST" action="{{ route('purchase-invoices.destroy', $purchaseInvoice) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Delete</button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data invoice pembelian.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const checkAll = document.querySelector('[data-check-all]');
            const checks = Array.from(document.querySelectorAll('[data-row-check]'));
            const bar = document.querySelector('[data-bulk-status-bar]');
            const count = document.querySelector('[data-selected-count]');

            const refresh = () => {
                const selected = checks.filter((check) => check.checked).length;
                if (bar) bar.classList.toggle('hidden', selected === 0);
                if (count) count.textContent = selected;
                if (checkAll) {
                    checkAll.checked = selected > 0 && selected === checks.length;
                    checkAll.indeterminate = selected > 0 && selected < checks.length;
                }
            };

            checkAll?.addEventListener('change', () => {
                checks.forEach((check) => check.checked = checkAll.checked);
                refresh();
            });
            checks.forEach((check) => check.addEventListener('change', refresh));
            refresh();
        });
    </script>
</x-app-layout>
