@props([
    'title' => null,
    'description' => null,
    'image' => null,
])

@php
    $pageTitle = trim((string) ($title ?? ''));
    $pageDescription = trim((string) ($description ?? ''));

    if ($pageTitle === '' && isset($header)) {
        $pageTitle = trim(strip_tags((string) $header));
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta name="transaction-confirm-statuses" content="{{ implode(',', \App\Http\Middleware\ConfirmTransactionStatus::statuses(request())) }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <x-seo-meta :title="$pageTitle ?: null" :description="$pageDescription ?: null" :image="$image" />
    @stack('meta')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Styles -->
    @livewireStyles
    @stack('styles')
    @include('layouts.appearance')
</head>

<body class="font-sans antialiased">
    <x-banner />

    <div class="min-h-screen bg-gray-100" x-data="{
        sidebarOpen: false,
        sidebarDesktopOpen: true,
        init() {
            this.sidebarDesktopOpen = document.documentElement.dataset.sidebar !== 'compact';
        },
        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarDesktopOpen = !this.sidebarDesktopOpen;
                window.distoqaAppearance.save('sidebar', this.sidebarDesktopOpen ? 'expanded' : 'compact');
                return;
            }
    
            this.sidebarOpen = !this.sidebarOpen;
        },
        closeSidebarMobile() {
            if (window.innerWidth < 1024) {
                this.sidebarOpen = false;
            }
        }
    }"
        @resize.window="if (window.innerWidth >= 1024) sidebarOpen = false">
        @livewire('navigation-menu')

        <div class="workspace-content transition-all duration-200">
            <header class="sticky top-0 z-30 border-b border-gray-200 bg-white/95 backdrop-blur">
                <div class="location-navbar-row relative mx-auto flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button"
                            class="inline-flex items-center justify-center rounded-md border border-gray-200 p-2 text-gray-600 hover:bg-gray-50"
                            aria-label="Tampilkan atau ringkas sidebar" aria-controls="workspace-sidebar"
                            :aria-expanded="window.innerWidth >= 1024 ? sidebarDesktopOpen : sidebarOpen" @click="toggleSidebar()">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <p class="text-sm font-semibold text-gray-700">{{ config('app.name', 'DistoQA') }}</p>
                    </div>
                    <div class="location-navbar-anchor">
                        @include('user-logs._telemetry')
                    </div>
                    <x-theme-switch />
                </div>
            </header>

            <!-- Page Heading -->
            @if (isset($header))
                <header class="border-b border-gray-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </div>

    @if ($errors->any() || session('error') || session('success'))
        <script type="module">
            document.addEventListener('DOMContentLoaded', () => {
                const swal = window.Swal;
                if (!swal) return;

                const errors = @js($errors->all());
                const error = @js(session('error'));
                const success = @js(session('success'));
                const toast = swal.mixin({
                    toast: true,
                    position: 'top',
                    showConfirmButton: false,
                    timer: 5000,
                    timerProgressBar: true,
                    showCloseButton: true,
                    didOpen: (element) => {
                        element.addEventListener('mouseenter', swal.stopTimer);
                        element.addEventListener('mouseleave', swal.resumeTimer);
                    },
                });

                if (errors.length) {
                    toast.fire({ icon: 'error', titleText: 'Periksa input', text: errors.join(' · ') });
                } else {
                    toast.fire({ icon: error ? 'error' : 'success', titleText: error || success });
                }
            });
        </script>
    @endif

    @stack('modals')

    @stack('scripts')
    @livewireScripts
</body>

</html>
