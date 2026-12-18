<x-app-layout title="Sales Order">
    <style>
        .so-fulfillment { display: inline-flex; min-width: 175px; flex-direction: column; gap: 8px; padding: 10px 14px; border: 1px solid var(--so-border); border-radius: 12px; background: var(--so-bg); color: var(--so-color); text-decoration: none; }
        .so-fulfillment:hover { filter: brightness(.96); }
        .so-fulfillment:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
        .so-fulfillment-label { display: flex; align-items: center; justify-content: space-between; gap: 16px; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .so-fulfillment-track { height: 5px; overflow: hidden; border-radius: 999px; background: var(--so-track); }
        .so-fulfillment-track > span { display: block; height: 100%; border-radius: inherit; background: currentColor; }
        .so-fulfillment.is-empty, .so-fulfillment.is-cancelled { --so-bg: #f1f5f9; --so-border: #cbd5e1; --so-color: #475569; --so-track: #dce3ec; }
        .so-fulfillment.is-partial { --so-bg: #fffbeb; --so-border: #fcd34d; --so-color: #92400e; --so-track: #fde68a; }
        .so-fulfillment.is-complete { --so-bg: #ecfdf5; --so-border: #6ee7b7; --so-color: #047857; --so-track: #a7f3d0; }
        [data-theme="dark"] .so-fulfillment.is-empty, [data-theme="dark"] .so-fulfillment.is-cancelled { --so-bg: #273449; --so-border: #536278; --so-color: #cbd5e1; --so-track: #415169; }
        [data-theme="dark"] .so-fulfillment.is-partial { --so-bg: #3d301b; --so-border: #8b6725; --so-color: #fcd34d; --so-track: #624b25; }
        [data-theme="dark"] .so-fulfillment.is-complete { --so-bg: #153b33; --so-border: #2d8067; --so-color: #6ee7b7; --so-track: #245d4d; }
    </style>
    <div class="py-8">
        <div class="mx-auto w-full px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Sales Order</h1>
                        <p class="text-sm text-gray-500">Draft tanpa DO kedaluwarsa otomatis 12 jam sejak dibuat: diarsipkan dan reservasi stok dilepas. Edit tidak memperpanjang batas waktu.</p>
                    </div>

                    <a href="{{ route('sales-orders.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Tambah Sales Order</a>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
                @endif

                <form id="sales-order-bulk-status-form" method="POST" action="{{ route('sales-orders.bulk-status') }}" class="mb-4 hidden rounded-md border border-indigo-200 bg-indigo-50 px-4 py-3" data-bulk-status-bar>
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
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Dokumen</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jumlah Item</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total DPP</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Diskon</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total PPN</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Harga</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Created At</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status Pemenuhan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($salesOrders as $salesOrder)
                                @php
                                    $editLocked = \App\Support\TransactionEditLock::isLocked($salesOrder->status);
                                @endphp
                                <tr>
                                    <td class="px-4 py-3">
                                        <input type="checkbox" name="ids[]" value="{{ $salesOrder->id }}" form="sales-order-bulk-status-form" @disabled($editLocked) @unless($editLocked) data-row-check @endunless class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $salesOrder->doc_no }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $salesOrder->customer?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ $salesOrder->status === 'post' ? 'Approved (legacy post)' : ucfirst($salesOrder->status) }}
                                        @if ($salesOrder->status === 'draft' && $salesOrder->created_at)
                                            <div class="text-xs text-gray-500">Batas draft: {{ $salesOrder->created_at->copy()->addHours(\App\Support\ExpireSalesOrderDrafts::HOURS)->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $salesOrder->details_count }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $salesOrder->total_dpp, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $salesOrder->total_disc, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $salesOrder->total_ppn, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ number_format((float) $salesOrder->grand_total, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ optional($salesOrder->created_at)->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @php
                                            $stockProgress = $fulfillment[$salesOrder->id];
                                            $percentage = $stockProgress['percentage'];
                                            $tone = $salesOrder->status === 'cancelled' ? 'cancelled' : ($stockProgress['complete'] ? 'complete' : ($percentage > 0 ? 'partial' : 'empty'));
                                            $percentageLabel = number_format($percentage, $percentage == floor($percentage) ? 0 : 2, ',', '.');
                                        @endphp
                                        <a href="{{ route('sales-orders.fulfillment', $salesOrder) }}" class="so-fulfillment is-{{ $tone }}" title="Pemenuhan stok berdasarkan qty Load Barang berstatus Post">
                                            <span class="so-fulfillment-label"><span>{{ $stockProgress['status'] }}</span><span>{{ $percentageLabel }}%</span></span>
                                            <span class="so-fulfillment-track" role="progressbar" aria-label="Pemenuhan stok {{ $salesOrder->doc_no }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
                                                <span style="width: {{ $percentage }}%"></span>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            @include('transactions._print-button', ['type' => 'sales-orders', 'transaction' => $salesOrder])

                                            @if ($editLocked)
                                                <button type="button" disabled class="inline-flex items-center rounded-md border border-gray-200 bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-500">Edit</button>
                                            @else
                                                <a href="{{ route('sales-orders.edit', $salesOrder) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            @endif

                                            @unless ($editLocked)
                                                <form method="POST" action="{{ route('sales-orders.destroy', $salesOrder) }}">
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
                                    <td colspan="12" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data sales order.</td>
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
