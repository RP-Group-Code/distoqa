@props(['title' => null])
@php
    $fieldUser = auth()->user();
    $salesman = $fieldUser->hasAppRole('salesman');
    $primary = $salesman ? 'orders' : 'cars';
    $section = request()->route('section');
    $locationShared = app(\App\Support\UserActivityRecorder::class)->hasActiveLocation($fieldUser, request());
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} · DistoQA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .mobile-app { margin: 0; background: #f1f5f7; color: #132729; font: 16px/1.5 system-ui, sans-serif; }
        .mobile-wrap { width: min(100%, 58rem); margin-inline: auto; padding-inline: 1rem; }
        .mobile-top { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid #dce7e8; }
        .mobile-top .mobile-wrap, .mobile-head, .mobile-actions, .mobile-card-row { display: flex; align-items: center; gap: .65rem; }
        .mobile-top .mobile-wrap, .mobile-head, .mobile-card-row { justify-content: space-between; }
        .mobile-top .mobile-wrap { min-height: 3.75rem; }
        .mobile-brand { font-size: 1.15rem; font-weight: 800; letter-spacing: -.04em; }
        .mobile-account { margin-left: auto; min-width: 0; text-align: right; font-size: .75rem; overflow-wrap: anywhere; }
        .mobile-role, .mobile-chip { padding: .25rem .62rem; border-radius: 999px; background: #e3f2ee; color: #145b50; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .mobile-content { padding-block: 1.25rem calc(5.75rem + env(safe-area-inset-bottom)); }
        .mobile-hero { padding: 1.4rem; border-radius: 1.1rem; background: #133f3b; color: white; }
        .mobile-hero p { color: #c3e6de; font-size: .9rem; margin-top: .35rem; }
        .mobile-title { font-size: clamp(1.4rem, 5vw, 2.1rem); font-weight: 750; letter-spacing: -.045em; line-height: 1.2; }
        .mobile-muted { color: #4c6365; font-size: .875rem; overflow-wrap: anywhere; }
        .mobile-grid, .mobile-list { display: grid; gap: .75rem; margin-top: 1rem; }
        .mobile-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr)); }
        .mobile-card { background: #fff; border: 1px solid #dce7e8; border-radius: .9rem; padding: .9rem 1rem; min-width: 0; }
        .mobile-grid .mobile-card { display: flex; align-items: center; justify-content: space-between; min-height: 4.5rem; }
        .mobile-grid .mobile-card:hover { border-color: #288579; }
        .mobile-card h2, .mobile-card h3, .mobile-grid strong { font-size: 1rem; font-weight: 700; overflow-wrap: anywhere; }
        .mobile-head, .mobile-card-row { flex-wrap: wrap; }
        .mobile-actions { flex-wrap: wrap; }
        .mobile-card .mobile-actions { margin-top: .65rem; }
        .mobile-button { display: inline-flex; align-items: center; justify-content: center; padding: .45rem .8rem; min-height: 2.7rem; border-radius: .55rem; border: 1px solid #d3e4e2; background: white; font-size: .875rem; font-weight: 650; }
        .mobile-primary { background: #17675d; color: white; border-color: #17675d; }
        .mobile-danger { color: #9b292d; }
        .mobile-search { display: flex; gap: .5rem; margin-top: .85rem; }
        .mobile-search input { min-width: 0; flex: 1; padding: .55rem .75rem; border: 1px solid #c5d7d6; border-radius: .55rem; background: #fff; }
        .mobile-tabs { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .75rem; }
        .mobile-tabs [aria-current="page"] { background: #17675d; border-color: #17675d; color: white; }
        .mobile-card details { margin-top: .65rem; padding-top: .55rem; border-top: 1px solid #e4ebeb; font-size: .875rem; }
        .mobile-card summary { cursor: pointer; font-weight: 650; }
        .mobile-card details ul { margin-top: .5rem; }
        .mobile-card details li { display: flex; justify-content: space-between; gap: 1rem; padding: .3rem 0; }
        .mobile-profile dl > div { padding: .58rem 0; border-bottom: 1px solid #e4ebeb; }
        .mobile-profile dd { overflow-wrap: anywhere; }
        .mobile-profile form, .mobile-pager { margin-top: 1rem; }
        .mobile-order-summary { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: .6rem; margin-bottom: 1rem; padding-bottom: .75rem; border-bottom: 1px solid #dce7e8; }
        .mobile-order-summary h1 { font-size: .875rem; font-weight: 700; overflow-wrap: anywhere; }
        .mobile-order-caption { font-size: .75rem; color: #4c6365; }
        .mobile-notice { margin-bottom: .85rem; padding: .75rem; border-radius: .65rem; background: #e0f1ed; }
        .mobile-notice-error { color: #912c30; background: #fbe8e8; }
        .mobile-location-alert { margin-bottom: .85rem; padding: .75rem .9rem; border-radius: .65rem; border: 1px solid #f0c36d; background: #fff8e6; color: #7a4f01; font-size: .875rem; }
        .mobile-location-alert[hidden] { display: none; }
        [data-theme=dark] .mobile-location-alert { background: #3b2f10; border-color: #7a5c14; color: #fde68a; }
        .mobile-disabled, [data-location-guard][aria-disabled="true"], [data-location-guard]:disabled { opacity: .5; pointer-events: none; cursor: not-allowed; }
        .mobile-bottom { position: fixed; z-index: 20; left: 0; right: 0; bottom: 0; background: #fff; border-top: 1px solid #dce7e8; padding-bottom: env(safe-area-inset-bottom); }
        .mobile-bottom .mobile-wrap { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .2rem; }
        .mobile-bottom a { min-height: 3.3rem; display: grid; place-items: center; padding: .3rem; font-size: .78rem; text-align: center; font-weight: 650; border-top: 3px solid transparent; }
        .mobile-bottom [aria-current="page"] { border-top-color: #17675d; color: #125a52; background: #eff9f7; }
        .mobile-app :focus-visible { outline: 2px solid #17675d; outline-offset: 2px; }
        @media (max-width: 740px) {
            .mobile-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .mobile-form-page > div { padding: 0; }
            .mobile-form-page > div > div { padding: 1rem; }
            .mobile-form-page input:not([type=hidden]), .mobile-form-page textarea, .mobile-form-page select { font-size: 16px; }
            .mobile-order-details table, .mobile-order-details tbody { display: block; }
            .mobile-order-details thead { display: none; }
            .mobile-order-details tr { display: grid; grid-template-columns: minmax(0, 1.5fr) repeat(2, minmax(0, 1fr)); padding: .6rem; }
            .mobile-order-details td { padding: .4rem; min-width: 0; }
            .mobile-order-details td:first-child, .mobile-order-details td:last-child { grid-column: 1 / -1; }
            .mobile-order-details td[data-mobile-label]::before { content: attr(data-mobile-label); display: block; margin-bottom: .25rem; font-size: .75rem; color: #4c6365; }
        }
    </style>
    @stack('styles')
    @include('layouts.appearance')
</head>
<body class="mobile-app" data-location-required-app data-location-shared="{{ $locationShared ? 'true' : 'false' }}">
    <header class="mobile-top">
        <div class="mobile-wrap">
            <a class="mobile-brand{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.dashboard') }}" @if ($locationShared) href="{{ route('mobile.dashboard') }}" @else aria-disabled="true" tabindex="-1" @endif>DistoQA</a>
            <div class="mobile-account">
                <span class="mobile-role">{{ $salesman ? 'Salesman' : 'Driver' }}</span>
                <p><strong>{{ $fieldUser->name }}</strong> – User {{ $fieldUser->username }} – NIP {{ $fieldUser->employee?->nip ?? 'belum terdaftar' }}</p>
            </div>
            <x-theme-switch />
        </div>
    </header>
    <main class="mobile-wrap mobile-content">
        @if (session('success'))
            <p class="mobile-notice" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="mobile-notice mobile-notice-error" role="alert">{{ session('error') }}</p>
        @endif
        @if (request()->routeIs('mobile.sales-orders.*') && $errors->any())
            <ul class="mobile-notice mobile-notice-error" role="alert">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        @include('user-logs._telemetry')
        <p class="mobile-location-alert" data-location-banner role="alert" @if ($locationShared) hidden @endif>
            Menu dan input data dinonaktifkan sampai lokasi perangkat dibagikan. Klik <strong>Bagikan lokasi</strong> di atas dan izinkan akses lokasi pada browser Anda.
        </p>
        {{ $slot }}
    </main>
    <nav class="mobile-bottom" aria-label="Navigasi utama">
        <div class="mobile-wrap">
            <a class="{{ $locationShared ? '' : 'mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.dashboard') }}" @if ($locationShared) href="{{ route('mobile.dashboard') }}" @else aria-disabled="true" tabindex="-1" @endif @if (request()->routeIs('mobile.dashboard')) aria-current="page" @endif>Dashboard</a>
            <a class="{{ $locationShared ? '' : 'mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.listing', $primary) }}" @if ($locationShared) href="{{ route('mobile.listing', $primary) }}" @else aria-disabled="true" tabindex="-1" @endif @if ($section === $primary || request()->routeIs('mobile.sales-orders.*')) aria-current="page" @endif>{{ $salesman ? 'Sales Order' : 'Mobil' }}</a>
            <a class="{{ $locationShared ? '' : 'mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.listing', 'loads') }}" @if ($locationShared) href="{{ route('mobile.listing', 'loads') }}" @else aria-disabled="true" tabindex="-1" @endif @if ($section === 'loads') aria-current="page" @endif>Load Barang</a>
            <a href="{{ route('mobile.profile') }}" @if (request()->routeIs('mobile.profile')) aria-current="page" @endif>Profil</a>
        </div>
    </nav>
    <script>
        (() => {
            const setLocationAccess = (enabled) => {
                document.body.dataset.locationShared = enabled ? 'true' : 'false';
                const banner = document.querySelector('[data-location-banner]');
                if (banner) banner.hidden = enabled;
                document.querySelectorAll('[data-location-guard]').forEach((el) => {
                    el.classList.toggle('mobile-disabled', !enabled);
                    if (el.tagName === 'A') {
                        if (enabled) {
                            const target = el.getAttribute('data-href');
                            if (target) el.setAttribute('href', target);
                            el.removeAttribute('aria-disabled');
                            el.removeAttribute('tabindex');
                        } else {
                            if (!el.hasAttribute('data-href') && el.hasAttribute('href')) {
                                el.setAttribute('data-href', el.getAttribute('href'));
                            }
                            el.removeAttribute('href');
                            el.setAttribute('aria-disabled', 'true');
                            el.setAttribute('tabindex', '-1');
                        }
                    } else if ('disabled' in el) {
                        el.disabled = !enabled;
                        if (enabled) el.removeAttribute('aria-disabled');
                        else el.setAttribute('aria-disabled', 'true');
                    }
                });
            };
            window.addEventListener('distoqa:location-sharing', (event) => {
                setLocationAccess(Boolean(event.detail?.enabled));
            });
            document.addEventListener('click', (event) => {
                const guarded = event.target.closest?.('[data-location-guard]');
                if (guarded && (guarded.getAttribute('aria-disabled') === 'true' || guarded.disabled)) {
                    event.preventDefault();
                    event.stopPropagation();
                }
            }, true);
        })();
    </script>
    @stack('scripts')
</body>
</html>
