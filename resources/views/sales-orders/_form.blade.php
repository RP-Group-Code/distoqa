@php
    $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];
    $detailRows = old('details');

    if ($mobile) {
        $detailRows ??= $mobileDetailRows;
    } elseif ($detailRows === null) {
        $detailRows = isset($salesOrder)
            ? $salesOrder->details->map(function ($detail) use ($detailQtyBreakdowns) {
                $breakdown = $detailQtyBreakdowns[$detail->id] ?? [];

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
            'qty' => 0,
            'qty_level1' => 0,
            'qty_level2' => 0,
            'qty_level3' => 0,
            'qty_level4' => 0,
            'unit_price' => 0,
            'dpp' => 0,
            'ppn' => 11,
            'disc' => 0,
            'total' => 0,
        ]];
    }
@endphp

@if ($mobile)
    <div class="mobile-order-summary">
        <div>
            <p class="mobile-order-caption">No. Dokumen</p>
            <h1>{{ $docNo }}</h1>
        </div>
        <div>
            <p class="mobile-order-caption">Status</p>
            <span class="mobile-chip">{{ \Illuminate\Support\Str::headline($salesOrder->status ?? 'draft') }}</span>
        </div>
        <a href="{{ route('mobile.listing', 'orders') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali</a>
    </div>
@endif

<div class="{{ $mobile ? '' : 'grid grid-cols-1 gap-4 md:grid-cols-3' }}">
    @unless ($mobile)
        <div>
            <x-label for="doc_no" value="Doc No" />
            <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($salesOrder->doc_no ?? ''))" readonly required />
            <x-input-error for="doc_no" class="mt-2" />
        </div>
    @endunless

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

    @unless ($mobile)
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
    @endunless
</div>

@unless ($mobile)
<div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <x-label for="salesman_id" value="Salesman" />
        <select id="salesman_id" name="salesman_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih salesman">
            <option value="">{{ isset($salesOrder) && $salesOrder->salesman_id && ! $salesmen->contains('id', $salesOrder->salesman_id) ? 'Pertahankan penugasan salesman sebelumnya' : 'Pilih salesman' }}</option>
            @foreach ($salesmen as $salesman)
                <option value="{{ $salesman->id }}" @selected((string) old('salesman_id', $salesOrder->salesman_id ?? '') === (string) $salesman->id)>{{ $salesman->nama }} {{ $salesman->kode ? '(' . $salesman->kode . ')' : '' }} — No. User {{ $salesman->username ?? $salesman->account_id }}</option>
            @endforeach
        </select>
        <x-input-error for="salesman_id" class="mt-2" />
    </div>

</div>
@endunless

