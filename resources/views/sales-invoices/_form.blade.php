@php
    $paymentStatusOptions = ['draft','unpaid', 'partial_paid', 'paid', 'overdue', 'cancelled', 'post'];

    $savedLines = old('details', isset($salesInvoice) ? $salesInvoice->details->toArray() : null);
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
                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $salesInvoice->customer_id ?? '') === (string) $customer->id)>{{ $customer->nama }}</option>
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
                    {{ $warehouseLoad->doc_no }} · {{ $warehouseLoad->sourceDeliveries()->pluck('doc_no')->implode(', ') }}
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

<div class="mt-6 overflow-x-auto">
    <h2 class="mb-2 text-sm font-semibold">Detail Barang</h2>
    <table data-datatable="false" class="w-full text-left text-sm">
        <thead class="bg-gray-50"><tr>
            @foreach (['Barang', 'Qty', 'Harga satuan', 'DPP', 'Diskon (%)', 'PPN (%)', 'Total'] as $label)
                <th class="px-3 py-2">{{ $label }}</th>
            @endforeach
        </tr></thead>
        <tbody id="priced-lines"></tbody>
    </table>
    <p id="line-help" class="mt-2 text-sm text-gray-600"></p>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const body = document.getElementById('priced-lines');
    const help = document.getElementById('line-help');
    const customer = document.getElementById('customer_id');
    const money = value => Number(value).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    function cell(row, text) {
        const td = row.insertCell();
        td.className = 'px-3 py-2';
        td.textContent = text;
        return td;
    }
    const loads = @js($loadPrices);
    const select = document.getElementById('load_barang_head_id');
    const saved = @js(is_array($savedLines) ? array_values($savedLines) : null);
    function render(initial = false) {
        body.replaceChildren();
        const groups = loads[select.value] || {};
        const ids = Object.keys(groups);
        if (ids.length === 1 && !initial) {
            if (customer.tomselect) customer.tomselect.setValue(ids[0], true);
            else customer.value = ids[0];
        }
        const sources = groups[customer.value] || [];
        help.textContent = sources.length ? 'Harga, diskon, dan PPN mengikuti SO asal. Isi qty 0 untuk melewati baris.'
            : 'Pilih muatan dan customer dengan detail SO yang tersedia.';
        const remaining = new Map();
        sources.forEach((source, index) => {
            const row = body.insertRow();
            const label = cell(row, source.doc_no + ' · ' + source.name);
            const key = source.order_id + '/' + source.barang_id;
            const max = remaining.get(key) ?? source.loaded;
            const suggested = Math.min(source.qty, max);
            remaining.set(key, max - suggested);
            const quantity = document.createElement('input');
            quantity.type = 'number';
            quantity.step = '0.01';
            quantity.min = '0';
            quantity.max = source.qty;
            quantity.setAttribute('aria-label', 'Qty ' + label.textContent);
            quantity.className = 'w-24 rounded-md border-gray-300';
            const entry = initial && saved ? saved.find(line => String(line.sales_order_detail_id) === String(source.sales_order_detail_id)
                || (!line.sales_order_detail_id && String(line.barang_id) === String(source.barang_id)
                    && sources.filter(other => other.barang_id === source.barang_id).length === 1)) : null;
            quantity.value = initial && saved ? (entry?.qty ?? 0) : suggested;
            cell(row, '').append(quantity);
            const fields = [quantity];
            quantity.name = 'details[' + index + '][qty]';
            for (const field of ['barang_id', 'sales_order_detail_id']) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'details[' + index + '][' + field + ']';
                input.value = source[field];
                label.append(input);
                fields.push(input);
            }
            cell(row, money(source.unit_price));
            const dpp = cell(row, '');
            cell(row, source.disc);
            cell(row, source.ppn);
            const total = cell(row, '');
            function recalculate() {
                const amount = Math.round(Number(quantity.value) * source.unit_price * 100) / 100;
                dpp.textContent = money(amount);
                total.textContent = money(amount * (1 - source.disc / 100) * (1 + source.ppn / 100));
                // Keep zero-qty inputs editable while omitting their row from submission.
                quantity.name = Number(quantity.value) > 0 ? 'details[' + index + '][qty]' : '';
                fields.slice(1).forEach(field => field.disabled = !quantity.name);
            }
            quantity.addEventListener('input', recalculate);
            recalculate();
        });
    }
    customer.addEventListener('change', () => render());
    select.addEventListener('change', () => render());
    render(true);
});
</script>
@endpush
