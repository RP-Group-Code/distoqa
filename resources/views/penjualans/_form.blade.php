@php
    $statusOptions = ['draft', 'approved', 'pending', 'cancelled', 'post'];

    $invoiceLines = $salesInvoices->mapWithKeys(fn ($invoice) => [$invoice->id => [
        'customer_id' => $invoice->customer_id,
        'lines' => $invoice->details->map(fn ($line) => [
            'name' => $line->item?->nama, 'qty' => $line->qty, 'unit_price' => $line->unit_price
                ?? ($line->qty > 0 ? $line->dpp / $line->qty : 0),
            'disc' => $line->disc, 'ppn' => $line->ppn, 'dpp' => $line->dpp, 'total' => $line->total,
        ]),
    ]]);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-4">
    <div>
        <x-label for="doc_no" value="Doc No" />
        <x-input id="doc_no" name="doc_no" type="text" class="mt-1 block w-full bg-gray-100" :value="old('doc_no', $docNo ?? ($penjualan->doc_no ?? ''))" readonly required />
        <x-input-error for="doc_no" class="mt-2" />
    </div>

    <div>
        <x-label for="customer_id" value="Customer" />
        <select id="customer_id" name="customer_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih customer" required>
            <option value="">Pilih customer</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $penjualan->customer_id ?? '') === (string) $customer->id)>{{ $customer->nama }}</option>
            @endforeach
        </select>
        <x-input-error for="customer_id" class="mt-2" />
    </div>

    <div>
        <x-label for="sales_invoice_head_id" value="Sales Invoice" />
        <select id="sales_invoice_head_id" name="sales_invoice_head_id" class="js-tom-select mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" data-placeholder="Pilih sales invoice" required>
            <option value="">Pilih Sales Invoice</option>
            @foreach ($salesInvoices as $salesInvoice)
                <option value="{{ $salesInvoice->id }}" @selected((string) old('sales_invoice_head_id', $penjualan->sales_invoice_head_id ?? '') === (string) $salesInvoice->id)>
                    {{ $salesInvoice->doc_no }}{{ $salesInvoice->warehouseLoad?->doc_no ? ' | Load: '.$salesInvoice->warehouseLoad->doc_no : '' }}
                </option>
            @endforeach
        </select>
        <x-input-error for="sales_invoice_head_id" class="mt-2" />
    </div>

    <div>
        <x-label for="status" value="Status" />
        <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            @foreach ($statusOptions as $statusOption)
                <option value="{{ $statusOption }}" @selected(old('status', $penjualan->status ?? 'draft') === $statusOption)>{{ ucfirst(str_replace('_', ' ', $statusOption)) }}</option>
            @endforeach
        </select>
        <x-input-error for="status" class="mt-2" />
    </div>
</div>

@if ($salesInvoices->isEmpty())
    <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-700">
        Data Sales Invoice berstatus PAID belum tersedia. Selesaikan Sales Invoice terlebih dahulu sebelum membuat Data Penjualan.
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
    const invoices = @js($invoiceLines);
    const select = document.getElementById('sales_invoice_head_id');
    function render() {
        body.replaceChildren();
        const invoice = invoices[select.value];
        help.textContent = invoice ? 'Rincian menggunakan nilai tersimpan pada Sales Invoice.' : 'Pilih Sales Invoice untuk melihat rincian.';
        if (!invoice) return;
        if (customer.tomselect) customer.tomselect.setValue(String(invoice.customer_id), true);
        else customer.value = invoice.customer_id;
        invoice.lines.forEach(line => {
            const row = body.insertRow();
            [line.name, line.qty, money(line.unit_price), money(line.dpp), line.disc, line.ppn, money(line.total)]
                .forEach(value => cell(row, value));
        });
    }
    select.addEventListener('change', render);
    render();
});
</script>
@endpush
