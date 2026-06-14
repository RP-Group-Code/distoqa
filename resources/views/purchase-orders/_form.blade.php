@php
    $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];
    $selectedSupplierId = (string) old('supplier_id', $purchaseOrder->supplier_id ?? '');
    $itemsPayload = $items->map(fn ($item) => [
        'id' => (string) $item->id,
        'supplier_id' => (string) ($item->supplier_id ?? ''),
        'label' => $item->nama.($item->sku ? ' ('.$item->sku.')' : ''),
    ]);

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($purchaseOrder)
            ? $purchaseOrder->details->map(fn ($detail) => [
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
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <div>
        <x-label for="doc_no" value="Doc No" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($purchaseOrder->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="supplier_id" value="Supplier" />
        <select id="supplier_id" name="supplier_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih supplier" required>
            <option value="">Pilih supplier</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $purchaseOrder->supplier_id ?? '') === (string) $supplier->id)>{{ $supplier->nama }}</option>
            @endforeach
        </select>
        <x-input-error for="supplier_id" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        @if (isset($purchaseOrder))
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($statusOptions as $statusOption)
                    <option value="{{ $statusOption }}" @selected(old('status', $purchaseOrder->status ?? 'draft') === $statusOption)>{{ ucfirst($statusOption) }}</option>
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
                                    <option value="{{ $item->id }}" data-supplier-id="{{ $item->supplier_id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}" @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)>{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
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
                    <option value="{{ $item->id }}" data-supplier-id="{{ $item->supplier_id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}">{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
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
            const purchasePrices = @json($purchasePrices);
            const supplierSelect = document.getElementById('supplier_id');
            const items = @json($itemsPayload);

            if (!detailBody || !addRowButton || !template || !supplierSelect) {
                return;
            }

            window.initTomSelectIn?.(document);

            const formatNumber = (value) => new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value);

            const pickUnitPrice = (barangId) => {
                if (!barangId) {
                    return 0;
                }

                const selected = purchasePrices.find((price) => String(price.barang_id) === String(barangId));
                return Number(selected?.nominal || 0);
            };

            const reindexRows = () => {
                detailBody.querySelectorAll('tr').forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach((field) => {
                        field.name = `details[${index}][${field.dataset.field}]`;
                    });
                });
            };

            const syncItemOptionsBySupplier = (row) => {
                const currentSupplierId = String(supplierSelect.value || '');
                const itemSelect = row.querySelector('.barang-select');

                if (!itemSelect) {
                    return;
                }

                const currentValue = String(itemSelect.value || '');
                const availableItems = currentSupplierId === ''
                    ? []
                    : items.filter((item) => item.supplier_id === currentSupplierId);
                const selectedStillValid = availableItems.some((item) => item.id === currentValue);

                if (itemSelect.tomselect) {
                    itemSelect.tomselect.destroy();
                    delete itemSelect.tomselect;
                }

                itemSelect.innerHTML = '';

                const placeholderOption = new Option(
                    currentSupplierId === '' ? 'Pilih supplier terlebih dahulu' : 'Pilih barang',
                    ''
                );
                itemSelect.add(placeholderOption);

                availableItems.forEach((item) => {
                    itemSelect.add(new Option(item.label, item.id));
                });

                if (selectedStillValid) {
                    itemSelect.value = currentValue;
                }

                itemSelect.dataset.tomReady = '0';
                itemSelect.disabled = currentSupplierId === '';
                window.initTomSelectIn?.(row);
            };

            const refreshItemLabels = (row) => {
                row.querySelectorAll('.barang-select option').forEach((option) => {
                    if (!option.value) {
                        option.textContent = 'Pilih barang';
                        return;
                    }

                    const baseLabel = option.dataset.baseLabel || option.textContent;
                    const price = pickUnitPrice(option.value);
                    option.textContent = `${baseLabel} | ${formatNumber(price)}`;
                });
            };

            const syncRowPrice = (row) => {
                const barangId = row.querySelector('.barang-select')?.value;
                const unitPrice = pickUnitPrice(barangId);
                const unitInput = row.querySelector('.unit-price-input');

                if (unitInput) {
                    unitInput.value = unitPrice.toFixed(2);
                }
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

            const applyPricingToAllRows = () => {
                detailBody.querySelectorAll('tr').forEach((row) => {
                    syncItemOptionsBySupplier(row);
                    refreshItemLabels(row);
                    syncRowPrice(row);
                    calculateRow(row);
                });
            };

            const addRow = () => {
                const fragment = template.content.cloneNode(true);
                detailBody.appendChild(fragment);
                const row = detailBody.lastElementChild;
                reindexRows();
                window.initTomSelectIn?.(row);
                syncItemOptionsBySupplier(row);
                refreshItemLabels(row);
                syncRowPrice(row);
                calculateRow(row);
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
            supplierSelect.addEventListener('change', applyPricingToAllRows);
            if (!supplierSelect.value && '{{ $selectedSupplierId }}') {
                supplierSelect.value = '{{ $selectedSupplierId }}';
            }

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
                    syncRowPrice(row);
                    calculateRow(row);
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

            applyPricingToAllRows();
            reindexRows();
        });
    </script>
@endpush
