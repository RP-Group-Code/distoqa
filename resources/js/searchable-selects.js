import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

let ready = false;

class SearchableSelect extends TomSelect {
    updateOriginalInput({ silent } = {}) {
        // Alpine and Livewire own the option nodes and their order.
        if (this.input.multiple) {
            for (const option of this.input.options) {
                option.selected = this.items.includes(option.value);
            }
        } else {
            this.input.value = this.items[0] ?? '';
        }

        if (this.isSetup && !silent) {
            this.trigger('change', this.getValue());
        }
    }

    destroy() {
        // The library resets the original markup on teardown. Keep the current DOM for morphing.
        const options = [...this.input.childNodes];
        const selected = [...this.input.selectedOptions];
        super.destroy();
        this.input.replaceChildren(...options);
        this.input.selectedIndex = -1;
        selected.forEach((option) => { option.selected = true; });
    }
}

function selectsIn(root) {
    if (root instanceof HTMLSelectElement) return [root];
    return root.querySelectorAll?.('select') ?? [];
}

function syncWithForm(select, control) {
    const events = new AbortController();
    const syncValue = () => {
        if (select.tomselect !== control) return;

        const values = [...select.selectedOptions].map((option) => option.value)
            .filter((value) => value !== '' || control.settings.allowEmptyOption);
        if (values.length !== control.items.length || values.some((value, index) => value !== control.items[index])) {
            control.setValue(values, true);
        }
    };
    const observer = new MutationObserver(() => {
        control.clearOptions(() => false);
        control.clearOptionGroups();
        control.isRequired = select.required;
        control.sync();
        control.refreshState();
        if (control.isOpen) control.refreshOptions(false);
        observer.takeRecords();
    });
    observer.observe(select, {
        subtree: true,
        childList: true,
        characterData: true,
        attributeFilter: ['disabled', 'required', 'label', 'value', 'selected'],
    });
    select.addEventListener('change', syncValue, { signal: events.signal });
    select.form?.addEventListener('reset', () => setTimeout(syncValue, 0), { signal: events.signal });

    const alpine = window.Alpine;
    const model = select.getAttribute('x-model');
    const readModel = alpine && model && alpine.evaluateLater(select, model);
    const effect = readModel && alpine.effect(() => readModel(() => queueMicrotask(syncValue)));

    control.on('destroy', () => {
        observer.disconnect();
        events.abort();
        if (effect) alpine.release(effect);
    });
}

export function initTomSelectIn(root = document) {
    for (const select of selectsIn(root)) {
        // SweetAlert2 renders a hidden select even for alerts that have no input.
        if (select.closest('.swal2-container')) continue;

        const legacy = select.classList.contains('js-tom-select');
        if (select.tomselect || (!ready && !legacy) || select.dataset.search === 'false') continue;

        const labels = [...select.labels];
        const Control = legacy ? TomSelect : SearchableSelect;
        const control = new Control(select, {
            maxOptions: 500,
            allowEmptyOption: legacy || (!select.required && !select.multiple && !select.hasAttribute(':required')),
            placeholder: select.dataset.placeholder || select.querySelector('option[value=""]')?.textContent.trim() || 'Cari pilihan…',
            closeAfterSelect: !select.multiple,
            dropdownParent: 'body',
            render: {
                no_results: () => '<div class="no-results">Pilihan tidak ditemukan</div>',
            },
        });
        control.on('destroy', () => {
            for (const label of labels) {
                if (label.htmlFor === control.focus_node.id) label.htmlFor = select.id;
            }
        });

        if (!legacy) syncWithForm(select, control);
    }
}

document.addEventListener('livewire:init', () => {
    // Let Livewire update the real selects without Tom Select's generated controls.
    window.Livewire.hook('morph', ({ el }) => {
        for (const select of selectsIn(el)) select.tomselect?.destroy();
    });
    window.Livewire.hook('morphed', ({ el }) => queueMicrotask(() => initTomSelectIn(el)));
});

export function observeSelects() {
    ready = true;
    initTomSelectIn();

    new MutationObserver((mutations) => {
        for (const { addedNodes, removedNodes } of mutations) {
            for (const node of removedNodes) {
                for (const select of selectsIn(node)) {
                    if (!select.isConnected) select.tomselect?.destroy();
                }
            }
            for (const node of addedNodes) {
                if (node.isConnected) initTomSelectIn(node);
            }
        }
    }).observe(document.body, { childList: true, subtree: true });
}
