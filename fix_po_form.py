import re

with open('resources/views/purchase-orders/_form.blade.php', 'r') as f:
    po_content = f.read()

# 1. Update PHP block
old_php = """    $detailRows = old('details');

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
    }"""
new_php = """    $itemMap = $items->keyBy('id');

    $detailRows = old('details');

    if ($detailRows === null) {
        $detailRows = isset($purchaseOrder)
            ? $purchaseOrder->details->map(function ($detail) use ($itemMap, $itemQtyBreakdowns) {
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
    }"""
po_content = po_content.replace(old_php, new_php)

# 2. Update table headers
po_content = po_content.replace(
    '<th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty</th>',
    '<th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 1</th>\n                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 2</th>\n                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 3</th>\n                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Isi 4</th>\n                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Qty Dasar</th>'
)

# 3. Update barang_id select options
option_replace = """<option value="{{ $item->id }}" data-supplier-id="{{ $item->supplier_id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}" @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)>{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>"""
option_new = """<option
                                        value="{{ $item->id }}"
                                        data-supplier-id="{{ $item->supplier_id }}"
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
                                        @selected((string) ($detail['barang_id'] ?? '') === (string) $item->id)
                                    >{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>"""
po_content = po_content.replace(option_replace, option_new)

# 4. Update Qty inputs in detailRows loop
qty_replace = """<td class="px-3 py-2 align-top">
                            <input type="number" name="details[{{ $index }}][qty]" data-field="qty" value="{{ $detail['qty'] ?? '' }}" min="0.01" step="0.01" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        </td>"""
qty_new = """<td class="px-3 py-2 align-top">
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
                        </td>"""
po_content = po_content.replace(qty_replace, qty_new)

# 5. Update barang_id select options in template
template_option_replace = """<option value="{{ $item->id }}" data-supplier-id="{{ $item->supplier_id }}" data-base-label="{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}">{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>"""
template_option_new = """<option
                        value="{{ $item->id }}"
                        data-supplier-id="{{ $item->supplier_id }}"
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
                    >{{ $item->nama }}{{ $item->sku ? ' (' . $item->sku . ')' : '' }}</option>"""
po_content = po_content.replace(template_option_replace, template_option_new)

# 6. Update Qty inputs in template
template_qty_replace = """<td class="px-3 py-2 align-top">
            <input type="number" data-field="qty" min="0.01" step="0.01" value="1" class="qty-input block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        </td>"""
template_qty_new = """<td class="px-3 py-2 align-top">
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
        </td>"""
po_content = po_content.replace(template_qty_replace, template_qty_new)

# 7. Add scripts (normalizeNumber, refreshQtyLevelFields, etc.)
script_replace = """            const formatNumber = (value) => new Intl.NumberFormat('id-ID', {"""
script_new = """            const normalizeNumber = (value) => {
                const number = parseFloat(value || '0');
                return Number.isFinite(number) ? number : 0;
            };

            const formatNumber = (value) => new Intl.NumberFormat('id-ID', {"""
po_content = po_content.replace(script_replace, script_new)

script2_replace = """            const syncRowPrice = (row) => {"""
script2_new = """            const getSelectedItemOption = (row) => {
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
                    input: row.querySelector(`.qty-level-${level}`),
                    label: row.querySelector(`.qty-level-label[data-level-label="${level}"]`)
                }));
            };

            const refreshQtyLevelFields = (row) => {
                getItemLevels(row).forEach((levelData) => {
                    if (levelData.label) {
                        levelData.label.textContent = levelData.code || `Isi ${levelData.level}`;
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

            const syncRowPrice = (row) => {"""
po_content = po_content.replace(script2_replace, script2_new)

# Update calculateRow
calc_replace = """            const calculateRow = (row) => {
                const qty = parseFloat(row.querySelector('.qty-input')?.value || '0');
                const unitPrice = parseFloat(row.querySelector('.unit-price-input')?.value || '0');
                const ppn = parseFloat(row.querySelector('.ppn-input')?.value || '0');
                const disc = parseFloat(row.querySelector('.disc-input')?.value || '0');"""
