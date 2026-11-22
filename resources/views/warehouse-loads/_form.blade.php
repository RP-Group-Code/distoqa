@php
    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($warehouseLoad)
            ? $warehouseLoad->details->map(fn ($detail) => [
                'barang_id' => $detail->barang_id,
                'qty' => (float) $detail->qty,
            ])->toArray()
            : [];
    }

    $deliveriesPayload = $deliveries
        ->map(function ($delivery) {
            return [
                'id' => $delivery->id,
                'doc_no' => $delivery->doc_no,
                'sales_order_doc_no' => $delivery->sales_order_doc_no,
                'details' => collect($delivery->details_payload ?? [])->map(function ($detail) {
                    return [
                        'barang_id' => (int) ($detail['barang_id'] ?? 0),
                        'barang_label' => (string) ($detail['barang_label'] ?? 'Barang'),
                        'qty_do' => (float) ($detail['qty_do'] ?? 0),
                    ];
                })->values()->all(),
            ];
        })
        ->values()
        ->all();

    $selectedDeliveryId = (string) old('delivery_head_id', $warehouseLoad->delivery_head_id ?? '');

    $selectedDeliveryRecord = collect($deliveriesPayload)->firstWhere('id', (int) $selectedDeliveryId);
    $selectedDeliveryDetails = $selectedDeliveryRecord['details'] ?? [];

    $qtyByBarangFromInput = collect($detailRows)
        ->mapWithKeys(function ($row) {
            return [
                (int) ($row['barang_id'] ?? 0) => (float) ($row['qty'] ?? 0),
            ];
        })
        ->all();

    $initialRows = [];

    foreach ($selectedDeliveryDetails as $detail) {
        $barangId = (int) $detail['barang_id'];
        $initialRows[] = [
            'barang_id' => $barangId,
            'barang_label' => $detail['barang_label'],
            'qty_do' => (float) $detail['qty_do'],
            'qty' => array_key_exists($barangId, $qtyByBarangFromInput) ? (float) $qtyByBarangFromInput[$barangId] : (float) $detail['qty_do'],
        ];
    }
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="doc_no" value="No Dokumen" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($warehouseLoad->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        @if (isset($warehouseLoad))
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status }}" @selected(old('status', $warehouseLoad->status ?? 'draft') === $status)>
                        {{ strtoupper($status) }}
                    </option>
                @endforeach
            </select>
        @else
            <input type="hidden" name="status" value="draft">
            <select id="status" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 text-gray-500 shadow-sm" disabled>
                <option value="draft" selected>DRAFT</option>
            </select>
        @endif
        <x-input-error for="status" class="mt-2" />
    </div>

    <div>
        <x-label for="delivery_head_id" value="Delivery Order (DO)" />
        <select id="delivery_head_id" name="delivery_head_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih Delivery Order" required>
            <option value="">- Pilih Delivery Orders -</option>
            @foreach ($deliveries as $delivery)
                <option value="{{ $delivery->id }}" @selected(old('delivery_head_id', $warehouseLoad->delivery_head_id ?? '') == $delivery->id)>
                    {{ $delivery->doc_no }}{{ $delivery->sales_order_doc_no ? ' | SO: '.$delivery->sales_order_doc_no : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="delivery_head_id" class="mt-2" />
    </div>

    <div>
        <x-label for="gudang_id" value="Gudang Asal" />
        <select id="gudang_id" name="gudang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">- Pilih Gudang Asal -</option>
            @foreach ($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected(old('gudang_id', $warehouseLoad->gudang_id ?? '') == $warehouse->id)>
                    {{ $warehouse->nama }}
                </option>
            @endforeach
        </select>
        <x-input-error for="gudang_id" class="mt-2" />
    </div>

    <div>
        <x-label for="mobil_id" value="Mobil (Opsional)" />
        <select id="mobil_id" name="mobil_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">- Pilih Mobil -</option>
            @foreach ($cars as $car)
                <option value="{{ $car->id }}" @selected(old('mobil_id', $warehouseLoad->mobil_id ?? '') == $car->id)>
                    {{ $car->plat_nomor }}{{ $car->nama ? ' - '.$car->nama : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="mobil_id" class="mt-2" />
    </div>

    @if ($deliveries->isEmpty())
        <div class="md:col-span-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-700">
            Data Delivery Order (DO) belum tersedia. Buat DO dari Sales Order terlebih dahulu sebelum membuat Load Barang Gudang.
        </div>
    @endif
</div>

<div class="mt-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Detail Barang Load</h2>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty DO</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Load</th>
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
                            <input type="number" data-field="qty_do" value="{{ number_format((float) $row['qty_do'], 2, '.', '') }}" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][qty]" data-field="qty" value="{{ number_format((float) $row['qty'], 2, '.', '') }}" min="0" step="0.01" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-sm text-gray-500">
                            Pilih Delivery Order untuk memunculkan detail barang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<template id="detail-row-template">
    <tr>
        <td class="px-3 py-2 align-top">
            <input type="hidden" data-field="barang_id" value="">
            <input type="text" data-field="barang_label" value="" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="qty_do" value="0.00" class="block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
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
            const deliverySelect = document.getElementById('delivery_head_id');
            const deliveries = @json($deliveriesPayload);
            const deliveryMap = new Map(deliveries.map((delivery) => [String(delivery.id), delivery]));

            if (!detailBody || !template || !deliverySelect) {
                return;
            }

            window.initTomSelectIn?.(document);

            let initialDeliveryId = deliverySelect.value || '';

            const clearRows = () => {
                detailBody.innerHTML = `
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-sm text-gray-500">
                            Pilih Delivery Order untuk memunculkan detail barang.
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

            const redrawRowsFromDelivery = (deliveryId, keepCurrentQty = false) => {
                const selected = deliveryMap.get(String(deliveryId || ''));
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
                    const qtyDoField = row.querySelector('[data-field="qty_do"]');
                    const qtyField = row.querySelector('[data-field="qty"]');

                    const barangId = String(detail.barang_id);
                    const qtyDo = Number(detail.qty_do || 0);
                    const qtyLoad = keepCurrentQty && currentQtyMap.has(barangId)
                        ? Number(currentQtyMap.get(barangId) || 0)
                        : qtyDo;

                    if (barangField) {
                        barangField.value = barangId;
                    }

                    if (labelField) {
                        labelField.value = detail.barang_label || `Barang ID ${barangId}`;
                    }

                    if (qtyDoField) {
                        qtyDoField.value = qtyDo.toFixed(2);
                    }

                    if (qtyField) {
                        qtyField.value = qtyLoad.toFixed(2);
                    }
                });

                reindexRows();
            };

            const hasQtyAdjustment = () => {
                return Array.from(detailBody.querySelectorAll('tr')).some((row) => {
                    const qtyField = row.querySelector('[data-field="qty"]');
                    const qtyDoField = row.querySelector('[data-field="qty_do"]');

                    if (!qtyField || !qtyDoField) {
                        return false;
                    }

                    return Number(qtyField.value || 0) !== Number(qtyDoField.value || 0);
                });
            };

            const askBeforeReplaceRows = async () => {
                if (!window.Swal || typeof window.Swal.fire !== 'function') {
                    return window.confirm('Detail barang akan menyesuaikan data DO yang dipilih. Lanjutkan?');
                }

                const result = await window.Swal.fire({
                    icon: 'question',
                    title: 'Muat Detail Dari DO?',
                    text: 'Perubahan qty load saat ini akan diganti dengan data barang dari DO yang dipilih.',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Muat',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#2563eb',
                });

                return Boolean(result.isConfirmed);
            };

            deliverySelect.addEventListener('change', async function () {
                const selectedDeliveryId = deliverySelect.value || '';

                if (!selectedDeliveryId) {
                    clearRows();
                    initialDeliveryId = selectedDeliveryId;
                    return;
                }

                if (selectedDeliveryId === initialDeliveryId) {
                    redrawRowsFromDelivery(selectedDeliveryId, true);
                    return;
                }

                if (hasQtyAdjustment()) {
                    const confirmed = await askBeforeReplaceRows();
                    if (!confirmed) {
                        if (deliverySelect.tomselect) {
                            deliverySelect.tomselect.setValue(initialDeliveryId, true);
                        } else {
                            deliverySelect.value = initialDeliveryId;
                        }
                        return;
                    }
                }

                redrawRowsFromDelivery(selectedDeliveryId, false);
                initialDeliveryId = selectedDeliveryId;
            });

            if (initialDeliveryId) {
                redrawRowsFromDelivery(initialDeliveryId, true);
            } else {
                clearRows();
            }
        });
    </script>
@endpush
