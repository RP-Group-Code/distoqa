@php
    $paymentStatusOptions = ['draft','unpaid', 'partial_paid', 'paid', 'overdue', 'cancelled', 'post'];

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($salesInvoice)
            ? $salesInvoice->details->map(fn ($detail) => [
                'barang_id' => $detail->barang_id,
                'qty' => $detail->qty,
                'unit_price' => (float) $detail->qty > 0 ? round(((float) $detail->dpp / (float) $detail->qty), 2) : 0,
                'dpp' => $detail->dpp,
                'ppn' => $detail->ppn,
                'disc' => $detail->disc,
                'total' => $detail->total,
            ])->toArray()
            : [];
    }

    if (empty($detailRows)) {
        $detailRows = [[
            'barang_id' => '',
            'qty' => 1,
            'unit_price' => 0,
            'dpp' => 0,
            'ppn' => 11,
            'disc' => 0,
            'total' => 0,
        ]];
    }

    $warehouseLoadsPayload = $warehouseLoads
        ->map(function ($warehouseLoad) {
            return [
                'id' => $warehouseLoad->id,
                'doc_no' => $warehouseLoad->doc_no,
                'delivery_doc_no' => $warehouseLoad->delivery?->doc_no,
                'sales_order_doc_no' => $warehouseLoad->delivery?->salesOrder?->doc_no,
                'customer_id' => $warehouseLoad->delivery?->salesOrder?->customer_id,
                'status' => $warehouseLoad->status,
                'details' => $warehouseLoad->details
                    ->map(function ($detail) {
                        $itemName = $detail->item?->nama ?? ('Barang ID ' . $detail->barang_id);
                        $itemSku = $detail->item?->sku;

                        return [
                            'barang_id' => (int) $detail->barang_id,
                            'barang_label' => $itemName . ($itemSku ? ' (' . $itemSku . ')' : ''),
                            'qty' => (float) $detail->qty,
                        ];
                    })
                    ->values()
                    ->all(),
            ];
        })
        ->values()
        ->all();
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-4">
    <div>
        <x-label for="doc_no" value="Doc No" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($salesInvoice->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="customer_id" value="Customer" />
        <select id="customer_id" name="customer_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih customer" required>
            <option value="">Pilih customer</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" data-group-customer-id="{{ $customer->group_customer_id }}" data-group-customer-code="{{ $customer->groupCustomer?->kode }}" data-group-customer-name="{{ $customer->groupCustomer?->nama }}" @selected((string) old('customer_id', $salesInvoice->customer_id ?? '') === (string) $customer->id)>{{ $customer->nama }}</option>
            @endforeach
        </select>
        <x-input-error for="customer_id" class="mt-2" />
    </div>

    <div>
        <x-label for="load_barang_head_id" value="Load Gudang" />
        <select id="load_barang_head_id" name="load_barang_head_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih load gudang" required>
            <option value="">Pilih Load Gudang</option>
            @foreach ($warehouseLoads as $warehouseLoad)
                <option value="{{ $warehouseLoad->id }}" @selected((string) old('load_barang_head_id', $salesInvoice->load_barang_head_id ?? '') === (string) $warehouseLoad->id)>
                    {{ $warehouseLoad->doc_no }}{{ $warehouseLoad->delivery?->doc_no ? ' | DO: '.$warehouseLoad->delivery->doc_no : '' }}{{ $warehouseLoad->delivery?->salesOrder?->doc_no ? ' | SO: '.$warehouseLoad->delivery->salesOrder->doc_no : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="load_barang_head_id" class="mt-2" />
    </div>

    <div>
        <x-label for="payment_status" value="Payment Status" />
        @if (isset($salesInvoice))
            <select id="payment_status" name="payment_status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($paymentStatusOptions as $paymentStatusOption)
                    <option value="{{ $paymentStatusOption }}" @selected(old('payment_status', $salesInvoice->payment_status ?? 'draft') === $paymentStatusOption)>{{ ucfirst(str_replace('_', ' ', $paymentStatusOption)) }}</option>
                @endforeach
            </select>
        @else
            <input type="hidden" name="payment_status" value="draft">
            <select id="payment_status" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 text-gray-500 shadow-sm" disabled>
                <option value="draft" selected>Draft</option>
            </select>
        @endif
        <x-input-error for="payment_status" class="mt-2" />
    </div>
</div>

@if ($warehouseLoads->isEmpty())
    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-700">
        Data Load Gudang berstatus LOADED belum tersedia. Selesaikan Load Gudang terlebih dahulu sebelum membuat Sales Invoice.
    </div>
@endif

<div class="mt-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Detail Barang</h2>
        <button type="button" id="add-row" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Tambah Baris</button>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Satuan</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">DPP</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">PPN (%)</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Disc (%)</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody id="detail-body" class="divide-y divide-gray-100 bg-white">
                @foreach ($detailRows as $index => $detail)
                    <tr>
                        <td class="px-3 py-2 align-top">
                            <select name="details[{{ $index }}][barang_id]" data-field="barang_id" class="js-tom-select barang-select block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih barang" required>
                                <option value="">Pilih barang</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}" @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)>{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" data-field="unit_price" value="{{ $detail['unit_price'] ?? 0 }}" min="0" step="0.01" class="unit-price-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][qty]" data-field="qty" value="{{ $detail['qty'] ?? '' }}" min="0.01" step="0.01" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][dpp]" data-field="dpp" value="{{ $detail['dpp'] ?? 0 }}" min="0" step="0.01" class="dpp-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly required>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][ppn]" data-field="ppn" value="{{ $detail['ppn'] ?? 11 }}" min="0" step="0.01" class="ppn-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][disc]" data-field="disc" value="{{ $detail['disc'] ?? 0 }}" min="0" max="100" step="0.01" class="disc-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="text" value="{{ number_format((float) ($detail['total'] ?? 0), 2, ',', '.') }}" class="total-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <button type="button" class="remove-row rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<template id="detail-row-template">
    <tr>
        <td class="px-3 py-2 align-top">
            <select data-field="barang_id" class="js-tom-select barang-select block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih barang" required>
                <option value="">Pilih barang</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}">{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
                @endforeach
            </select>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="unit_price" min="0" step="0.01" value="0" class="unit-price-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="qty" min="0.01" step="0.01" value="1" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="dpp" min="0" step="0.01" value="0" class="dpp-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly required>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="ppn" min="0" step="0.01" value="11" class="ppn-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="disc" min="0" max="100" step="0.01" value="0" class="disc-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </td>
        <td class="px-3 py-2 align-top">
            <input type="text" value="0,00" class="total-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <button type="button" class="remove-row rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button>
        </td>
    </tr>
