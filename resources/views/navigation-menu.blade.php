@php
    $authUser = Auth::user();
    $currentTeam = $authUser?->currentTeam;
    $hasEnabledTwoFactor = (bool) $authUser?->hasEnabledTwoFactorAuthentication();
    $signedInRole = $authUser?->appRole?->name ?? 'User';
    $signedInUsername = $authUser?->username ?: $authUser?->name;
    $isAdmin = $authUser?->isAdmin() ?? false;
    $isHc = $authUser?->hasAppRole('hc') ?? false;
    $canAccessFinance = $isAdmin || ($authUser?->hasAppRole('finance') ?? false);
    $canAccessOperations = $isAdmin || ($authUser?->hasAppRole('operations') ?? false);
    $canAccessWarehouse = $isAdmin || ($authUser?->hasAppRole('warehouse') ?? false);
    $canAccessLoadAndDelivery = $canAccessOperations || $canAccessWarehouse;
    $canAccessWarehouseMaster = $hasEnabledTwoFactor && Gate::allows('viewAny', App\Models\Warehouse::class);
@endphp

<div>
    <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-black/40 lg:hidden"
        @click="closeSidebarMobile()"></div>

    <aside id="workspace-sidebar"
        class="fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-100 transition-transform duration-200 ease-in-out"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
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
                $humanCapitalMenuActive = request()->routeIs('human-capital.*', 'user-logs.*');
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
                    request()->routeIs('stocks.*') ||
                    request()->routeIs('stock-movements.*') ||
                    request()->routeIs('warehouse-loads.*') ||
                    request()->routeIs('deliveries.*');
                $mobilMenuActive = request()->routeIs('cars.*') || request()->routeIs('car-types.*');
                $pembelianMenuActive =
                    request()->routeIs('purchase-orders.*') ||
                    request()->routeIs('purchase-invoices.*') ||
                    request()->routeIs('purchase-prices.*') ||
                    request()->routeIs('pembelians.*');
                $penjualanMenuActive =
                    request()->routeIs('sales-orders.*') ||
                    request()->routeIs('penjualans.*') ||
                    request()->routeIs('sales-invoices.*') ||
                    request()->routeIs('sales-prices.*');
            @endphp

            <nav x-data="{
                query: '',
                placePopup(event) {
                    const row = event.target.closest('li[data-label]');
                    if (!row || document.documentElement.dataset.sidebar !== 'compact') return;
                    const height = 40 + (row.querySelector('ul')?.offsetHeight || 0);
                    const top = Math.min(row.getBoundingClientRect().top, Math.max(0, window.innerHeight - height));
                    row.style.setProperty('--popup-top', top + 'px');
                },
                normalize(value) {
                    return String(value || '').toLowerCase().trim();
                },
                hasQuery() {
                    return this.normalize(this.query) !== '';
                },
                matches(labels) {
                    const keyword = this.normalize(this.query);
            
                    if (!keyword) {
                        return true;
                    }
            
                    return labels.some((label) => this.normalize(label).includes(keyword));
                },
            }" @mouseover="placePopup($event)" @focusin="placePopup($event)" class="flex-1 space-y-4 overflow-y-auto px-3 py-4">
                <div>
                    <label for="sidebar-menu-search" class="sr-only">Cari menu</label>
                    <div class="relative px-3">
                        <span class="pointer-events-none absolute inset-y-0 left-6 flex items-center text-slate-500">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path stroke-linecap="round" d="m20 20-3.5-3.5"></path>
                            </svg>
                        </span>
                        <input id="sidebar-menu-search" x-model.debounce.150ms="query" type="search"
                            placeholder="Cari menu..."
                            class="w-full rounded-lg border border-slate-700 bg-slate-800 py-2 pl-10 pr-3 text-sm text-white placeholder:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                    </div>
                </div>

                <ul class="space-y-1">
                    @if ($hasEnabledTwoFactor)
                        <li data-label="Dashboard" data-short="Da" x-show="matches(['Dashboard'])">
                            <a href="{{ route('dashboard') }}"
                                class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>Dashboard</span>
                            </a>
                        </li>
                        @php($canImport = (bool) \App\Support\MasterImport\Catalog::available($authUser))
                        <li data-label="Administrasi Log Data" data-short="Ad" x-data="{ open: @js(request()->routeIs('master-imports.*', 'branch-transactions.*')) }"
                            x-show="matches(['Administrasi Log Data','Import Master Data','Transaksi Cabang','Riwayat Import'])"
                            x-effect="if (hasQuery()) open = true">
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-slate-300 hover:bg-slate-800">
                                Administrasi Log Data <span aria-hidden="true" :class="open && 'rotate-180'">⌄</span>
                            </button>
                            <ul x-show="open" class="ms-4 space-y-1 border-l border-slate-700 ps-3">
                                @foreach (['master-imports.index' => 'Import Master Data', 'branch-transactions.index' => 'Transaksi Cabang', 'master-imports.history' => 'Riwayat Import'] as $destination => $label)
                                    @if ($canImport || $destination === 'branch-transactions.index')
                                        <li><a href="{{ route($destination) }}" class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs($destination) || ($destination === 'master-imports.history' && request()->routeIs('master-imports.show')) || ($destination === 'branch-transactions.index' && request()->routeIs('branch-transactions.show')) ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800' }}">{{ $label }}</a></li>
                                    @endif
                                @endforeach
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $isAdmin)
                        <li data-label="Customer &amp; Supplier" data-short="CS" x-data="{ open: {{ $supplierMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Customer & Supplier', 'Supplier', 'Group Customer', 'Customer', 'Salesman'])"
                            x-effect="if (hasQuery()) { open = matches(['Customer & Supplier', 'Supplier', 'Group Customer', 'Customer', 'Salesman']) }">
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
                                <li x-show="matches(['Supplier'])">
                                    <a href="{{ route('suppliers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('suppliers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Supplier</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Group Customer'])">
                                    <a href="{{ route('group-customers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('group-customers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Group Customer</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Customer'])">
                                    <a href="{{ route('customers.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('customers.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Customer</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Salesman'])">
                                    <a href="{{ route('salesmen.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('salesmen.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Salesman</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li data-label="Barang" data-short="Ba" x-data="{ open: {{ $barangMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Barang', 'Data Barang', 'Group Barang', 'Jenis Barang', 'Satuan Barang'])"
                            x-effect="if (hasQuery()) { open = matches(['Barang', 'Data Barang', 'Group Barang', 'Jenis Barang', 'Satuan Barang']) }">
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
                                <li x-show="matches(['Data Barang'])">
                                    <a href="{{ route('items.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('items.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Barang</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Group Barang'])">
                                    <a href="{{ route('item-groups.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('item-groups.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Group Barang</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Jenis Barang'])">
                                    <a href="{{ route('item-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('item-types.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Jenis Barang</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Satuan Barang'])">
                                    <a href="{{ route('units.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('units.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Satuan Barang</span>
                                    </a>
                                </li>

                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessFinance)
                        <li data-label="Pembelian" data-short="Pb" x-data="{ open: {{ $pembelianMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Pembelian', 'Purchase Order', 'Invoice Pembelian', 'Data Pembelian', 'Harga Beli'])"
                            x-effect="if (hasQuery()) { open = matches(['Pembelian', 'Purchase Order', 'Invoice Pembelian', 'Data Pembelian', 'Harga Beli']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $pembelianMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Pembelian</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li x-show="matches(['Purchase Order'])">
                                    <a href="{{ route('purchase-orders.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-orders.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Purchase Order</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Invoice Pembelian'])">
                                    <a href="{{ route('purchase-invoices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-invoices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Invoice Pembelian</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Data Pembelian'])">
                                    <a href="{{ route('pembelians.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('pembelians.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Pembelian</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Harga Beli'])">
                                    <a href="{{ route('purchase-prices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('purchase-prices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Harga Beli</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessOperations)
                        <li data-label="Mobil" data-short="Mo" x-data="{ open: {{ $mobilMenuActive ? 'true' : 'false' }} }" x-show="matches(['Mobil', 'Data Mobil', 'Jenis Mobil'])"
                            x-effect="if (hasQuery()) { open = matches(['Mobil', 'Data Mobil', 'Jenis Mobil']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $mobilMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Mobil</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li x-show="matches(['Data Mobil'])">
                                    <a href="{{ route('cars.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('cars.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Mobil</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Jenis Mobil'])">
                                    <a href="{{ route('car-types.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('car-types.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Jenis Mobil</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && ($canAccessWarehouseMaster || $canAccessLoadAndDelivery))
                        <li data-label="Gudang" data-short="Gu" x-data="{ open: {{ $gudangMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Gudang', 'Master Gudang', 'Good Stok', 'Bad Stok', 'Retur Stock', 'Saldo Stok', 'Stok Kartu', 'Load Gudang Barang', 'Delivery Order'])"
                            x-effect="if (hasQuery()) { open = matches(['Gudang', 'Master Gudang', 'Good Stok', 'Bad Stok', 'Retur Stock', 'Saldo Stok', 'Stok Kartu', 'Load Gudang Barang', 'Delivery Order']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $gudangMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Gudang</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                @if ($canAccessWarehouseMaster)
                                    <li x-show="matches(['Master Gudang'])">
                                        <a href="{{ route('warehouses.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('warehouses.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Master Gudang</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($canAccessOperations)
                                    <li x-show="matches(['Good Stok'])">
                                        <a href="{{ route('good-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('good-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Good Stok</span>
                                        </a>
                                    </li>
                                    <li x-show="matches(['Bad Stok'])">
                                        <a href="{{ route('bad-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('bad-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Bad Stok</span>
                                        </a>
                                    </li>
                                    <li x-show="matches(['Retur Stock'])">
                                        <a href="{{ route('return-stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('return-stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Retur Stock</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($canAccessLoadAndDelivery)
                                    <li x-show="matches(['Saldo Stok'])">
                                        <a href="{{ route('stocks.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('stocks.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Saldo Stok</span>
                                        </a>
                                    </li>
                                    <li x-show="matches(['Stok Kartu'])">
                                        <a href="{{ route('stock-movements.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('stock-movements.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Stok Kartu</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($canAccessLoadAndDelivery)
                                    <li x-show="matches(['Load Gudang Barang'])">
                                        <a href="{{ route('warehouse-loads.index') }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('warehouse-loads.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Load Gudang Barang</span>
                                        </a>
                                    </li>
                                    <li x-show="matches(['Delivery Order'])">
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
                        <li data-label="Penjualan" data-short="Pj" x-data="{ open: {{ $penjualanMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Penjualan', 'Sales Order', 'Sales Invoice', 'Data Penjualan', 'Harga Jual'])"
                            x-effect="if (hasQuery()) { open = matches(['Penjualan', 'Sales Order', 'Sales Invoice', 'Data Penjualan', 'Harga Jual']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $penjualanMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Penjualan</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li x-show="matches(['Sales Order'])">
                                    <a href="{{ route('sales-orders.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-orders.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Sales Order</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Sales Invoice'])">
                                    <a href="{{ route('sales-invoices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-invoices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Sales Invoice</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Data Penjualan'])">
                                    <a href="{{ route('penjualans.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('penjualans.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Data Penjualan</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Harga Jual'])">
                                    <a href="{{ route('sales-prices.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('sales-prices.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Harga Jual</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    @if ($hasEnabledTwoFactor && $canAccessFinance)
                        <li data-label="Finance" data-short="Fi" x-data="{ open: {{ request()->routeIs('penjualans.*') || request()->routeIs('pembelians.*') ? 'true' : 'false' }} }" x-show="matches(['Finance', 'Piutang', 'Hutang'])"
                            x-effect="if (hasQuery()) { open = matches(['Finance', 'Piutang', 'Hutang']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ request()->routeIs('penjualans.*') || request()->routeIs('pembelians.*') ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Finance</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                <li x-show="matches(['Piutang'])">
                                    <a href="{{ route('penjualans.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('penjualans.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Piutang</span>
                                    </a>
                                </li>
                                <li x-show="matches(['Hutang'])">
                                    <a href="{{ route('pembelians.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('pembelians.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Hutang</span>
                                    </a>
                                </li>
                            </ul>

                        </li>
                    @endif
                    @if ($hasEnabledTwoFactor && ($isAdmin || $isHc))
                        <li data-label="Managed Human Capital" data-short="HC" x-data="{ open: {{ $humanCapitalMenuActive ? 'true' : 'false' }} }"
                            x-show="matches(['Managed Human Capital', 'Manage User', 'Teams', 'Manage Pegawai', 'Manage Jabatan', 'E-Branch', 'Cabang', 'Struktur Organisasi', 'Bagan', 'Employment Lifecycle', 'Mutasi Pegawai', 'Rotasi', 'Vertikal', 'Manager Self-Service', 'MSS', 'Surat', 'Cuti/Ijin', 'Resign/PHK', 'Salary Payroll', 'Log User', 'Log Aktivitas User'])"
                            x-effect="if (hasQuery()) { open = matches(['Managed Human Capital', 'Manage User', 'Teams', 'Manage Pegawai', 'Manage Jabatan', 'E-Branch', 'Cabang', 'Struktur Organisasi', 'Bagan', 'Employment Lifecycle', 'Mutasi Pegawai', 'Rotasi', 'Vertikal', 'Manager Self-Service', 'MSS', 'Surat', 'Cuti/Ijin', 'Resign/PHK', 'Salary Payroll', 'Log User', 'Log Aktivitas User']) }">
                            <button type="button" @click="open = !open" :aria-expanded="open"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $humanCapitalMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>Managed Human Capital</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                @foreach (['users' => 'Manage User', 'employees' => 'Manage Pegawai', 'positions' => 'Manage Jabatan', 'branches' => 'E-Branch', 'organization-chart' => 'Struktur Organisasi', 'transfers' => 'Employment Lifecycle'] as $section => $label)
                                    @if (($isAdmin || in_array($section, ['employees', 'transfers'], true)) && ($section !== 'users' || $authUser->isPowerAdmin()))
                                        <li x-show="matches(@js([$label, $section === 'users' ? 'Teams' : ($section === 'branches' ? 'Cabang' : ($section === 'organization-chart' ? 'Bagan' : $label)), $section === 'transfers' ? 'Rotasi' : '', $section === 'transfers' ? 'Vertikal' : '']))">
                                            <a href="{{ route('human-capital.' . $section . '.index') }}"
                                                class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('human-capital.' . $section . '.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">{{ $label }}</a>
                                        </li>
                                    @endif
                                @endforeach
                                <li x-show="matches(['Manager Self-Service', 'MSS'])">
                                    <a href="{{ route('human-capital.profile-changes.index') }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('human-capital.profile-changes.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">Manager Self-Service (MSS)</a>
                                </li>
                                <li x-show="matches(['Surat'])">
                                    <a href="{{ route('human-capital.letters.index') }}" class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('human-capital.letters.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">Surat</a>
                                </li>
                                @foreach (['Cuti/Ijin', 'Resign/PHK', 'Salary Payroll'] as $futureMenu)
                                    <li x-show="matches(@js([$futureMenu]))"><span aria-disabled="true" class="block rounded-lg px-3 py-2 text-sm text-slate-500">{{ $futureMenu }} <span class="text-xs">(segera hadir)</span></span></li>
                                @endforeach
                                @if ($isAdmin)
                                <li x-show="matches(['Log User', 'Log Aktivitas User'])">
                                    <a href="{{ route('user-logs.index') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('user-logs.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">Log Aktivitas User</a>
                                </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <li data-label="Profile" data-short="Pr" x-data="{ open: {{ $profileMenuActive ? 'true' : 'false' }} }" x-show="matches(['Profile', 'Settings', 'Two Factor Setup'])"
                        x-effect="if (hasQuery()) { open = matches(['Profile', 'Settings', 'Two Factor Setup']) }">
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
                            <li x-show="matches(['Settings'])">
                                <a href="{{ route('profile.show') }}"
                                    class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('profile.*') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                    <span>Settings</span>
                                </a>
                            </li>
                            <li x-show="matches(['Two Factor Setup'])">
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
                            $authUser?->isPowerAdmin())
                        <li data-label="Teams Group" data-short="TG" x-data="{ open: {{ $teamsMenuActive ? 'true' : 'false' }} }" x-show="matches(['Teams Group', 'Kelola Grup', 'Buat Grup'])"
                            x-effect="if (hasQuery()) { open = matches(['Teams Group', 'Kelola Grup', 'Buat Grup']) }">
                            <button type="button"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition {{ $teamsMenuActive ? 'bg-indigo-500 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                                @click="open = !open">
                                <span>Teams Group</span>
                                <svg class="size-4 transition-transform" :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <ul x-show="open" x-transition
                                class="mt-1 ms-4 space-y-1 border-l border-slate-700 ps-3">
                                @if ($currentTeam && !$currentTeam->personal_team && Gate::allows('view', $currentTeam))
                                    <li x-show="matches(['Teams Group', 'Kelola Grup'])">
                                        <a href="{{ route('teams.show', $currentTeam->id) }}"
                                            class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('teams.show') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                            <span>Kelola Grup</span>
                                        </a>
                                    </li>
                                @endif
                                <li x-show="matches(['Teams Group', 'Buat Grup'])">
                                    <a href="{{ route('teams.create') }}"
                                        class="flex items-center rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('teams.create') ? 'bg-indigo-500 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                                        <span>Buat Grup</span>
                                    </a>
                                </li>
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
                    <button type="submit" aria-label="Log Out" title="Log Out"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-900 transition hover:bg-white">
                        <span class="logout-full">Log Out</span><span class="logout-short" aria-hidden="true">↪</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>
</div>