calc_new = """            const calculateRow = (row) => {
                const qty = normalizeNumber(row.querySelector('.qty-input')?.value || '0');
                const unitPrice = normalizeNumber(row.querySelector('.unit-price-input')?.value || '0');
                const ppn = normalizeNumber(row.querySelector('.ppn-input')?.value || '0');
                const disc = normalizeNumber(row.querySelector('.disc-input')?.value || '0');"""
po_content = po_content.replace(calc_replace, calc_new)

# applyPricingToAllRows
apply_replace = """            const applyPricingToAllRows = () => {
                detailBody.querySelectorAll('tr').forEach((row) => {
                    syncItemOptionsBySupplier(row);
                    refreshItemLabels(row);
                    syncRowPrice(row);
                    calculateRow(row);
                });
            };"""
apply_new = """            const applyPricingToAllRows = () => {
                detailBody.querySelectorAll('tr').forEach((row) => {
                    syncItemOptionsBySupplier(row);
                    refreshItemLabels(row);
                    refreshQtyLevelFields(row);
                    syncBaseQtyFromLevels(row);
                    syncRowPrice(row);
                    calculateRow(row);
                });
            };"""
po_content = po_content.replace(apply_replace, apply_new)

# addRow
add_replace = """            const addRow = () => {
                const fragment = template.content.cloneNode(true);
                detailBody.appendChild(fragment);
                const row = detailBody.lastElementChild;
                reindexRows();
                window.initTomSelectIn?.(row);
                syncItemOptionsBySupplier(row);
                refreshItemLabels(row);
                syncRowPrice(row);
                calculateRow(row);
            };"""
add_new = """            const addRow = () => {
                const fragment = template.content.cloneNode(true);
                detailBody.appendChild(fragment);
                const row = detailBody.lastElementChild;
                reindexRows();
                window.initTomSelectIn?.(row);
                syncItemOptionsBySupplier(row);
                refreshItemLabels(row);
                refreshQtyLevelFields(row);
                syncBaseQtyFromLevels(row);
                syncRowPrice(row);
                calculateRow(row);
            };"""
po_content = po_content.replace(add_replace, add_new)

# getKeyboardFields
kb_replace = """            const getKeyboardFields = (row) => {
                return Array.from(row.querySelectorAll('.barang-select, .qty-input, .ppn-input, .disc-input'))"""
kb_new = """            const getKeyboardFields = (row) => {
                return Array.from(row.querySelectorAll('.barang-select, .qty-level-input, .ppn-input, .disc-input'))"""
po_content = po_content.replace(kb_replace, kb_new)

# event listeners
el1_replace = """                if (event.target.classList.contains('barang-select')) {
                    syncRowPrice(row);
                    calculateRow(row);
                }"""
el1_new = """                if (event.target.classList.contains('barang-select')) {
                    refreshQtyLevelFields(row);
                    syncBaseQtyFromLevels(row);
                    syncRowPrice(row);
                    calculateRow(row);
                }"""
po_content = po_content.replace(el1_replace, el1_new)

el2_replace = """                if (event.target.classList.contains('qty-input') || event.target.classList.contains('ppn-input') || event.target.classList.contains('disc-input')) {
                    calculateRow(row);
                }"""
el2_new = """                if (event.target.classList.contains('qty-level-input')) {
                    syncBaseQtyFromLevels(row, Number(event.target.dataset.level || 0));
                    calculateRow(row);
                    return;
                }

                if (event.target.classList.contains('ppn-input') || event.target.classList.contains('disc-input')) {
                    calculateRow(row);
                }"""
po_content = po_content.replace(el2_replace, el2_new)

with open('resources/views/purchase-orders/_form.blade.php', 'w') as f:
    f.write(po_content)