<div class="mt-6">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Detail Barang</h2>
        <button type="button" id="add-row" class="rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Tambah Baris</button>
    </div>
    <p id="sales-order-stock-warning" role="alert" class="mb-3 rounded-md bg-rose-50 p-3 text-sm text-rose-700" @if ($availableStock !== null) hidden @endif>{{ $availableStock === null ? $unavailableWarehouseMessage : '' }}</p>

    <div class="mobile-order-details overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200" @if ($mobile) data-datatable="false" @endif>
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barang</th>
                    @if ($mobile)
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Satuan</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Jumlah</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Diskon (%)</th>
                    @else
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
                    @endif
                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody id="detail-body" class="divide-y divide-gray-100 bg-white">
                @foreach ($detailRows as $index => $detail)
                    @if ($mobile)
                        @include('sales-orders._mobile-item-row')
                    @else
                    <tr>
                        <td class="px-3 py-2 align-top" data-mobile-label="Barang">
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
                        <td class="px-3 py-2 align-top" data-mobile-label="Harga Satuan">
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
                        <td class="px-3 py-2 align-top" data-mobile-label="Qty Dasar">
                            <input type="hidden" name="details[{{ $index }}][qty]" data-field="qty" value="{{ $detail['qty'] ?? 0 }}" class="qty-input">
                            <input type="number" value="{{ $detail['qty'] ?? 0 }}" min="0" step="0.01" class="qty-base-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top" data-mobile-label="DPP">
                            <input type="number" name="details[{{ $index }}][dpp]" data-field="dpp" value="{{ $detail['dpp'] ?? 0 }}" min="0" step="0.01" class="dpp-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly required>
                        </td>
                        <td class="px-3 py-2 align-top" data-mobile-label="PPN (%)">
                            <input type="number" name="details[{{ $index }}][ppn]" data-field="ppn" value="{{ $detail['ppn'] ?? 11 }}" min="0" step="0.01" class="ppn-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                        <td class="px-3 py-2 align-top" data-mobile-label="Diskon (%)">
                            <input type="number" name="details[{{ $index }}][disc]" data-field="disc" value="{{ $detail['disc'] ?? 0 }}" min="0" max="100" step="0.01" class="disc-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </td>
                        <td class="px-3 py-2 align-top" data-mobile-label="Total">
                            <input type="text" value="{{ number_format((float) ($detail['total'] ?? 0), 2, ',', '.') }}" class="total-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
                        </td>
                        <td class="px-3 py-2 align-top">
                            <button type="button" class="remove-row rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button>
                        </td>
                    </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<template id="detail-row-template">
    @if ($mobile)
        @include('sales-orders._mobile-item-row', ['detail' => []])
    @else
    <tr>
        <td class="px-3 py-2 align-top" data-mobile-label="Barang">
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
        <td class="px-3 py-2 align-top" data-mobile-label="Harga Satuan">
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
            <input type="number" data-field="qty_level4" min="0" step="0.01" value="0" class="qty-level-input qty-level-4 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-level="4">
        </td>
        <td class="px-3 py-2 align-top" data-mobile-label="Qty Dasar">
            <input type="hidden" data-field="qty" value="0" class="qty-input">
            <input type="number" value="0" min="0" step="0.01" class="qty-base-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top" data-mobile-label="DPP">
            <input type="number" data-field="dpp" min="0" step="0.01" value="0" class="dpp-input block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly required>
        </td>
        <td class="px-3 py-2 align-top" data-mobile-label="PPN (%)">
            <input type="number" data-field="ppn" min="0" step="0.01" value="11" class="ppn-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </td>
        <td class="px-3 py-2 align-top" data-mobile-label="Diskon (%)">
            <input type="number" data-field="disc" min="0" max="100" step="0.01" value="0" class="disc-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        </td>
        <td class="px-3 py-2 align-top" data-mobile-label="Total">
            <input type="text" value="0,00" class="total-display block w-full rounded-md border-gray-200 bg-gray-100 text-sm text-gray-700" readonly>
        </td>
        <td class="px-3 py-2 align-top">
            <button type="button" class="remove-row rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Hapus</button>
        </td>
    </tr>
    @endif
</template>

