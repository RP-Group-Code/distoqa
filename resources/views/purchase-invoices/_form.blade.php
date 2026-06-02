@php
    $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($purchaseInvoice)
            ? $purchaseInvoice->details->map(fn ($detail) => [
                'barang_id' => $detail->barang_id,
                'hargabeli_id' => $detail->hargabeli_id,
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
            'hargabeli_id' => '',
            'qty' => 1,
            'unit_price' => 0,
            'dpp' => 0,
            'ppn' => 11,
            'disc' => 0,
            'total' => 0,
        ]];
    }
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-4">
    <div>
        <x-label for="doc_no" value="Doc No" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($purchaseInvoice->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="supplier_id" value="Supplier" />
        <select id="supplier_id" name="supplier_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih supplier" required>
            <option value="">Pilih supplier</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $purchaseInvoice->supplier_id ?? '') === (string) $supplier->id)>{{ $supplier->nama }}</option>
            @endforeach
        </select>
        <x-input-error for="supplier_id" class="mt-2" />
    </div>

    <div>
        <x-label for="purchase_order_head_id" value="Purchase Order" />
        <select id="purchase_order_head_id" name="purchase_order_head_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih purchase order">
            <option value="">Tanpa Purchase Order</option>
            @foreach ($purchaseOrders as $purchaseOrder)
                <option value="{{ $purchaseOrder->id }}" @selected((string) old('purchase_order_head_id', $purchaseInvoice->purchase_order_head_id ?? '') === (string) $purchaseOrder->id)>{{ $purchaseOrder->doc_no }} - {{ $purchaseOrder->status }}</option>
            @endforeach
        </select>
        <x-input-error for="purchase_order_head_id" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            @foreach ($statusOptions as $statusOption)
                <option value="{{ $statusOption }}" @selected(old('status', $purchaseInvoice->status ?? 'draft') === $statusOption)>{{ ucfirst($statusOption) }}</option>
            @endforeach
        </select>
        <x-input-error for="status" class="mt-2" />
    </div>
</div>

<div class="mt-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Detail Invoice</h2>
        <button type="button" id="add-row" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Tambah Baris</button>
    </div>

    @if ($errors->has('details') || $errors->has('details.*.barang_id') || $errors->has('details.*.hargabeli_id') || $errors->has('details.*.qty') || $errors->has('details.*.dpp') || $errors->has('details.*.ppn') || $errors->has('details.*.disc'))
        <div class="mb-3 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">
            Periksa kembali detail invoice. Harga beli harus sesuai dengan barang pada baris yang sama.
        </div>
    @endif

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Satuan</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Harga Beli</th>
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
                            <select name="details[{{ $index }}][hargabeli_id]" data-field="hargabeli_id" class="js-tom-select harga-select block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih harga beli">
                                <option value="">Pilih harga beli</option>
                                @foreach ($purchasePrices as $purchasePrice)
                                    <option value="{{ $purchasePrice->id }}" data-barang-id="{{ $purchasePrice->barang_id }}" data-nominal="{{ $purchasePrice->nominal }}" @selected((string) ($detail['hargabeli_id'] ?? '') === (string) $purchasePrice->id)>
                                        {{ $purchasePrice->kode_harga }} - {{ number_format((float) $purchasePrice->nominal, 2, ',', '.') }}{{ $purchasePrice->keterangan ? ' (' . $purchasePrice->keterangan . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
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
            <select data-field="hargabeli_id" class="js-tom-select harga-select block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih harga beli">
                <option value="">Pilih harga beli</option>
                @foreach ($purchasePrices as $purchasePrice)
                    <option value="{{ $purchasePrice->id }}" data-barang-id="{{ $purchasePrice->barang_id }}" data-nominal="{{ $purchasePrice->nominal }}">
                        {{ $purchasePrice->kode_harga }} - {{ number_format((float) $purchasePrice->nominal, 2, ',', '.') }}{{ $purchasePrice->keterangan ? ' (' . $purchasePrice->keterangan . ')' : '' }}
                    </option>
                @endforeach
            </select>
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

            if (!detailBody || !addRowButton || !template) {
                return;
            }

            window.initTomSelectIn?.(document);

            const formatNumber = (value) => new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(value);

            const reindexRows = () => {
                detailBody.querySelectorAll('tr').forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach((field) => {
                        field.name = `details[${index}][${field.dataset.field}]`;
                    });
                });
            };

            const filterHargaByBarang = (row) => {
                const barangId = row.querySelector('.barang-select')?.value || '';
                const hargaSelect = row.querySelector('.harga-select');

                if (!hargaSelect) {
                    return;
                }

                let firstMatchingValue = '';
                let selectedStillValid = false;

                Array.from(hargaSelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const belongsToBarang = String(option.dataset.barangId || '') === String(barangId);
                    option.hidden = barangId ? !belongsToBarang : false;

                    if (belongsToBarang && !firstMatchingValue) {
                        firstMatchingValue = option.value;
                    }

                    if (belongsToBarang && option.selected) {
                        selectedStillValid = true;
                    }
                });

                if (barangId && !selectedStillValid) {
                    hargaSelect.value = firstMatchingValue;
                }
            };

            const syncUnitPriceFromHarga = (row) => {
                const hargaSelect = row.querySelector('.harga-select');
                const unitInput = row.querySelector('.unit-price-input');
                const barangSelect = row.querySelector('.barang-select');

                if (!hargaSelect || !unitInput || !barangSelect) {
                    return;
                }

                const selectedOption = hargaSelect.options[hargaSelect.selectedIndex];
                const nominal = Number(selectedOption?.dataset.nominal || 0);
                const barangIdFromHarga = selectedOption?.dataset.barangId || '';

                if (barangIdFromHarga && !barangSelect.value) {
                    barangSelect.value = barangIdFromHarga;
                }

                unitInput.value = nominal.toFixed(2);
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

            const initializeRow = (row) => {
                filterHargaByBarang(row);
                syncUnitPriceFromHarga(row);
                calculateRow(row);
            };

            const addRow = () => {
                const fragment = template.content.cloneNode(true);
                detailBody.appendChild(fragment);
                const row = detailBody.lastElementChild;
                reindexRows();
                window.initTomSelectIn?.(row);
                initializeRow(row);
            };

            const isDesktopInputMode = () => window.matchMedia('(min-width: 1024px)').matches;

            const getKeyboardFields = (row) => {
                return Array.from(row.querySelectorAll('.barang-select, .harga-select, .qty-input, .ppn-input, .disc-input'))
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
                    filterHargaByBarang(row);
                    syncUnitPriceFromHarga(row);
                    calculateRow(row);
                }

                if (event.target.classList.contains('harga-select')) {
                    const selectedOption = event.target.options[event.target.selectedIndex];
                    const barangIdFromHarga = selectedOption?.dataset.barangId || '';
                    const barangSelect = row.querySelector('.barang-select');

                    if (barangSelect && barangIdFromHarga) {
                        barangSelect.value = barangIdFromHarga;
                    }

                    filterHargaByBarang(row);
                    syncUnitPriceFromHarga(row);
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

            detailBody.querySelectorAll('tr').forEach((row) => initializeRow(row));
            reindexRows();
        });
    </script>
@endpush
