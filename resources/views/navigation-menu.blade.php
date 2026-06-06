@php
    $authUser = Auth::user();
    $currentTeam = $authUser?->currentTeam;
    $hasEnabledTwoFactor = (bool) $authUser?->hasEnabledTwoFactorAuthentication();
    $signedInRole = $authUser?->appRole?->name ?? 'User';
    $signedInUsername = $authUser?->username ?: $authUser?->name;
    $isAdmin = $authUser?->isAdmin() ?? false;
    $canAccessFinance = $isAdmin || ($authUser?->hasAppRole('finance') ?? false);
    $canAccessOperations = $isAdmin || ($authUser?->hasAppRole('operations') ?? false);
    $canAccessWarehouse = $isAdmin || ($authUser?->hasAppRole('warehouse') ?? false);
    $canAccessLoadAndDelivery = $canAccessOperations || $canAccessWarehouse;
@endphp

<div>
    <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-black/40 lg:hidden"
        @click="closeSidebarMobile()"></div>

    <aside
        class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-100 transition-transform duration-200 ease-in-out"
        :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarDesktopOpen ? 'lg:translate-x-0' :
            'lg:-translate-x-full'
        ]">
        <div class="flex h-full flex-col">
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <a href="{{ $hasEnabledTwoFactor ? route('dashboard') : route('twofactor.setup') }}"
                    class="inline-flex items-center gap-3">
                    <x-application-mark class="block h-9 w-auto" />
                    <span class="text-sm font-semibold text-white">{{ config('app.name', 'DistoQA') }}</span>
                </a>

                <button type="button"
                    class="rounded-md p-2 text-slate-300 hover:bg-slate-800 hover:text-white lg:hidden"
                    @click="closeSidebarMobile()">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            @php
                $profileMenuActive =
                    request()->routeIs('profile.*') || request()->routeIs('twofactor.setup', 'twofactor.setup.*');
                $teamsMenuActive = request()->routeIs('teams.show') || request()->routeIs('teams.create');
                $barangMenuActive =
                    request()->routeIs('items.*') ||
                    request()->routeIs('item-groups.*') ||
                    request()->routeIs('item-types.*') ||
                    request()->routeIs('units.*');
                $supplierMenuActive =
                    request()->routeIs('suppliers.*') ||
                    request()->routeIs('group-customers.*') ||
                    request()->routeIs('customers.*') ||
                    request()->routeIs('salesmen.*');
                $gudangMenuActive =
                    request()->routeIs('warehouses.*') ||
                    request()->routeIs('good-stocks.*') ||
                    request()->routeIs('bad-stocks.*') ||
                    request()->routeIs('return-stocks.*') ||
                    request()->routeIs('warehouse-loads.*') ||
                    request()->routeIs('deliveries.*');
                $mobilMenuActive = request()->routeIs('cars.*') || request()->routeIs('car-types.*');
                $pembelianMenuActive =
                    request()->routeIs('purchase-orders.*') ||
                    request()->routeIs('purchase-invoices.*') ||
                    request()->routeIs('purchase-prices.*');
                $penjualanMenuActive =
                    request()->routeIs('sales-orders.*') ||
                    request()->routeIs('penjualans.*') ||
                    request()->routeIs('sales-invoices.*') ||
                    request()->routeIs('sales-prices.*');
            @endphp

            <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-4">
                <div>
                    <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Main Menu</p>
                </div>

                <ul class="space-y-1">
                    @if ($hasEnabledTwoFactor)
                        <li>
                            <a href="{{ route('dashboard') }}"
                                class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>Dashboard</span>
                            </a>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $isAdmin)
                        <li x-data="{ open: {{ $supplierMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $supplierMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Customer & Supplier</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('suppliers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('suppliers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Supplier</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('group-customers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('group-customers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Group Customer</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('customers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('customers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Customer</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('salesmen.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('salesmen.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Salesman</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li x-data="{ open: {{ $barangMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $barangMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Barang</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('items.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('items.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Barang</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('item-groups.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('item-groups.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Group Barang</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('item-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('item-types.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Jenis Barang</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('units.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('units.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Satuan Barang</span>
                                    </a>
                                </li>

                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessFinance)
                        <li x-data="{ open: {{ $pembelianMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $pembelianMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Pembelian</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('purchase-orders.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-orders.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Purchase Order</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('purchase-invoices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-invoices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Invoice Pembelian</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('purchase-prices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-prices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Harga Beli</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessOperations)
                        <li x-data="{ open: {{ $mobilMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $mobilMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Mobil</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('cars.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('cars.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Mobil</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('car-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('car-types.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Jenis Mobil</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && ($canAccessOperations || $canAccessLoadAndDelivery))
                        <li x-data="{ open: {{ $gudangMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $gudangMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Gudang</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                @if ($canAccessOperations)
                                    <li>
                                        <a href="{{ route('warehouses.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('warehouses.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Master Gudang</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('good-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('good-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Good Stok</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('bad-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('bad-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Bad Stok</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('return-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('return-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Retur Stock</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($canAccessLoadAndDelivery)
                                    <li>
                                        <a href="{{ route('warehouse-loads.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('warehouse-loads.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Load Gudang Barang</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('deliveries.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('deliveries.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Delivery Order</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessFinance)
                        <li x-data="{ open: {{ $penjualanMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $penjualanMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Penjualan</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('sales-orders.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-orders.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Sales Order</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('sales-invoices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-invoices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Sales Invoice</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('penjualans.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('penjualans.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Penjualan</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('sales-prices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-prices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Harga Jual</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif
                    <li x-data="{ open: {{ $profileMenuActive ? 'true' : 'false' }} }">
                        <button type="button"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $profileMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                            @click="open = !open">
                            <span>Profile</span>
                            <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                            <li>
                                <a href="{{ route('profile.show') }}"
                                    class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                    <span>Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('twofactor.setup') }}" target="_blank" rel="noopener noreferrer"
                                    class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('twofactor.setup', 'twofactor.setup.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                    <span>Two Factor Setup</span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    @if (
                        $hasEnabledTwoFactor &&
                            Laravel\Jetstream\Jetstream::hasTeamFeatures() &&
                            $currentTeam &&
                            $authUser?->isPowerAdmin())
                        <li x-data="{ open: {{ $teamsMenuActive ? 'true' : 'false' }} }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $teamsMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Teams</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li>
                                    <a href="{{ route('teams.show', $currentTeam->id) }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('teams.show') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Settings</span>
                                    </a>
                                </li>
                                @if ($authUser?->isPowerAdmin())
                                    <li>
                                        <a href="{{ route('teams.create') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('teams.create') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Create Teams</span>
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    @if (!$hasEnabledTwoFactor)
                        <li>
                            <div
                                class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-xs text-amber-200">
                                Two Factor masih belum aktif. Silakan selesaikan setup OTP.
                            </div>
                        </li>
                    @endif
                </ul>
            </nav>

            <div class="border-t border-slate-800 p-4">
                <p class="text-xs font-medium text-slate-400">Signed in as</p>
                <p class="mt-1 text-sm font-semibold text-white">{{ $signedInUsername }} - {{ $signedInRole }}</p>
                <p class="text-xs text-slate-400">{{ $authUser?->email }}</p>

                <form method="POST" action="{{ route('logout') }}" class="mt-4">
                    @csrf
                    <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-900 transition hover:bg-white">
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
