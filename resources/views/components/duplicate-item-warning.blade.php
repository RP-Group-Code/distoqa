@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const body = document.getElementById('detail-body');
            const table = body.closest('table');
            const itemSelector = '[data-field="barang_id"]';

            function updateWarnings() {
                const rows = new Set(body.rows);
                if (window.DataTable?.isDataTable(table)) {
                    new window.DataTable.Api(table).rows({ search: 'removed' }).nodes().each(row => rows.add(row));
                }

                const fields = [];
                const seen = new Set();
                const duplicates = new Set();
                for (const row of rows) {
                    const field = row.querySelector(itemSelector);
                    if (!field) continue;
                    fields.push(field);
                    if (field.value && seen.has(field.value)) duplicates.add(field.value);
                    seen.add(field.value);
                }

                for (const field of fields) {
                    const cell = field.closest('td');
                    const warning = cell.querySelector('.duplicate-item-warning');
                    if (!duplicates.has(field.value)) {
                        warning?.remove();
                    } else if (!warning) {
                        const message = document.createElement('p');
                        message.className = 'duplicate-item-warning mt-1 text-sm font-medium text-amber-700';
                        message.setAttribute('role', 'alert');
                        cell.appendChild(message);
                        message.textContent = 'Barang ini sudah diinput di baris lain pada form ini. Periksa kembali jumlah dan satuannya.';
                    }
                }
            }

            body.addEventListener('change', event => {
                if (event.target.matches(itemSelector)) updateWarnings();
            });
            new MutationObserver(updateWarnings).observe(body, { childList: true });
            updateWarnings();
        });
    </script>
@endpush