<x-duplicate-item-warning />

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const detailBody = document.getElementById('detail-body');
            const addRowButton = document.getElementById('add-row');
            const template = document.getElementById('detail-row-template');
            const customerSelect = document.getElementById('customer_id');
            const salesPrices = @json($salesPrices);
            const mobile = @js($mobile);
            const mobileItemUnits = @js($mobileItemUnits);
            const availableStock = @js($availableStock);
            const unavailableWarehouseMessage = @js($unavailableWarehouseMessage);
            const stockWarning = document.getElementById('sales-order-stock-warning');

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

            const quantityFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
            const formatStockQuantity = (value) => quantityFormat.format(value / 100);

            const updateStockWarning = () => {
                const requested = new Map();
                if (availableStock !== null) {
                    detailBody.querySelectorAll('tr').forEach((row) => {
                        const item = getSelectedItemOption(row);
                        if (!item?.value) return;

                        const qty = Math.round(normalizeNumber(row.querySelector('.qty-input')?.value) * 100);
                        const previous = requested.get(item.value)?.quantity ?? 0;
                        requested.set(item.value, { name: item.dataset.baseLabel || item.textContent.trim(), quantity: previous + qty });
                    });
                }

                const shortages = [];
                for (const [itemId, { name, quantity }] of requested) {
                    const available = Math.round((availableStock[itemId] ?? 0) * 100);
                    if (quantity <= available) continue;

                    const unit = mobile ? 'satuan dasar' : 'PCS';
                    shortages.push(`${name} — tersedia ${formatStockQuantity(available)} ${unit}, diminta ${formatStockQuantity(quantity)} ${unit}, kurang ${formatStockQuantity(quantity - available)} ${unit}.`);
                }

                const message = availableStock === null ? unavailableWarehouseMessage : shortages.join(' · ');
                if (stockWarning.textContent !== message) stockWarning.textContent = message;
                stockWarning.hidden = !message;

                return message;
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
                const selectedPool = activeCandidates.length || mobile ? activeCandidates : candidates;
                const selected = [...selectedPool].sort(sortByLatest)[0];
                return selected || null;
            };

            const reindexRows = () => {
                const rows = detailBody.querySelectorAll('tr');
                rows.forEach((row, index) => {
                    row.querySelectorAll('[data-field]').forEach((field) => {
                        field.name = `details[${index}][${field.dataset.field}]`;
                    });
                    if (mobile) row.querySelector('.remove-row').hidden = rows.length === 1;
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
                    if (!mobile) {
                        const priceRecord = pickPriceRecord(option.value, groupCustomerId);
                        option.textContent = `${baseLabel} | ${priceRecord ? formatNumber(Number(priceRecord.harga || 0)) : '-'}`;
                    }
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

            const refreshMobileUnits = (row) => {
                const unit = row.querySelector('.mobile-quantity-unit');
                const itemId = row.querySelector('.barang-select').value;
                if (unit.dataset.itemId === itemId) return;

                const firstRender = unit.dataset.itemId === undefined;
                if (!firstRender) {
                    row.querySelector('.mobile-quantity').value = '';
                    row.querySelector('.mobile-discount').value = '';
                }

                const options = Object.entries(mobileItemUnits[itemId] ?? {})
                    .map(([level, { label }]) => new Option(label, level));
                unit.replaceChildren(new Option('Pilih satuan', ''), ...options);
                unit.disabled = options.length === 0;
                unit.value = firstRender && options.some((option) => option.value === unit.dataset.selectedLevel)
                    ? unit.dataset.selectedLevel : '';
                unit.dataset.itemId = itemId;
            };

            const refreshQtyLevelFields = (row) => {
                if (mobile) {
                    refreshMobileUnits(row);
                    return;
                }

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

            const syncBaseQtyFromLevels = (row) => {
                if (mobile) {
                    const itemId = row.querySelector('.barang-select').value;
                    const level = row.querySelector('.mobile-quantity-unit').value;
                    const quantity = row.querySelector('.mobile-quantity');
                    const factor = mobileItemUnits[itemId]?.[level]?.factor ?? 0;
                    quantity.disabled = factor <= 0;
                    row.querySelector('.qty-input').value = (normalizeNumber(quantity.value) * factor).toFixed(2);
                    return;
                }

                const levels = getItemLevels(row).filter(({ factor, input }) => factor > 0 && input && !input.disabled);
                const baseQty = levels.reduce((qty, { input, factor }) => qty + normalizeNumber(input.value) * factor, 0);

                const qtyInput = row.querySelector('.qty-input');
                const qtyBaseDisplay = row.querySelector('.qty-base-display');

                if (qtyInput) {
                    qtyInput.value = baseQty.toFixed(2);
                }

                if (qtyBaseDisplay) {
                    qtyBaseDisplay.value = baseQty.toFixed(2);
                }

            };

            const calculateRow = (row) => {
                if (mobile) return;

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
                    window.showMissingPriceAlert(groupLabel, missingItems);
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

            detailBody.closest('form').addEventListener('crud:before-confirm', (event) => {
                const message = updateStockWarning();
                if (!message) return;

                event.preventDefault();
                window.Swal.fire({
                    icon: 'warning',
                    titleText: availableStock === null ? 'Gudang penjualan belum tersedia' : 'Stok tidak mencukupi',
                    text: message,
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#4f46e5',
                });
            });

            detailBody.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-row');
                if (!button) return;
                if (detailBody.querySelectorAll('tr').length <= 1) return;
                button.closest('tr')?.remove();
                reindexRows();
                updateStockWarning();
            });

            detailBody.addEventListener('change', function (event) {
                const row = event.target.closest('tr');
                if (!row) return;

                if (event.target.classList.contains('mobile-quantity-unit')) {
                    syncBaseQtyFromLevels(row);
                    updateStockWarning();
                    return;
                }

                if (event.target.classList.contains('barang-select')) {
                    refreshItemLabels(row);
                    refreshQtyLevelFields(row);
                    syncBaseQtyFromLevels(row);
                    const priceRecord = syncRowPrice(row);
                    calculateRow(row);
                    updateStockWarning();

                    if (!priceRecord && event.target.value) {
                        const group = getSelectedGroupCustomer();
                        const groupLabel = group.code || group.name || '(Tanpa Group)';
                        const selectedOption = event.target.options[event.target.selectedIndex];
                        const itemLabel = selectedOption?.dataset.baseLabel || `Barang ID ${event.target.value}`;
                        window.showMissingPriceAlert(groupLabel, [itemLabel]);
                    }
                }
            });

            detailBody.addEventListener('input', function (event) {
                const row = event.target.closest('tr');
                if (!row) return;

                if (event.target.matches('.qty-level-input, .mobile-quantity')) {
                    syncBaseQtyFromLevels(row);
                    calculateRow(row);
                    updateStockWarning();
                    return;
                }

                if (event.target.classList.contains('ppn-input') || event.target.classList.contains('disc-input')) {
                    calculateRow(row);
                }
            });

            detailBody.addEventListener('keydown', function (event) {
                if (mobile || !isDesktopInputMode()) return;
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
            updateStockWarning();
        });
    </script>
@endpush
