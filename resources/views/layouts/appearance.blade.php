<script>
    (() => {
        const root = document.documentElement;
        const prefix = 'distoqa.appearance.' + @js(auth()->id()) + '.';
        function save(key, value) {
            root.dataset[key] = value;
            try { localStorage.setItem(prefix + key, value); } catch {}
        }
        for (const [key, fallback] of [['theme', 'light'], ['sidebar', 'expanded']]) {
            root.dataset[key] = fallback;
            try { root.dataset[key] = localStorage.getItem(prefix + key) || fallback; } catch {}
        }
        window.distoqaAppearance = { save };
        document.addEventListener('click', event => {
            if (event.target.closest('[data-toggle-theme]')) {
                save('theme', root.dataset.theme === 'dark' ? 'light' : 'dark');
            }
        });
    })();
</script>
<style>
    .header-tools { display: flex; align-items: center; gap: .5rem; flex: none; }
    .theme-switch, .profile-avatar { display: grid; place-items: center; width: 2.375rem; height: 2.375rem; border-radius: 50%; }
    .theme-switch { border: 1px solid #94a3b866; }
    .theme-switch:hover { background: #94a3b829; }
    .profile-avatar { position: relative; overflow: hidden; background: #4338ca; color: white; font-size: .875rem; font-weight: 600; }
    .profile-avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .header-tools :focus-visible { outline: 2px solid #818cf8; outline-offset: 2px; }
    .theme-switch .to-light, [data-theme=dark] .theme-switch .to-dark { display: none; }
    [data-theme=dark] .theme-switch .to-light { display: inline; }
    @media screen {
        html[data-theme=dark] { color-scheme: dark; background: #111827; color: #e5e7eb; }
        [data-theme=dark] :is(.bg-gray-100,.mobile-app) { background-color: #111827; color: #e5e7eb; }
        [data-theme=dark] :is(.bg-white,.bg-white\/95,.mobile-top,.mobile-card,.mobile-bottom,.mobile-button:not(.mobile-primary),.dt-button-collection,.swal2-popup) { background-color: #1e293b; color: #e2e8f0; }
        [data-theme=dark] :is(.bg-gray-50,.bg-slate-50,.hover\:bg-gray-50:hover,.hover\:bg-gray-100:hover) { background-color: #273449; }
        [data-theme=dark] :is(.text-gray-900,.text-gray-800,.text-gray-700,.text-slate-900,.dt-container) { color: #e2e8f0; }
        [data-theme=dark] :is(.text-gray-600,.text-gray-500,.mobile-muted,.mobile-order-caption) { color: #b8c5d7; }
        [data-theme=dark] :is(.bg-emerald-50,.bg-emerald-100,.bg-green-50,.bg-green-100,.mobile-notice) { background-color: #163c35; color: #b9f5df; border-color: #397b68; }
        [data-theme=dark] :is(.bg-rose-50,.bg-rose-100,.bg-red-50,.bg-red-100,.mobile-notice-error) { background-color: #512b30; color: #ffd6d6; border-color: #a85a64; }
        [data-theme=dark] :is(.bg-amber-50,.bg-amber-100,.bg-yellow-50,.bg-yellow-100) { background-color: #493815; color: #fde68a; border-color: #9a7a32; }
        [data-theme=dark] :is(.bg-indigo-50,.bg-indigo-100) { background-color: #303862; color: #e0e7ff; border-color: #6875b1; }
        [data-theme=dark] :is(.hover\:bg-indigo-50:hover,.hover\:bg-indigo-100:hover) { background-color: #414d80; }
        [data-theme=dark] :is(.text-emerald-600,.text-emerald-700,.text-green-600,.text-green-700) { color: #b9f5df; }
        [data-theme=dark] :is(.text-rose-600,.text-rose-700,.text-rose-900,.text-red-600,.text-red-700) { color: #ffd6d6; }
        [data-theme=dark] :is(.text-amber-700,.text-amber-800,.text-yellow-700,.text-yellow-800) { color: #fde68a; }
        [data-theme=dark] :is(.text-indigo-600,.text-indigo-700,.text-indigo-800) { color: #e0e7ff; }
        [data-theme=dark] :is(.swal2-popup .swal2-title,.swal2-popup .swal2-html-container) { color: #e2e8f0; }
        html[data-theme=dark] #user-device-sharing [data-open-location] { background: #273449; color: #e0e7ff; border-color: #6875b1; }
        html[data-theme=dark] #user-device-sharing [data-location-popup] { background: #1e293b; color: #e2e8f0; border-color: #536278; }
        [data-theme=dark] :is(.border-gray-100,.border-gray-200,.border-gray-300,.mobile-card,.mobile-top,.mobile-bottom),
        [data-theme=dark] :is(.divide-gray-100,.divide-gray-200) > * + * { border-color: #405067; }
        [data-theme=dark] :is(input:not([type=checkbox]):not([type=radio]),textarea,select,.ts-control,.ts-dropdown,.ts-control input,.dt-input) { background-color: #182231; color: #edf2f7; border-color: #536278; }
        [data-theme=dark] .ts-wrapper.single.input-active .ts-control { background: #182231; color: #edf2f7; border-color: #536278; }
        [data-theme=dark] .ts-control > input::placeholder { color: #b8c5d7; opacity: 1; }
        [data-theme=dark] .ts-dropdown .optgroup-header { background: #273449; color: #edf2f7; }
        [data-theme=dark] .ts-dropdown .active { background-color: #344764; color: white; }
        [data-theme=dark] :is(.dt-container .dt-button,.dt-container .dt-paging-button) { background: #273449 !important; color: #e2e8f0 !important; border-color: #536278 !important; }
    }
</style>
<style>
    .logout-short { display: none; }
    @media (min-width: 1024px) {
        .workspace-content { padding-left: 18rem; }
        #workspace-sidebar { transform: none; }
        [data-sidebar=compact] .workspace-content { padding-left: 3.5rem; }
        [data-sidebar=compact] #workspace-sidebar { width: 3.5rem; }
        [data-sidebar=compact] #workspace-sidebar > div > :first-child { padding: .5rem; justify-content: center; }
        [data-sidebar=compact] #workspace-sidebar > div > :first-child a span,
        [data-sidebar=compact] #workspace-sidebar > div > :last-child p,
        [data-sidebar=compact] #workspace-sidebar .logout-full,
        [data-sidebar=compact] #workspace-sidebar nav > div:first-child { display: none; }
        [data-sidebar=compact] #workspace-sidebar .logout-short { display: inline; }
        [data-sidebar=compact] #workspace-sidebar > div > :last-child { padding: .4rem; }
        [data-sidebar=compact] #workspace-sidebar form { margin: 0; }
        [data-sidebar=compact] #workspace-sidebar nav { padding-inline: 0; }
        [data-sidebar=compact] #workspace-sidebar li[data-label] > :is(a,button) {
            width: 100%; min-height: 2.5rem; justify-content: center; padding: .5rem; font-size: 0;
        }
        [data-sidebar=compact] #workspace-sidebar li[data-label] > button svg,
        [data-sidebar=compact] #workspace-sidebar li[data-label] > button [aria-hidden] { display: none; }
        [data-sidebar=compact] #workspace-sidebar li[data-label]::before {
            content: attr(data-short); display: grid; place-items: center; height: 2.5rem;
            margin-bottom: -2.5rem; position: relative; pointer-events: none; font-size: .85rem; font-weight: 700;
        }
        [data-sidebar=compact] #workspace-sidebar li[data-label] > ul { display: none !important; }
        [data-sidebar=compact] #workspace-sidebar li[data-label]:is(:hover,:focus-within)::after,
        [data-sidebar=compact] #workspace-sidebar li[data-label]:is(:hover,:focus-within) > ul {
            position: fixed; left: 3.5rem; width: 14rem; margin: 0; background: #1e293b;
            color: #f1f5f9; box-shadow: 4px 6px 16px #0f172a33;
        }
        [data-sidebar=compact] #workspace-sidebar li[data-label]:is(:hover,:focus-within)::after {
            content: attr(data-label); top: var(--popup-top, 4rem); height: 2.5rem;
            padding: .6rem .9rem; border-radius: 0 .5rem .5rem 0; font-weight: 600; font-size: .875rem;
        }
        [data-sidebar=compact] #workspace-sidebar li[data-label]:is(:hover,:focus-within) > ul {
            display: block !important; top: calc(var(--popup-top, 4rem) + 2.5rem); padding: .4rem;
            max-height: min(17rem, calc(100vh - 3.5rem)); overflow-y: auto; border-radius: 0 0 .5rem .5rem;
        }
    }
</style>
