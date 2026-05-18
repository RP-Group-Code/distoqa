import './bootstrap';
import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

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

document.addEventListener('DOMContentLoaded', () => {
    initTomSelectIn(document);
});
