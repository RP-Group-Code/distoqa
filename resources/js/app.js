import './bootstrap';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';
import dataTablesScriptUrl from '../../vendor/DataTables/datatables.js?url';
import '../../vendor/DataTables/datatables.css';

window.Swal = Swal;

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

async function showConfirmModal(action) {
    const modalContent = getModalContent(action);

    if (!window.Swal || typeof window.Swal.fire !== 'function') {
        return window.confirm(`${modalContent.title}\n\n${modalContent.message}`);
    }

    const result = await window.Swal.fire({
        title: modalContent.title,
        text: modalContent.message,
        icon: modalContent.icon,
        showCancelButton: true,
        confirmButtonText: modalContent.confirmLabel,
        cancelButtonText: 'Batal',
        confirmButtonColor: modalContent.confirmButtonColor,
        reverseButtons: true,
        focusCancel: true,
    });

    return Boolean(result.isConfirmed);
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
        if (!action) {
            return;
        }

        event.preventDefault();

        const confirmed = await showConfirmModal(action);
        if (!confirmed) {
            return;
        }

        form.dataset.confirmApproved = 'true';

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit(event.submitter || undefined);
            return;
        }

        HTMLFormElement.prototype.submit.call(form);
    },
    true
);

function initTomSelectIn(root = document) {
    const container = root instanceof Element || root instanceof Document ? root : document;
    const selects = container.querySelectorAll('select.js-tom-select:not([data-tom-ready="1"])');

    selects.forEach((select) => {
        const placeholder = select.dataset.placeholder || 'Pilih data...';
        const enableSearch = select.dataset.search !== 'false';

        const instance = new TomSelect(select, {
            create: false,
            persist: false,
            maxOptions: 500,
            allowEmptyOption: true,
            placeholder,
            searchField: enableSearch ? ['text'] : [],
            closeAfterSelect: true,
            dropdownParent: 'body',
            copyClassesToDropdown: false,
            render: {
                option(data, escape) {
                    return `<div>${escape(data.text || '')}</div>`;
                },
                item(data, escape) {
                    return `<div>${escape(data.text || '')}</div>`;
                },
            },
        });

        select.dataset.tomReady = '1';
        select.tomselect = instance;
    });
}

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
                                exportOptions,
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
    return new Promise((resolve, reject) => {
        if (window.DataTable) {
            resolve();
            return;
        }

        const existing = document.querySelector('script[data-datatable-bundle="1"]');
        if (existing) {
            existing.addEventListener('load', resolve, { once: true });
            existing.addEventListener('error', reject, { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = dataTablesScriptUrl;
        script.async = true;
        script.dataset.datatableBundle = '1';
        script.addEventListener('load', resolve, { once: true });
        script.addEventListener('error', reject, { once: true });
        document.head.appendChild(script);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initTomSelectIn(document);
    loadDataTablesBundle()
        .then(() => initDistoqaDataTables(document))
        .catch(() => {});
});
