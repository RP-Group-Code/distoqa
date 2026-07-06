@php
    $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];
    $itemMap = $items->keyBy('id');

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($salesOrder)
            ? $salesOrder->details->map(function ($detail) use ($itemMap, $itemQtyBreakdowns) {
                $breakdown = $itemQtyBreakdowns[$detail->barang_id] ?? [
                    'qty_level1' => 0,
                    'qty_level2' => 0,
                    'qty_level3' => 0,
                    'qty_level4' => 0,
                ];

                return [
                    'barang_id' => $detail->barang_id,
                    'qty' => $detail->qty,
                    'qty_level1' => $breakdown['qty_level1'] ?? 0,
                    'qty_level2' => $breakdown['qty_level2'] ?? 0,
                    'qty_level3' => $breakdown['qty_level3'] ?? 0,
                    'qty_level4' => $breakdown['qty_level4'] ?? 0,
                    'unit_price' => (float) $detail->qty > 0 ? round(((float) $detail->dpp / (float) $detail->qty), 2) : 0,
                    'dpp' => $detail->dpp,
                    'ppn' => $detail->ppn,
                    'disc' => $detail->disc,
                    'total' => $detail->total,
                ];
            })->toArray()
            : [];
    }

    if (empty($detailRows)) {
        $detailRows = [[
            'barang_id' => '',
            'qty' => 1,
            'qty_level1' => 0,
            'qty_level2' => 0,
            'qty_level3' => 0,
            'qty_level4' => 1,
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
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($salesOrder->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="customer_id" value="Customer" />
        <select id="customer_id" name="customer_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih customer" required>
            <option value="">Pilih customer</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" data-group-customer-id="{{ $customer->group_customer_id }}" data-group-customer-code="{{ $customer->groupCustomer?->kode }}" data-group-customer-name="{{ $customer->groupCustomer?->nama }}" @selected((string) old('customer_id', $salesOrder->customer_id ?? '') === (string) $customer->id)>{{ $customer->nama }}</option>
            @endforeach
        </select>
        <x-input-error for="customer_id" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        @if (isset($salesOrder))
            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                @foreach ($statusOptions as $statusOption)
                    <option value="{{ $statusOption }}" @selected(old('status', $salesOrder->status ?? 'draft') === $statusOption)>{{ ucfirst(str_replace('_', ' ', $statusOption)) }}</option>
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

<div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="salesman_id" value="Salesman" />
        <select id="salesman_id" name="salesman_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih salesman">
            <option value="">Pilih salesman</option>
            @foreach ($salesmen as $salesman)
                <option value="{{ $salesman->id }}" @selected((string) old('salesman_id', $salesOrder->salesman_id ?? '') === (string) $salesman->id)>{{ $salesman->nama }} {{ $salesman->kode ? '(' . $salesman->kode . ')' : '' }}</option>
            @endforeach
        </select>
        <x-input-error for="salesman_id" class="mt-2" />
    </div>

    <div>
        <x-label for="cabang_id" value="Cabang" />
        <select id="cabang_id" name="cabang_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih cabang">
            <option value="">Pilih cabang</option>
            @foreach ($cabangs as $cabang)
                <option value="{{ $cabang->id }}" @selected((string) old('cabang_id', $salesOrder->cabang_id ?? '') === (string) $cabang->id)>{{ $cabang->nama }} {{ $cabang->kode ? '(' . $cabang->kode . ')' : '' }}</option>
            @endforeach
        </select>
        <x-input-error for="cabang_id" class="mt-2" />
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
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 1</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 2</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 3</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 4</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Dasar</th>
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
                                    <option
                                        value="{{ $item->id }}"
                                        data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}"
                                        data-stock-label="{{ $itemStockLabels[$item->id] ?? 'Stok Kosong' }}"
                                        data-unit1-code="{{ $item->satuan1?->kode }}"
                                        data-unit1-name="{{ $item->satuan1?->nama }}"
                                        data-unit2-code="{{ $item->satuanDua?->kode }}"
                                        data-unit2-name="{{ $item->satuanDua?->nama }}"
                                        data-unit3-code="{{ $item->satuanTiga?->kode }}"
                                        data-unit3-name="{{ $item->satuanTiga?->nama }}"
                                        data-unit4-code="{{ $item->satuanEmpat?->kode }}"
                                        data-unit4-name="{{ $item->satuanEmpat?->nama }}"
                                        data-isi1="{{ $item->isi1 }}"
                                        data-isi2="{{ $item->isi2 }}"
                                        data-isi3="{{ $item->isi3 }}"
                                        data-isi4="{{ $item->isi4 }}"
                                        data-stock1="{{ $itemAvailableStocks[$item->id]['qty_level1'] ?? 0 }}"
                                        data-stock2="{{ $itemAvailableStocks[$item->id]['qty_level2'] ?? 0 }}"
                                        data-stock3="{{ $itemAvailableStocks[$item->id]['qty_level3'] ?? 0 }}"
                                        data-stock4="{{ $itemAvailableStocks[$item->id]['qty_level4'] ?? 0 }}"
                                        @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)
                                    >{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <div class="mt-1 text-[12px] font-medium text-gray-500 stock-info-label"></div>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="number" data-field="unit_price" value="{{ $detail['unit_price'] ?? 0 }}" min="0" step="0.01" class="unit-price-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="1">Isi 1</label>
                            <input type="number" name="details[{{ $index }}][qty_level1]" data-field="qty_level1" value="{{ $detail['qty_level1'] ?? 0 }}" min="0" step="0.01" class="qty-level-input qty-level-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="1">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="2">Isi 2</label>
                            <input type="number" name="details[{{ $index }}][qty_level2]" data-field="qty_level2" value="{{ $detail['qty_level2'] ?? 0 }}" min="0" step="0.01" class="qty-level-input qty-level-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="2">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="3">Isi 3</label>
                            <input type="number" name="details[{{ $index }}][qty_level3]" data-field="qty_level3" value="{{ $detail['qty_level3'] ?? 0 }}" min="0" step="0.01" class="qty-level-input qty-level-3 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="3">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="4">Isi 4</label>
                            <input type="number" name="details[{{ $index }}][qty_level4]" data-field="qty_level4" value="{{ $detail['qty_level4'] ?? 0 }}" min="0" step="0.01" class="qty-level-input qty-level-4 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="4">
                        </td>
                        <td class="px-3 py-2 align-top">
                            <input type="hidden" name="details[{{ $index }}][qty]" data-field="qty" value="{{ $detail['qty'] ?? 0 }}" class="qty-input">
                            <input type="number" value="{{ $detail['qty'] ?? 0 }}" min="0" step="0.01" class="qty-base-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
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
                    <option
                        value="{{ $item->id }}"
                        data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}"
                        data-unit1-code="{{ $item->satuan1?->kode }}"
                        data-unit1-name="{{ $item->satuan1?->nama }}"
                        data-unit2-code="{{ $item->satuanDua?->kode }}"
                        data-unit2-name="{{ $item->satuanDua?->nama }}"
                        data-unit3-code="{{ $item->satuanTiga?->kode }}"
                        data-unit3-name="{{ $item->satuanTiga?->nama }}"
                        data-unit4-code="{{ $item->satuanEmpat?->kode }}"
                        data-unit4-name="{{ $item->satuanEmpat?->nama }}"
                        data-isi1="{{ $item->isi1 }}"
                        data-isi2="{{ $item->isi2 }}"
                        data-isi3="{{ $item->isi3 }}"
                        data-isi4="{{ $item->isi4 }}"
                        data-stock-label="{{ $itemStockLabels[$item->id] ?? 'Stok Kosong' }}"
                        data-stock1="{{ $itemAvailableStocks[$item->id]['qty_level1'] ?? 0 }}"
                        data-stock2="{{ $itemAvailableStocks[$item->id]['qty_level2'] ?? 0 }}"
                        data-stock3="{{ $itemAvailableStocks[$item->id]['qty_level3'] ?? 0 }}"
                        data-stock4="{{ $itemAvailableStocks[$item->id]['qty_level4'] ?? 0 }}"
                    >{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>
                @endforeach
            </select>
            <div class="mt-1 text-[12px] font-medium text-gray-500 stock-info-label"></div>
        </td>
        <td class="px-3 py-2 align-top">
            <input type="number" data-field="unit_price" min="0" step="0.01" value="0" class="unit-price-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="1">Isi 1</label>
            <input type="number" data-field="qty_level1" min="0" step="0.01" value="0" class="qty-level-input qty-level-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="1">
        </td>
        <td class="px-3 py-2 align-top">
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="2">Isi 2</label>
            <input type="number" data-field="qty_level2" min="0" step="0.01" value="0" class="qty-level-input qty-level-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="2">
        </td>
        <td class="px-3 py-2 align-top">
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="3">Isi 3</label>
            <input type="number" data-field="qty_level3" min="0" step="0.01" value="0" class="qty-level-input qty-level-3 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="3">
        </td>
        <td class="px-3 py-2 align-top">
            <label class="mb-1 block text-[11px] font-medium uppercase tracking-wide text-gray-500 qty-level-label" data-level-label="4">Isi 4</label>
            <input type="number" data-field="qty_level4" min="0" step="0.01" value="1" class="qty-level-input qty-level-4 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="4">
        </td>
        <td class="px-3 py-2 align-top">
            <input type="hidden" data-field="qty" value="1" class="qty-input">
            <input type="number" value="1" min="0" step="0.01" class="qty-base-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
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
            const salesPrices = @json($salesPrices);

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

            const normalizeNumber = (value) => {
                const number = parseFloat(value || '0');
                return Number.isFinite(number) ? number : 0;
            };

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
                const barangSelect = row.querySelector('.barang-select');
                const selectedOption = barangSelect?.options[barangSelect.selectedIndex];
                const stockLabelDiv = row.querySelector('.stock-info-label');

                row.querySelectorAll('.barang-select option').forEach((option) => {
                    if (!option.value) {
                        option.textContent = 'Pilih barang';
                        return;
                    }

                    const baseLabel = option.dataset.baseLabel || option.textContent;
                    const priceRecord = pickPriceRecord(option.value, groupCustomerId);
                    option.textContent = `${baseLabel} | ${priceRecord ? formatNumber(Number(priceRecord.harga || 0)) : '-'}`;
                });
                
                if (stockLabelDiv) {
                    if (selectedOption && selectedOption.value) {
                        stockLabelDiv.textContent = 'TERSEDIA : ' + (selectedOption.dataset.stockLabel || '-');
                    } else {
                        stockLabelDiv.textContent = '';
                    }
                }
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

            const getSelectedItemOption = (row) => {
                const barangSelect = row.querySelector('.barang-select');
                if (!barangSelect) {
                    return null;
                }

                return barangSelect.options[barangSelect.selectedIndex] || null;
            };

            const getItemLevels = (row) => {
                const option = getSelectedItemOption(row);

                return [1, 2, 3, 4].map((level) => ({
                    level,
                    code: option?.dataset[`unit${level}Code`] || '',
                    name: option?.dataset[`unit${level}Name`] || '',
                    factor: normalizeNumber(option?.dataset[`isi${level}`] || 0),
                    stock: option?.dataset[`stock${level}`] ?? '',
                    input: row.querySelector(`.qty-level-${level}`),
                    label: row.querySelector(`.qty-level-label[data-level-label="${level}"]`)
                }));
            };

            const refreshQtyLevelFields = (row) => {
                getItemLevels(row).forEach((levelData) => {
                    if (levelData.label) {
                        let text = levelData.code || `Isi ${levelData.level}`;
                        if (levelData.factor > 0 && levelData.stock !== '') {
                            text += ` (${levelData.stock})`;
                        }
                        levelData.label.textContent = text;
                    }

                    if (!levelData.input) {
                        return;
                    }

                    const enabled = levelData.factor > 0;
                    levelData.input.disabled = !enabled;
                    levelData.input.classList.toggle('bg-gray-100', !enabled);
                    levelData.input.classList.toggle('text-gray-500', !enabled);

                    if (!enabled) {
                        levelData.input.value = 0;
                    }
                });
            };

            const decomposeBaseQty = (baseQty, levels) => {
                let remaining = Math.max(0, normalizeNumber(baseQty));
                const quantities = {
                    1: 0,
                    2: 0,
                    3: 0,
                    4: 0
                };

                levels.forEach((levelData) => {
                    if (!levelData.factor) {
                        return;
                    }

                    if (levelData.factor === 1) {
                        quantities[levelData.level] = remaining;
                        remaining = 0;
                        return;
                    }

                    const count = Math.floor(remaining / levelData.factor);
                    quantities[levelData.level] = count;
                    remaining -= count * levelData.factor;
                });

                return quantities;
            };

            const syncQtyLevelsFromBase = (row, baseQty) => {
                const levels = getItemLevels(row);
                const quantities = decomposeBaseQty(baseQty, levels);

                levels.forEach((levelData) => {
                    if (levelData.input && !levelData.input.disabled) {
                        levelData.input.value = quantities[levelData.level] ?? 0;
                    }
                });
            };

            const syncBaseQtyFromLevels = (row, changedLevel = null) => {
                const levels = getItemLevels(row);
                let baseQty = 0;

                levels.forEach((levelData) => {
                    if (!levelData.factor || !levelData.input || levelData.input.disabled) {
                        return;
                    }

                    baseQty += normalizeNumber(levelData.input.value) * levelData.factor;
                });

                const qtyInput = row.querySelector('.qty-input');
                const qtyBaseDisplay = row.querySelector('.qty-base-display');

                if (qtyInput) {
                    qtyInput.value = baseQty.toFixed(2);
                }

                if (qtyBaseDisplay) {
                    qtyBaseDisplay.value = baseQty.toFixed(2);
                }

                if (changedLevel !== null) {
                    syncQtyLevelsFromBase(row, baseQty);
                }

                return baseQty;
            };

            const calculateRow = (row) => {
                const qty = normalizeNumber(row.querySelector('.qty-input')?.value || '0');
                const unitPrice = normalizeNumber(row.querySelector('.unit-price-input')?.value || '0');
                const ppn = normalizeNumber(row.querySelector('.ppn-input')?.value || '0');
                const disc = normalizeNumber(row.querySelector('.disc-input')?.value || '0');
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
                    refreshQtyLevelFields(row);
                    syncBaseQtyFromLevels(row);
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
                refreshQtyLevelFields(row);
                syncBaseQtyFromLevels(row);
                syncRowPrice(row);
                calculateRow(row);
            };

            const isDesktopInputMode = () => window.matchMedia('(min-width: 1024px)').matches;

            const getKeyboardFields = (row) => {
                return Array.from(row.querySelectorAll('.barang-select, .qty-level-input, .ppn-input, .disc-input'))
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
                    refreshItemLabels(row);
                    refreshQtyLevelFields(row);
                    syncBaseQtyFromLevels(row);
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

                if (event.target.classList.contains('qty-level-input')) {
                    syncBaseQtyFromLevels(row, Number(event.target.dataset.level || 0));
                    calculateRow(row);
                    return;
                }

                if (event.target.classList.contains('ppn-input') || event.target.classList.contains('disc-input')) {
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
