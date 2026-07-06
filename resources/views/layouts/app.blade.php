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
    </head>
    <body class="font-sans antialiased">
        <x-banner />

        <div
            class="min-h-screen bg-gray-100"
            x-data="{
                sidebarOpen: false,
                sidebarDesktopOpen: true,
                init() {
                    this.sidebarDesktopOpen = localStorage.getItem('sidebarDesktopOpen') !== 'false';
                },
                toggleSidebar() {
                    if (window.innerWidth >= 1024) {
                        this.sidebarDesktopOpen = !this.sidebarDesktopOpen;
                        localStorage.setItem('sidebarDesktopOpen', this.sidebarDesktopOpen ? 'true' : 'false');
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
            @resize.window="if (window.innerWidth >= 1024) sidebarOpen = false"
        >
            @livewire('navigation-menu')

            <div class="transition-all duration-200" :class="sidebarDesktopOpen ? 'lg:pl-72' : 'lg:pl-0'">
                <header class="sticky top-0 z-30 border-b border-gray-200 bg-white/95 backdrop-blur">
                    <div class="mx-auto flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                class="inline-flex items-center justify-center rounded-md border border-gray-200 p-2 text-gray-600 hover:bg-gray-50"
                                @click="toggleSidebar()"
                            >
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>

                            <p class="text-sm font-semibold text-gray-700">{{ config('app.name', 'DistoQA') }}</p>
                        </div>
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

        <script type="module">
            document.addEventListener('DOMContentLoaded', () => {
                if (window.Swal) {
                    const Toast = window.Swal.mixin({
                        toast: true,
                        position: 'top',
                        showConfirmButton: false,
                        timer: 5000,
                        timerProgressBar: true,
                        showCloseButton: true,
                        didOpen: (toast) => {
                            toast.addEventListener('mouseenter', window.Swal.stopTimer)
                            toast.addEventListener('mouseleave', window.Swal.resumeTimer)
                        }
                    });

                    @if (session('success'))
                        Toast.fire({
                            icon: 'success',
                            title: {!! json_encode(session('success')) !!}
                        });
                    @endif

                    @if (session('error'))
                        Toast.fire({
                            icon: 'error',
                            title: {!! json_encode(session('error')) !!}
                        });
                    @endif

                    @if ($errors->any())
                        Toast.fire({
                            icon: 'error',
                            title: 'Terdapat Kesalahan',
                            html: `<ul style="text-align: left; margin: 0; padding-left: 15px; font-size: 0.9em; list-style-type: disc;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>`
                        });
                    @endif
                }
            });
        </script>

        @stack('modals')

        @stack('scripts')
        @livewireScripts
    </body>
</html>
