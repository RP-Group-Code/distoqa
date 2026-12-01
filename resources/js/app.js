import './bootstrap';
import { initTomSelectIn, observeSelects } from './searchable-selects';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import DataTable from 'datatables.net-dt';
import 'datatables.net-responsive-dt';
import 'datatables.net-buttons-dt';
import 'datatables.net-buttons/js/buttons.html5.mjs';
import JSZip from 'jszip';
import pdfMake from 'pdfmake/build/pdfmake';
import pdfFonts from 'pdfmake/build/vfs_fonts';

window.DataTable = DataTable;
window.JSZip = JSZip;
pdfMake.addVirtualFileSystem(pdfFonts);
window.pdfMake = pdfMake;
window.Swal = Swal;

window.showMissingPriceAlert = (groupLabel, itemLabels) => Swal.fire({
    icon: 'warning',
    titleText: 'Harga belum tersedia',
    text: `Grup ${groupLabel} · ${[...new Set(itemLabels)].join(', ')}`,
    confirmButtonText: 'Tutup',
    confirmButtonColor: '#4f46e5',
});

const CRUD_KEYWORDS = {
    create: ['create', 'tambah', 'simpan', 'add', 'store', 'buat'],
    update: ['update', 'ubah', 'edit', 'perbarui', 'save'],
    delete: ['delete', 'hapus', 'remove'],
};

function normalizeText(value) {
    return String(value || '').trim().toLowerCase();
}

function hasAnyKeyword(text, keywords) {
    return keywords.some((keyword) => text.includes(keyword));
}

function getSubmitterText(form, submitter) {
    if (submitter) {
        return normalizeText(submitter.textContent || submitter.value || submitter.getAttribute('aria-label'));
    }

    const button = form.querySelector('button[type="submit"], input[type="submit"]');
    if (!button) {
        return '';
    }

    return normalizeText(button.textContent || button.value || button.getAttribute('aria-label'));
}

function resolveCrudAction(form, submitter) {
    if (form.dataset.confirmSkip === 'true' || form.dataset.confirmSkip === '1') {
        return null;
    }

    const overrideMethod = normalizeText(
        form.querySelector('input[name="_method"]')?.value
    ).toUpperCase();

    if (overrideMethod === 'DELETE') {
        return 'delete';
    }

    if (overrideMethod === 'PUT' || overrideMethod === 'PATCH') {
        return 'update';
    }

    const submitterText = getSubmitterText(form, submitter);

    if (hasAnyKeyword(submitterText, CRUD_KEYWORDS.delete)) {
        return 'delete';
    }

    if (hasAnyKeyword(submitterText, CRUD_KEYWORDS.update)) {
        return 'update';
    }

    if (hasAnyKeyword(submitterText, CRUD_KEYWORDS.create)) {
        return 'create';
    }

    return null;
}

function getModalContent(action) {
    if (action === 'delete') {
        return {
            title: 'Konfirmasi Hapus Data',
            message: 'Data yang dihapus tidak bisa dikembalikan. Lanjutkan proses?',
            confirmLabel: 'Ya, Hapus',
            icon: 'warning',
            confirmButtonColor: '#dc2626',
        };
    }

    if (action === 'update') {
        return {
            title: 'Konfirmasi Update Data',
            message: 'Perubahan data akan disimpan. Lanjutkan proses?',
            confirmLabel: 'Ya, Update',
            icon: 'question',
            confirmButtonColor: '#2563eb',
        };
    }

    return {
        title: 'Konfirmasi Simpan Data',
        message: 'Pastikan data sudah benar. Lanjutkan proses simpan?',
        confirmLabel: 'Ya, Simpan',
        icon: 'question',
        confirmButtonColor: '#2563eb',
    };
}

async function showConfirmModal(action, { confirmTitle, confirmMessage, confirmLabel }) {
    const modalContent = getModalContent(action);

    const result = await Swal.fire({
        titleText: confirmTitle || modalContent.title,
        text: confirmMessage || modalContent.message,
        icon: modalContent.icon,
        showCancelButton: true,
        confirmButtonText: confirmLabel || modalContent.confirmLabel,
        cancelButtonText: 'Batal',
        confirmButtonColor: modalContent.confirmButtonColor,
        reverseButtons: true,
        focusCancel: true,
    });

    return Boolean(result.isConfirmed);
}

