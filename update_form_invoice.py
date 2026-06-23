import re

with open('resources/views/purchase-invoices/_form.blade.php', 'r') as f:
    content = f.read()

# 1. Update $purchaseOrdersPayload to include payment_term
content = re.sub(
    r"'supplier_name' => \$purchaseOrder->supplier\?->nama,",
    r"'supplier_name' => $purchaseOrder->supplier?->nama,\n            'payment_term' => $purchaseOrder->payment_term,",
    content
)

# 2. Add invoice_date to the blade so JS knows the base date
invoice_date_var = """
    $invoiceDate = isset($purchaseInvoice) ? $purchaseInvoice->created_at->format('Y-m-d') : now()->format('Y-m-d');
"""
content = re.sub(
    r"    \$purchaseOrdersPayload =",
    invoice_date_var + r"\n    $purchaseOrdersPayload =",
    content
)

# 3. Add overdue_date input field
new_fields = """
    <div>
        <x-label for="status" value="Status" />
"""

overdue_date_field = """
    <div>
        <x-label for="overdue_date" value="Jatuh Tempo" />
        <x-input id="overdue_date" name="overdue_date" type="date" class="mt-1 block w-full bg-gray-100" :value="old('overdue_date', $purchaseInvoice->overdue_date ?? '')" readonly />
    </div>

    <div>
        <x-label for="status" value="Status" />
"""
content = content.replace(new_fields, overdue_date_field)

# Change grid-cols-4 to grid-cols-5
content = content.replace("grid-cols-1 gap-4 md:grid-cols-4", "grid-cols-1 gap-4 md:grid-cols-5")

# 4. Add JS logic for syncOverdueDateField
js_sync_supplier = """
            const syncSupplierField = () => {
                const selectedPurchaseOrder = purchaseOrders.get(String(purchaseOrderSelect.value || ''));
                if (supplierNameInput) {
                    supplierNameInput.value = selectedPurchaseOrder?.supplier_name || '';
                }
            };
"""

js_sync_overdue = """
            const syncSupplierField = () => {
                const selectedPurchaseOrder = purchaseOrders.get(String(purchaseOrderSelect.value || ''));
                if (supplierNameInput) {
                    supplierNameInput.value = selectedPurchaseOrder?.supplier_name || '';
                }
            };

            const syncOverdueDateField = () => {
                const selectedPurchaseOrder = purchaseOrders.get(String(purchaseOrderSelect.value || ''));
                const overdueInput = document.getElementById('overdue_date');
                if (overdueInput && selectedPurchaseOrder && selectedPurchaseOrder.payment_term) {
                    const termDays = parseInt(selectedPurchaseOrder.payment_term, 10);
                    const baseDate = new Date('{{ $invoiceDate }}');
                    baseDate.setDate(baseDate.getDate() + termDays);
                    
                    const yyyy = baseDate.getFullYear();
                    const mm = String(baseDate.getMonth() + 1).padStart(2, '0');
                    const dd = String(baseDate.getDate()).padStart(2, '0');
                    
                    overdueInput.value = `${yyyy}-${mm}-${dd}`;
                } else if (overdueInput) {
                    overdueInput.value = '';
                }
            };
"""
content = content.replace(js_sync_supplier, js_sync_overdue)

# 5. Call syncOverdueDateField on change
event_listener_old = """
            purchaseOrderSelect.addEventListener('change', function () {
                syncSupplierField();
                syncDetailsFromPurchaseOrder();
            });
            syncSupplierField();
"""

event_listener_new = """
            purchaseOrderSelect.addEventListener('change', function () {
                syncSupplierField();
                syncOverdueDateField();
                syncDetailsFromPurchaseOrder();
            });
            syncSupplierField();
            syncOverdueDateField();
"""
content = content.replace(event_listener_old, event_listener_new)

with open('resources/views/purchase-invoices/_form.blade.php', 'w') as f:
    f.write(content)
