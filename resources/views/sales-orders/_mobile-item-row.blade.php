<tr>
    <td class="px-3 py-2 align-top" data-mobile-label="Barang">
        <select data-field="barang_id" class="js-tom-select barang-select block w-full rounded-md border-gray-300 text-sm" aria-label="Barang" required>
            <option value="">Pilih barang</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}"
                    data-base-label="{{ $item->nama }}{{ $item->sku ? ' ('.$item->sku.')' : '' }}"
                    data-stock-label="{{ $itemStockLabels[$item->id] ?? '-' }}"
                    @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)
                >{{ $item->nama }}{{ $item->sku ? ' ('.$item->sku.')' : '' }}</option>
            @endforeach
        </select>
        <div class="mt-1 text-xs text-gray-500 stock-info-label"></div>
    </td>
    <td class="px-3 py-2 align-top" data-mobile-label="Satuan">
        <select data-field="unit_level" class="mobile-quantity-unit block w-full rounded-md border-gray-300 text-sm"
            data-selected-level="{{ $detail['unit_level'] ?? '' }}" aria-label="Satuan" required disabled>
            <option value="">Pilih satuan</option>
        </select>
    </td>
    <td class="px-3 py-2 align-top" data-mobile-label="Jumlah">
        <input type="number" data-field="quantity" class="mobile-quantity block w-full rounded-md border-gray-300 text-sm"
            value="{{ $detail['quantity'] ?? '' }}" min="0" step="any" inputmode="decimal" aria-label="Jumlah" placeholder="0" required disabled>
        <input type="hidden" class="qty-input">
        <input type="hidden" data-field="detail_id" value="{{ $detail['detail_id'] ?? '' }}">
    </td>
    <td class="px-3 py-2 align-top" data-mobile-label="Diskon (%)">
        <input type="number" data-field="disc" class="mobile-discount block w-full rounded-md border-gray-300 text-sm"
            value="{{ $detail['disc'] ?? '' }}" min="0" max="100" step="0.01" inputmode="decimal" aria-label="Diskon (%)" placeholder="0">
    </td>
    <td class="px-3 py-2 align-top">
        <button type="button" class="remove-row rounded-md border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700">Hapus barang</button>
    </td>
</tr>
