@php
    $selected = isset($warehouseLoad) ? $warehouseLoad->sourceDeliveries()->pluck('id')->all() : [];
    $selected = (array) old('delivery_ids', $selected);
    $quantities = [];
    foreach (old('details', isset($warehouseLoad) ? $warehouseLoad->details->toArray() : []) as $line) {
        if (is_array($line) && isset($line['barang_id'], $line['qty']) && is_scalar($line['qty'])) {
            $source = $line['delivery_head_id'] ?? $warehouseLoad->delivery_head_id ?? null;
            if (is_scalar($source) && is_scalar($line['barang_id'])) {
                $quantities[$source][$line['barang_id']] = $line['qty'];
            }
        }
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
        <x-label for="delivery_ids" value="Delivery Order (DO)" />
        <select id="delivery_ids" name="delivery_ids[]" multiple required data-placeholder="Pilih satu atau beberapa DO"
            class="mt-1 block w-full rounded-md border-gray-300">
            @foreach ($deliveries as $delivery)
                <option value="{{ $delivery->id }}" @selected(in_array($delivery->id, $selected))>
                    {{ $delivery->doc_no }} · {{ $delivery->customer_name }} · {{ $delivery->sales_order_doc_no }}
                </option>
            @endforeach
        </select>
        <x-input-error for="delivery_ids" class="mt-2" />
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
                <option value="{{ $car->id }}" data-driver="{{ isset($warehouseLoad) && $warehouseLoad->mobil_id == $car->id && $warehouseLoad->driver_user_id ? $savedDriverName : $car->driver_name }}" @selected(old('mobil_id', $warehouseLoad->mobil_id ?? '') == $car->id)>
                    {{ $car->plat_nomor }}{{ $car->nama ? ' - '.$car->nama : '' }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-sm text-gray-600" aria-live="polite">Driver: <span id="load-driver"></span></p>
        <x-input-error for="mobil_id" class="mt-2" />
    </div>

    <div>
        <x-label for="tanggal_keberangkatan" value="Tanggal Keberangkatan" />
        <x-input type="date" id="tanggal_keberangkatan" name="tanggal_keberangkatan" class="mt-1 block w-full"
            :value="old('tanggal_keberangkatan', $warehouseLoad->tanggal_keberangkatan ?? '')"
            :required="!isset($warehouseLoad) || filled($warehouseLoad->tanggal_keberangkatan)" />
        <x-input-error for="tanggal_keberangkatan" class="mt-2" />
    </div>

    @if ($deliveries->isEmpty())
        <div class="md:col-span-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-700">
            Belum ada DO yang tersedia untuk dimuat.
        </div>
    @endif
</div>

<section class="mt-6 space-y-2">
    <h2 class="text-sm font-semibold text-gray-900">Detail Barang per DO</h2>
    <p id="load-empty" class="text-sm text-gray-500" @if ($selected) hidden @endif>Pilih DO untuk melihat barang yang akan dimuat.</p>
    @foreach ($deliveries as $delivery)
        <fieldset data-load-do="{{ $delivery->id }}" @unless(in_array($delivery->id, $selected)) disabled hidden @endunless>
            <details class="rounded-lg border border-gray-200" @if (count($selected) === 1 && in_array($delivery->id, $selected)) open @endif>
                <summary class="cursor-pointer bg-gray-50 px-4 py-3 text-sm font-semibold">
                    {{ $delivery->doc_no }} · {{ $delivery->customer_name }} · {{ $delivery->sales_order_doc_no }}
                </summary>
                <p class="px-4 py-2 text-sm">Salesman penanggung jawab: {{ $delivery->salesman_name ?: 'Belum ditetapkan pada SO' }}</p>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="w-full text-sm">
                        <thead><tr class="border-y text-left"><th class="px-4 py-2">Barang</th><th>Qty DO</th><th class="px-4">Qty Load</th></tr></thead>
                        <tbody>
                            @foreach ($delivery->details_payload as $item)
                                @php($field = 'details['.$delivery->id.'_'.$item['barang_id'].']')
                                <tr class="border-b">
                                    <td class="px-4 py-2">{{ $item['barang_label'] }}
                                        <input type="hidden" name="{{ $field }}[delivery_head_id]" value="{{ $delivery->id }}">
                                        <input type="hidden" name="{{ $field }}[barang_id]" value="{{ $item['barang_id'] }}">
                                    </td>
                                    <td>{{ $item['qty_do'] }}</td>
                                    <td class="px-4 py-2">
                                        <input type="number" name="{{ $field }}[qty]" required min="0" max="{{ $item['qty_do'] }}" step="0.01"
                                            aria-label="Qty Load {{ $item['barang_label'] }} {{ $delivery->doc_no }}"
                                            class="w-24 rounded-md border-gray-300 text-sm"
                                            value="{{ $quantities[$delivery->id][$item['barang_id']] ?? $item['qty_do'] }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </fieldset>
    @endforeach
</section>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const select = document.getElementById('delivery_ids');
        const groups = select.form.querySelectorAll('[data-load-do]');
        function updateGroups() {
            const selected = new Set(Array.from(select.selectedOptions, option => option.value));
            for (const group of groups) {
                const active = selected.has(group.dataset.loadDo);
                if (active && group.hidden) group.querySelector('details').open = true;
                group.hidden = !active;
                group.disabled = !active;
            }
            document.getElementById('load-empty').hidden = selected.size > 0;
        }
        select.addEventListener('change', updateGroups);
        updateGroups();
        select.form.addEventListener('invalid', event => {
            const details = event.target.closest('details');
            if (details) details.open = true;
        }, true);
        const car = document.getElementById('mobil_id');
        function updateDriver() {
            document.getElementById('load-driver').textContent = car.value
                ? car.selectedOptions[0]?.dataset.driver || 'Belum ditugaskan'
                : 'Pilih mobil terlebih dahulu';
        }
        car.addEventListener('change', updateDriver);
        updateDriver();
    });
</script>
@endpush