const protectedStatuses = document.querySelector('meta[name="transaction-confirm-statuses"]')?.content.split(',').filter(Boolean) || [];

// Keep the original rows accessible when DataTables detaches a page or filters it out.
const bulkStatusRows = new WeakMap();
document.addEventListener('DOMContentLoaded', () => {
    for (const form of document.querySelectorAll('form[data-bulk-status-bar]')) {
        const rows = document.querySelectorAll(`[data-row-check][form="${CSS.escape(form.id)}"]`);
        bulkStatusRows.set(form, [...rows]);
    }
});

async function confirmTransactionStatus(status, count) {
    const result = await Swal.fire({
        titleText: 'Konfirmasi status ' + status.replaceAll('_', ' '),
        html: `<p>Verifikasi akun untuk menyimpan status pada ${count} transaksi.</p>
            <label for="transaction-password" style="display:block;margin-top:1rem">Password akun Anda</label>
            <input id="transaction-password" type="password" autocomplete="current-password" class="swal2-input">
            <label for="transaction-code" style="display:block;margin-top:1rem">Kode Authenticator</label>
            <input id="transaction-code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 digit" class="swal2-input">`,
        showCancelButton: true,
        cancelButtonText: 'Batal',
        confirmButtonText: 'Verifikasi dan simpan',
        focusConfirm: false,
        didOpen: () => document.getElementById('transaction-password').focus(),
        preConfirm: () => {
            const password = document.getElementById('transaction-password').value;
            const otp = document.getElementById('transaction-code').value.trim();
            if (!password || !/^[0-9]{6}$/.test(otp)) {
                Swal.showValidationMessage('Isi password dan kode Authenticator 6 digit.');
                return false;
            }
            return { current_password: password, transaction_otp: otp };
        },
    });
    return result.isConfirmed ? result.value : null;
}

document.addEventListener(
    'submit',
    async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.dataset.confirmApproved === 'true') {
            delete form.dataset.confirmApproved;
            return;
        }

        const action = resolveCrudAction(form, event.submitter);
        const status = form.elements.namedItem('payment_status')?.value || form.elements.namedItem('status')?.value;
        const needsCredentials = form.method.toLowerCase() === 'post' && protectedStatuses.includes(status);
        if (!action && !needsCredentials) {
            return;
        }

        event.preventDefault();
        if (!form.dispatchEvent(new CustomEvent('crud:before-confirm', { cancelable: true }))) {
            return;
        }

        const isBulk = form.hasAttribute('data-bulk-status-bar');
        const ids = isBulk ? [...new Set((bulkStatusRows.get(form) || Array.from(form.elements))
            .filter(row => row.matches('[data-row-check]') && row.checked && !row.disabled)
            .map(row => row.value))] : [];
        if (isBulk && !ids.length) {
            await Swal.fire({ icon: 'warning', titleText: 'Pilih transaksi terlebih dahulu', text: 'Centang minimal satu transaksi yang ingin diubah statusnya.' });
            return;
        }

        const credentials = needsCredentials ? await confirmTransactionStatus(status, isBulk ? ids.length : 1) : null;
        if (needsCredentials ? !credentials : !await showConfirmModal(action, form.dataset)) {
            return;
        }

        const fields = Object.entries(credentials || {}).map(([name, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.append(input);
            return input;
        });
        // Submit exactly the selection shown in the confirmation, including detached rows.
        const includeSelection = ({ formData }) => {
            formData.delete('ids[]');
            ids.forEach(id => formData.append('ids[]', id));
        };
        if (isBulk) form.addEventListener('formdata', includeSelection);
        try {
            form.dataset.confirmApproved = 'true';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(event.submitter || undefined);
            } else {
                HTMLFormElement.prototype.submit.call(form);
            }
        } finally {
            form.removeEventListener('formdata', includeSelection);
            delete form.dataset.confirmApproved;
            fields.forEach(field => field.remove());
        }
    },
    true
);