</template>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const detailBody = document.getElementById('detail-body');
            const addRowButton = document.getElementById('add-row');
            const template = document.getElementById('detail-row-template');
            const customerSelect = document.getElementById('customer_id');
            const warehouseLoadSelect = document.getElementById('load_barang_head_id');
            const salesPrices = @json($salesPrices);
            const warehouseLoadMap = new Map(@json($warehouseLoadsPayload).map((warehouseLoad) => [String(warehouseLoad.id), warehouseLoad]));

            if (!detailBody || !addRowButton || !template || !customerSelect) {
                return;
            }

            window.initTomSelectIn?.(document);

            const today = (() => {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');

                return `${year}-${month}-${day}`;
            })();

            const formatNumber = (value) => new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value);

            const getSelectedGroupCustomer = () => {
                const option = customerSelect.options[customerSelect.selectedIndex];
                return {
                    id: option?.dataset.groupCustomerId || null,
                    code: option?.dataset.groupCustomerCode || '',
                    name: option?.dataset.groupCustomerName || ''
                };
            };

            const isActivePrice = (price) => {
                if (price.berlaku_mulai && price.berlaku_mulai > today) {
                    return false;
                }

                if (price.berlaku_sampai && price.berlaku_sampai < today) {
                    return false;
                }

                return true;
            };

            const sortByLatest = (a, b) => {
                const aStart = a.berlaku_mulai || '0000-00-00';
                const bStart = b.berlaku_mulai || '0000-00-00';

                if (aStart !== bStart) {
                    return bStart.localeCompare(aStart);
                }

                return Number(b.id || 0) - Number(a.id || 0);
            };

            const pickPriceRecord = (barangId, groupCustomerId) => {
                if (!barangId || !groupCustomerId) {
                    return null;
                }

                const candidates = salesPrices
                    .filter((price) =>
                        String(price.barang_id) === String(barangId) &&
                        String(price.gorup_customer_id ?? '') === String(groupCustomerId)
                    );

                if (!candidates.length) {
                    return null;
                }

                const activeCandidates = candidates.filter((price) => isActivePrice(price));
                const selectedPool = activeCandidates.length ? activeCandidates : candidates;
                const selected = [...selectedPool].sort(sortByLatest)[0];
                return selected || null;
            };

            const reindexRows = () => {
                detailBody.querySelectorAll('tr').forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach((field) => {
                        field.name = `details[${index}][${field.dataset.field}]`;
                    });
                });
            };

            const refreshItemLabels = (row) => {
                const groupCustomerId = getSelectedGroupCustomer().id;
                row.querySelectorAll('.barang-select option').forEach((option) => {
                    if (!option.value) {
                        option.textContent = 'Pilih barang';
                        return;
                    }

                    const baseLabel = option.dataset.baseLabel || option.textContent;
                    const priceRecord = pickPriceRecord(option.value, groupCustomerId);
                    option.textContent = `${baseLabel} | ${priceRecord ? formatNumber(Number(priceRecord.harga || 0)) : '-'}`;
                });
            };

            const syncRowPrice = (row) => {
                const barangId = row.querySelector('.barang-select')?.value;
                const groupCustomerId = getSelectedGroupCustomer().id;
                const priceRecord = pickPriceRecord(barangId, groupCustomerId);
                const unitInput = row.querySelector('.unit-price-input');

                if (unitInput) {
                    unitInput.value = Number(priceRecord?.harga || 0).toFixed(2);
                }

                return priceRecord;
            };

            const calculateRow = (row) => {
                const qty = parseFloat(row.querySelector('.qty-input')?.value || '0');
                const unitPrice = parseFloat(row.querySelector('.unit-price-input')?.value || '0');
                const ppn = parseFloat(row.querySelector('.ppn-input')?.value || '0');
                const disc = parseFloat(row.querySelector('.disc-input')?.value || '0');
                const dpp = qty * unitPrice;
                const dppAfterDisc = Math.max(0, dpp - (dpp * disc / 100));
                const total = dppAfterDisc + (dppAfterDisc * ppn / 100);

                const dppInput = row.querySelector('.dpp-input');
                const totalField = row.querySelector('.total-display');

                if (dppInput) {
                    dppInput.value = dpp.toFixed(2);
                }

                if (totalField) {
                    totalField.value = formatNumber(total);
                }
            };

            const getMissingPriceMessage = (groupLabel, itemLabel) => {
                return `Nominal harga tidak tersedia pada Group Customer ${groupLabel} untuk barang ${itemLabel}.`;
            };

            const showMissingPriceAlert = (groupLabel, itemLabels) => {
                if (!itemLabels.length) {
                    return;
                }

                const listItems = itemLabels
                    .map((item) => `<li style="text-align:left;">${item}</li>`)
                    .join('');

                if (window.Swal && typeof window.Swal.fire === 'function') {
                    window.Swal.fire({
                        icon: 'warning',
                        title: `Harga Group ${groupLabel} Belum Tersedia`,
                        html: `<p style="margin-bottom:8px;">Harga jual untuk barang berikut belum terdaftar:</p><ul style="margin:0;padding-left:18px;">${listItems}</ul>`,
                        confirmButtonText: 'Mengerti',
                        confirmButtonColor: '#4f46e5'
                    });
                    return;
                }

                const message = itemLabels
                    .map((itemLabel) => getMissingPriceMessage(groupLabel, itemLabel))
                    .join('\n');
                window.alert(message);
            };

            const applyCustomerPricingToAllRows = (showAlert = false) => {
                const missingItems = [];
                const selectedGroup = getSelectedGroupCustomer();
                const groupLabel = selectedGroup.code || selectedGroup.name || '(Tanpa Group)';

                detailBody.querySelectorAll('tr').forEach((row) => {
                    refreshItemLabels(row);
                    const priceRecord = syncRowPrice(row);
                    calculateRow(row);

                    const barangSelect = row.querySelector('.barang-select');
                    const selectedOption = barangSelect?.options[barangSelect.selectedIndex];
                    const baseLabel = selectedOption?.dataset.baseLabel || '';

                    if (showAlert && barangSelect?.value && !priceRecord) {
                        missingItems.push(baseLabel || `Barang ID ${barangSelect.value}`);
                    }
                });

                if (showAlert && missingItems.length > 0) {
                    const uniqueItems = [...new Set(missingItems)];
                    showMissingPriceAlert(groupLabel, uniqueItems);
                }
            };

            const addRow = () => {
                const fragment = template.content.cloneNode(true);
                detailBody.appendChild(fragment);
                const row = detailBody.lastElementChild;
                reindexRows();
                window.initTomSelectIn?.(row);
                refreshItemLabels(row);
                syncRowPrice(row);
                calculateRow(row);
            };

            const clearRows = () => {
                detailBody.innerHTML = '';
                addRow();
            };

            const populateRowsFromWarehouseLoad = (warehouseLoadId) => {
                const selected = warehouseLoadMap.get(String(warehouseLoadId || ''));
                const details = Array.isArray(selected?.details) ? selected.details : [];

                if (selected?.customer_id) {
                    if (customerSelect.tomselect) {
                        customerSelect.tomselect.setValue(String(selected.customer_id), true);
                    } else {
                        customerSelect.value = String(selected.customer_id);
                    }
                }

                if (!details.length) {
                    clearRows();
                    return;
                }

                detailBody.innerHTML = '';

                details.forEach((detail) => {
                    const fragment = template.content.cloneNode(true);
                    detailBody.appendChild(fragment);
                    const row = detailBody.lastElementChild;
                    reindexRows();
                    window.initTomSelectIn?.(row);

                    const barangSelect = row.querySelector('.barang-select');
                    const qtyInput = row.querySelector('.qty-input');

                    if (barangSelect) {
                        if (barangSelect.tomselect) {
                            barangSelect.tomselect.setValue(String(detail.barang_id), true);
                        } else {
                            barangSelect.value = String(detail.barang_id);
                        }
                    }

                    if (qtyInput) {
                        qtyInput.value = Number(detail.qty || 0).toFixed(2);
                    }

                    refreshItemLabels(row);
                    syncRowPrice(row);
                    calculateRow(row);
                });

                reindexRows();
            };

            const isDesktopInputMode = () => window.matchMedia('(min-width: 1024px)').matches;

            const getKeyboardFields = (row) => {
                return Array.from(row.querySelectorAll('.barang-select, .qty-input, .ppn-input, .disc-input'))
                    .filter((field) => !field.disabled && !field.hidden);
            };

            const focusField = (field) => {
                if (!field) {
                    return;
                }

                if (field.tomselect && typeof field.tomselect.focus === 'function') {
                    field.tomselect.focus();
                    return;
                }

                field.focus();

                if (field.tagName === 'INPUT') {
                    field.select();
                }
            };

            const resolveKeyboardField = (target, row) => {
                if (!(target instanceof HTMLElement)) {
                    return target;
                }

                const wrapper = target.closest('.ts-wrapper');
                if (!wrapper) {
                    return target;
                }

                const linkedSelect = wrapper.previousElementSibling;
                if (linkedSelect instanceof HTMLSelectElement && row.contains(linkedSelect)) {
                    return linkedSelect;
                }

                return target;
            };

            addRowButton.addEventListener('click', addRow);
            customerSelect.addEventListener('change', () => applyCustomerPricingToAllRows(true));
            warehouseLoadSelect?.addEventListener('change', () => {
                populateRowsFromWarehouseLoad(warehouseLoadSelect.value || '');
            });

            detailBody.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-row');
                if (!button) return;
                if (detailBody.querySelectorAll('tr').length <= 1) return;
                button.closest('tr')?.remove();
                reindexRows();
            });

            detailBody.addEventListener('change', function (event) {
                const row = event.target.closest('tr');
                if (!row) return;

                if (event.target.classList.contains('barang-select')) {
                    const priceRecord = syncRowPrice(row);
                    calculateRow(row);

                    if (!priceRecord && event.target.value) {
                        const group = getSelectedGroupCustomer();
                        const groupLabel = group.code || group.name || '(Tanpa Group)';
                        const selectedOption = event.target.options[event.target.selectedIndex];
                        const itemLabel = selectedOption?.dataset.baseLabel || `Barang ID ${event.target.value}`;
                        showMissingPriceAlert(groupLabel, [itemLabel]);
                    }
                }
            });

            detailBody.addEventListener('input', function (event) {
                const row = event.target.closest('tr');
                if (!row) return;

                if (event.target.classList.contains('qty-input') || event.target.classList.contains('ppn-input') || event.target.classList.contains('disc-input')) {
                    calculateRow(row);
                }
            });

            detailBody.addEventListener('keydown', function (event) {
                if (!isDesktopInputMode()) return;
                if (event.key !== 'Enter' && event.key !== 'Tab') return;
                if (event.key === 'Tab' && event.shiftKey) return;

                const rawRow = event.target.closest('tr');
                if (!rawRow) return;

                const field = resolveKeyboardField(event.target, rawRow);
                const row = field.closest('tr');
                if (!row) return;

                const keyboardFields = getKeyboardFields(row);
                const currentIndex = keyboardFields.indexOf(field);
                if (currentIndex < 0) return;

                event.preventDefault();

                const nextFieldInRow = keyboardFields[currentIndex + 1];
                if (nextFieldInRow) {
                    focusField(nextFieldInRow);
                    return;
                }

                if (row === detailBody.lastElementChild) {
                    addRow();
                }

                const nextRow = row.nextElementSibling || detailBody.lastElementChild;
                const firstFieldNextRow = getKeyboardFields(nextRow)[0];
                focusField(firstFieldNextRow);
            });

            applyCustomerPricingToAllRows();
            reindexRows();
        });
    </script>
@endpush
