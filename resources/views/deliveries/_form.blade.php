@php
    $statusOptions = ['draft', 'pending', 'delivered', 'post'];

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($delivery)
            ? $delivery->details->map(fn ($detail) => [
                'barang_id' => $detail->barang_id,
                'qty' => (float) $detail->qty,
            ])->toArray()
            : [];
    }

    $salesOrdersPayload = $salesOrders
        ->map(function ($salesOrder) {
            return [
                'id' => $salesOrder->id,
                'doc_no' => $salesOrder->doc_no,
                'customer_name' => $salesOrder->customer?->nama,
                'status' => $salesOrder->status,
                'details' => $salesOrder->details
                    ->groupBy('barang_id')->map(function ($lines) {
                        $detail = $lines->first();
                        $itemName = $detail->item?->nama ?? ('Barang ID ' . $detail->barang_id);
                        $itemSku = $detail->item?->sku;

                        return [
                            'barang_id' => (int) $detail->barang_id,
                            'barang_label' => $itemName . ($itemSku ? ' (' . $itemSku . ')' : ''),
                            'qty_so' => (float) $lines->sum('qty'),
                        ];
                    })
                    ->values()
                    ->all(),
            ];
        })
        ->values()
        ->all();

    $selectedSoId = (string) old('sales_order_head_id', $delivery->sales_order_head_id ?? '');

    $selectedSoRecord = collect($salesOrdersPayload)->firstWhere('id', (int) $selectedSoId);
    $selectedSoDetails = $selectedSoRecord['details'] ?? [];

    $qtyByBarangFromInput = collect($detailRows)
        ->mapWithKeys(function ($row) {
            return [
                (int) ($row['barang_id'] ?? 0) => (float) ($row['qty'] ?? 0),
            ];
        })
        ->all();

    $initialRows = [];

    foreach ($selectedSoDetails as $detail) {
        $barangId = (int) $detail['barang_id'];
        $initialRows[] = [
            'barang_id' => $barangId,
            'barang_label' => $detail['barang_label'],
            'qty_so' => (float) $detail['qty_so'],
            'qty' => array_key_exists($barangId, $qtyByBarangFromInput) ? (float) $qtyByBarangFromInput[$barangId] : (float) $detail['qty_so'],
        ];
    }
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <x-label for="doc_no" value="Doc No" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($delivery->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="sales_order_head_id" value="Sales Order" />
        <select id="sales_order_head_id" name="sales_order_head_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih sales order" required>
            <option value="">Pilih sales order</option>
            @foreach ($salesOrders as $salesOrder)
                <option value="{{ $salesOrder->id }}" @selected((string) old('sales_order_head_id', $delivery->sales_order_head_id ?? '') === (string) $salesOrder->id)>
                    {{ $salesOrder->doc_no }}{{ $salesOrder->customer?->nama ? ' | '.$salesOrder->customer->nama : '' }}{{ $salesOrder->status ? ' | '.strtoupper($salesOrder->status) : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="sales_order_head_id" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        @if (isset($delivery))
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($statusOptions as $statusOption)
                    <option value="{{ $statusOption }}" @selected(old('status', $delivery->status ?? 'draft') === $statusOption)>{{ ucfirst($statusOption) }}</option>
                @endforeach
            </select>
        @else
            <input type="hidden" name="status" value="draft">
            <select id="status" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 text-gray-500 shadow-sm" disabled>
                <option value="draft" selected>Draft</option>
            </select>
        @endif
        <x-input-error for="status" class="mt-2" />
    </div>
</div>

<div class="mt-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Detail Barang Delivery</h2>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Sisa Qty SO untuk DO</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Kirim</th>
                </tr>
            </thead>
            <tbody id="detail-body" class="divide-y divide-gray-100 bg-white">
                @forelse ($initialRows as $index => $row)
                    <tr>
                        <td class="px-3 py-2 align-top">
                            <input type="hidden" name="details[{{ $index }}][barang_id]" data-field="barang_id" value="{{ $row['barang_id'] }}">
                            <input type="text" value="{{ $row['barang_label'] }}" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" data-field="qty_so" value="{{ number_format((float) $row['qty_so'], 2, '.', '') }}" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][qty]" data-field="qty" value="{{ number_format((float) $row['qty'], 2, '.', '') }}" min="0" step="0.01" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-sm text-gray-500">
                            Pilih Sales Order untuk memunculkan detail barang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($salesOrders->isEmpty())
    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-700">
        Belum ada Sales Order yang tersedia. Pilih SO berstatus Approved yang masih memiliki sisa qty belum dialokasikan ke DO.
    </div>
@endif

<template id="detail-row-template">
    <tr>
        <td class="px-3 py-2 align-top">
            <input type="hidden" data-field="barang_id" value="">
            <input type="text" data-field="barang_label" value="" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="qty_so" value="0.00" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="qty" value="0.00" min="0" step="0.01" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        </td>
    </tr>
</template>

<x-duplicate-item-warning />

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const detailBody = document.getElementById('detail-body');
            const template = document.getElementById('detail-row-template');
            const salesOrderSelect = document.getElementById('sales_order_head_id');
            const salesOrders = @json($salesOrdersPayload);
            const salesOrderMap = new Map(salesOrders.map((salesOrder) => [String(salesOrder.id), salesOrder]));

            if (!detailBody || !template || !salesOrderSelect) {
                return;
            }

            window.initTomSelectIn?.(document);

            let initialSoId = salesOrderSelect.value || '';

            const clearRows = () => {
                detailBody.innerHTML = `
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-sm text-gray-500">
                            Pilih Sales Order untuk memunculkan detail barang.
                        </td>
                    </tr>
                `;
            };

            const reindexRows = () => {
                detailBody.querySelectorAll('tr').forEach((row, index) => {
                    const barangField = row.querySelector('[data-field="barang_id"]');
                    const qtyField = row.querySelector('[data-field="qty"]');

                    if (barangField) {
                        barangField.name = `details[${index}][barang_id]`;
                    }

                    if (qtyField) {
                        qtyField.name = `details[${index}][qty]`;
                    }
                });
            };

            const getCurrentRowsQtyByBarang = () => {
                const map = new Map();
                detailBody.querySelectorAll('tr').forEach((row) => {
                    const barangField = row.querySelector('[data-field="barang_id"]');
                    const qtyField = row.querySelector('[data-field="qty"]');
                    const barangId = String(barangField?.value || '');

                    if (!barangId || !qtyField) {
                        return;
                    }

                    map.set(barangId, Number(qtyField.value || 0));
                });

                return map;
            };

            const redrawRowsFromSalesOrder = (salesOrderId, keepCurrentQty = false) => {
                const selected = salesOrderMap.get(String(salesOrderId || ''));
                const details = Array.isArray(selected?.details) ? selected.details : [];
                const currentQtyMap = keepCurrentQty ? getCurrentRowsQtyByBarang() : new Map();

                if (!details.length) {
                    clearRows();
                    return;
                }

                detailBody.innerHTML = '';

                details.forEach((detail) => {
                    const fragment = template.content.cloneNode(true);
                    detailBody.appendChild(fragment);
                    const row = detailBody.lastElementChild;

                    const barangField = row.querySelector('[data-field="barang_id"]');
                    const labelField = row.querySelector('[data-field="barang_label"]');
                    const qtySoField = row.querySelector('[data-field="qty_so"]');
                    const qtyField = row.querySelector('[data-field="qty"]');

                    const barangId = String(detail.barang_id);
                    const qtySo = Number(detail.qty_so || 0);
                    const qtyKirim = keepCurrentQty && currentQtyMap.has(barangId)
                        ? Number(currentQtyMap.get(barangId) || 0)
                        : qtySo;

                    if (barangField) {
                        barangField.value = barangId;
                    }

                    if (labelField) {
                        labelField.value = detail.barang_label || `Barang ID ${barangId}`;
                    }

                    if (qtySoField) {
                        qtySoField.value = qtySo.toFixed(2);
                    }

                    if (qtyField) {
                        qtyField.max = qtySo.toFixed(2);
                        qtyField.value = qtyKirim.toFixed(2);
                    }
                });

                reindexRows();
            };

            const hasQtyAdjustment = () => {
                return Array.from(detailBody.querySelectorAll('tr')).some((row) => {
                    const qtyField = row.querySelector('[data-field="qty"]');
                    const qtySoField = row.querySelector('[data-field="qty_so"]');

                    if (!qtyField || !qtySoField) {
                        return false;
                    }

                    return Number(qtyField.value || 0) !== Number(qtySoField.value || 0);
                });
            };

            const askBeforeReplaceRows = async () => {
                if (!window.Swal || typeof window.Swal.fire !== 'function') {
                    return window.confirm('Detail barang akan menyesuaikan data SO yang dipilih. Lanjutkan?');
                }

                const result = await window.Swal.fire({
                    icon: 'question',
                    title: 'Muat Detail Dari SO?',
                    text: 'Perubahan qty kirim saat ini akan diganti dengan data barang dari SO yang dipilih.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Muat',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#2563eb',
                });

                return Boolean(result.isConfirmed);
            };

            salesOrderSelect.addEventListener('change', async function () {
                const selectedSoId = salesOrderSelect.value || '';

                if (!selectedSoId) {
                    clearRows();
                    initialSoId = selectedSoId;
                    return;
                }

                if (selectedSoId === initialSoId) {
                    redrawRowsFromSalesOrder(selectedSoId, true);
                    return;
                }

                if (hasQtyAdjustment()) {
                    const confirmed = await askBeforeReplaceRows();
                    if (!confirmed) {
                        if (salesOrderSelect.tomselect) {
                            salesOrderSelect.tomselect.setValue(initialSoId, true);
                        } else {
                            salesOrderSelect.value = initialSoId;
                        }
                        return;
                    }
                }

                redrawRowsFromSalesOrder(selectedSoId, false);
                initialSoId = selectedSoId;
            });

            if (initialSoId) {
                redrawRowsFromSalesOrder(initialSoId, true);
            } else {
                clearRows();
            }
        });
    </script>
@endpush