window.initTomSelectIn = initTomSelectIn;

function getDataTableTitle(table) {
    const title = table.dataset.datatableTitle;
    if (title) {
        return title;
    }

    return document.querySelector('h1')?.textContent?.trim() || document.title || 'Data';
}

function removePlaceholderRows(table) {
    const columnCount = table.tHead?.rows?.[0]?.cells?.length || 0;
    const rows = Array.from(table.tBodies?.[0]?.rows || []);

    rows.forEach((row) => {
        if (row.cells.length === 1 && row.cells[0].colSpan >= columnCount) {
            row.remove();
        }
    });
}

function hasFormFields(table) {
    return Boolean(table.closest('form'));
}

function actionColumnTargets(table) {
    return Array.from(table.tHead?.rows?.[0]?.cells || [])
        .map((cell, index) => {
            const label = normalizeText(cell.textContent);

            return ['action', 'aksi'].includes(label) ? index : null;
        })
        .filter((index) => index !== null);
}

function buildDataTableOptions(table) {
    const isFormTable = hasFormFields(table);
    const exportTitle = getDataTableTitle(table);
    const blockedColumns = actionColumnTargets(table);
    const exportOptions = blockedColumns.length
        ? {
            columns(index) {
                return !blockedColumns.includes(index);
            },
        }
        : {};

    const options = {
        responsive: true,
        pageLength: Number(table.dataset.pageLength || 10),
        lengthMenu: [10, 25, 50, 100],
        order: [],
        searching: true,
        paging: true,
        info: true,
        columnDefs: blockedColumns.length
            ? [
                {
                    targets: blockedColumns,
                    orderable: false,
                    searchable: false,
                },
            ]
            : [],
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampil _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Belum ada data',
            emptyTable: table.dataset.emptyMessage || 'Belum ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya',
            },
        },
    };

    if (isFormTable) {
        return {
            ...options,
            paging: false,
            info: false,
            ordering: false,
            layout: {
                topStart: null,
                topEnd: 'search',
                bottomStart: null,
                bottomEnd: null,
            },
        };
    }

    return {
        ...options,
        layout: {
            topStart: {
                buttons: [
                    {
                        extend: 'collection',
                        text: 'Download',
                        autoClose: true,
                        className: 'dt-export-collection',
                        buttons: [
                            {
                                extend: 'csvHtml5',
                                text: 'CSV',
                                title: exportTitle,
                                exportOptions,
                            },
                            {
                                extend: 'excelHtml5',
                                text: 'Excel',
                                title: exportTitle,
                                exportOptions: table.hasAttribute('data-stock-report') ? {
                                    ...exportOptions,
                                    format: {
                                        body(_value, _row, _column, cell) {
                                            return cell.dataset.quantity ?? cell.textContent.trim().replace(/\s+/g, ' ');
                                        },
                                    },
                                } : exportOptions,
                            },
                            {
                                extend: 'pdfHtml5',
                                text: 'PDF',
                                title: exportTitle,
                                orientation: 'landscape',
                                pageSize: 'A4',
                                exportOptions,
                            },
                        ],
                    },
                ],
            },
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging',
        },
    };
}

function initDistoqaDataTables(root = document) {
    if (!window.DataTable) {
        return;
    }

    const container = root instanceof Element || root instanceof Document ? root : document;
    const tables = container.querySelectorAll('table:not([data-datatable="false"])');

    tables.forEach((table) => {
        if (table.dataset.datatableReady === '1' || window.DataTable.isDataTable(table)) {
            return;
        }

        removePlaceholderRows(table);
        table.classList.add('distoqa-datatable');
        table.dataset.datatableReady = '1';

        new window.DataTable(table, buildDataTableOptions(table));
    });
}

window.initDistoqaDataTables = initDistoqaDataTables;

function loadDataTablesBundle() {
    return Promise.resolve();
}

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(observeSelects, 0);
    loadDataTablesBundle()
        .then(() => initDistoqaDataTables(document))
        .catch(() => {});
});
