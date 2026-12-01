<x-app-layout title="Dashboard">
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @php
            $formatMoney = fn ($amount) => 'Rp '.number_format($amount, 2, ',', '.');
            $formatCardMoney = fn ($amount) => $amount >= 1e9 ? 'Rp '.number_format($amount / 1e9, 2, ',', '.').' M' : ($amount >= 1e6 ? 'Rp '.number_format($amount / 1e6, 2, ',', '.').' jt' : $formatMoney($amount));
            $period = ['period' => $selectedPeriod];
            $tabs = ['aktivitas' => 'Aktivitas Transaksi'];
            if (isset($analytics['cards']['piutang'])) {
                $tabs += ['piutang' => 'Piutang', 'hutang' => 'Hutang'];
            }
        @endphp
        <section class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">Business Overview</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-900">Dashboard Analytics</h1>
                <p class="mt-1 text-sm text-gray-500">{{ auth()->user()->officeBranch?->nama }} · Ringkasan sesuai akses akun</p>
            </div>
            <div class="rounded-full border border-gray-200 bg-white px-3 py-2 text-xs text-gray-500">
                <span class="mr-1 inline-block size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                Diperbarui {{ now()->format('d M Y, H:i') }} ({{ config('app.timezone') }})
            </div>
        </section>
        <section class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5" aria-label="Filter periode dashboard">
            <x-validation-errors class="mb-4" />
            <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap gap-2" aria-label="Pilih periode analytics">
                <input type="hidden" name="tab" value="{{ $tab }}" />
                @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}" />@endif
                @if ($selectedType)<input type="hidden" name="jenis" value="{{ $selectedType }}" />@endif
                @foreach ($periodPresets as $key => $preset)
                    <button type="submit" name="period" value="{{ $key }}" aria-pressed="{{ $selectedPeriod === $key ? 'true' : 'false' }}" title="{{ $preset['description'] }}"
                        class="rounded-lg border px-4 py-2 text-sm font-semibold transition {{ $selectedPeriod === $key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-200 bg-white text-gray-500 hover:border-indigo-300 hover:text-indigo-600' }}">{{ $preset['label'] }}</button>
                @endforeach
            </form>
            <p class="mt-3 text-sm font-medium text-gray-700">{{ $periodPresets[$selectedPeriod]['description'] }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }} · Pembanding {{ $previousStart->format('d M Y') }} – {{ $previousEnd->format('d M Y') }}</p>
            <p class="mt-2 text-xs text-gray-400">Berdasarkan tanggal input dokumen. Saldo piutang/hutang menunjukkan kondisi saat ini, semua periode.</p>
        </section>

        @if ($analytics['cards'] !== [])
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan kinerja">
                @foreach ($analytics['cards'] as $key => $card)
                    @php
                        $change = $card['previous'] !== null && $card['previous'] > 0 ? ($card['amount'] - $card['previous']) / $card['previous'] * 100 : null;
                        $cardUrl = $card['route'] ? route($card['route']) : route('dashboard', $period + ['tab' => $key]).'#data-transaksi';
                    @endphp
                    <a href="{{ $cardUrl }}" class="group flex min-w-0 flex-col rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-medium text-gray-500">{{ $card['label'] }}</h2>
                            <span class="rounded-lg p-2" style="background-color: {{ $card['color'] }}15; color: {{ $card['color'] }}" aria-hidden="true">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16M7 15v-4m5 4V5m5 10V8" /></svg>
                            </span>
                        </div>
                        <p class="mt-4 break-words text-xl font-semibold tracking-tight text-gray-900 sm:text-2xl" title="{{ $card['money'] ? $formatMoney($card['amount']) : $card['amount'].' dokumen' }}" aria-label="{{ $card['label'].': '.($card['money'] ? $formatMoney($card['amount']) : $card['amount'].' dokumen') }}">
                            {{ $card['money'] ? $formatCardMoney($card['amount']) : number_format($card['amount'], 0, ',', '.') }}
                        </p>
                        <p class="mt-2 text-xs text-gray-500">{{ number_format($card['count'], 0, ',', '.') }} {{ in_array($key, ['piutang', 'hutang'], true) ? 'tagihan terbuka' : 'dokumen' }}</p>
                        <div class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-500">
                            @if ($change !== null)
                                <span class="font-semibold text-gray-700">{{ $change > 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}%</span> vs periode sebelumnya
                            @elseif ($card['previous'] !== null)
                                Belum ada nilai pembanding
                            @else
                                Tagihan dikurangi pembayaran
                            @endif
                        </div>
                        <p class="mt-2 text-xs text-gray-400">{{ $card['note'] }}</p>
                    </a>
                @endforeach
            </section>
            @include('dashboard._charts')
        @else
            <section class="rounded-xl border border-gray-100 bg-white p-6 text-sm text-gray-500 shadow-sm">Belum ada modul transaksi yang dapat ditampilkan untuk akun ini.</section>
        @endif

        <section id="data-transaksi" class="scroll-mt-20 rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Data Transaksi</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ number_format($total, 0, ',', '.') }} transaksi sesuai akses akun pada periode terpilih.</p>
                </div>
                @if ($types !== [])<a href="{{ route('branch-transactions.index') }}" class="text-sm font-medium text-indigo-600">Lihat Transaksi Cabang ↗</a>@endif
            </div>
            <nav class="mb-5 flex gap-2 overflow-x-auto border-b border-gray-100" aria-label="Tabel dashboard">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('dashboard', $period + ['tab' => $key]) }}#data-transaksi" @if ($tab === $key) aria-current="page" @endif class="whitespace-nowrap border-b-2 px-4 py-3 text-sm font-medium {{ $tab === $key ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-900' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('dashboard') }}#data-transaksi" class="mb-5 flex flex-wrap items-center gap-2">
                <input type="hidden" name="period" value="{{ $selectedPeriod }}" />
                <input type="hidden" name="tab" value="{{ $tab }}" />
                <label for="q" class="sr-only">Cari dokumen atau nama</label>
                <x-input id="q" name="q" type="search" :value="$search" maxlength="100" :placeholder="$tab === 'aktivitas' ? 'Cari dokumen atau penginput' : 'Cari nama atau nomor invoice'" class="w-full sm:w-72" />
                @if ($tab === 'aktivitas')
                    <label for="jenis" class="sr-only">Jenis transaksi</label>
                    <select id="jenis" name="jenis" class="w-full rounded-md border-gray-300 text-sm sm:w-56">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $key => $type)<option value="{{ $key }}" @selected($selectedType === $key)>{{ $type[0] }}</option>@endforeach
                    </select>
                @endif
                <x-button>Cari</x-button>
                <a href="{{ route('dashboard', $period + ['tab' => $tab]) }}#data-transaksi" class="text-sm text-gray-500">Reset</a>
            </form>
            @if ($tab === 'aktivitas')
                @include('branch-transactions._table')
                @if ($activity instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="mt-5">{{ $activity->links() }}</div>@endif
            @else
                <p class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Saldo tagihan terbuka saat ini, semua periode. Bersumber dari {{ $tab === 'piutang' ? 'piutang customer' : 'hutang supplier' }} yang sudah tercatat; invoice tanpa pencatatan saldo belum termasuk.</p>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">{{ $tab === 'piutang' ? 'Customer' : 'Supplier' }}</th><th class="px-4 py-3">Invoice</th><th class="px-4 py-3 text-right">Tagihan</th><th class="px-4 py-3 text-right">Dibayar</th><th class="px-4 py-3 text-right">Sisa Saldo</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($balances ?? [] as $balance)
                                <tr><td class="px-4 py-3 font-medium text-gray-900">{{ $balance->nama }}</td><td class="px-4 py-3 text-gray-500">{{ $balance->doc_no ?? 'Tanpa referensi invoice' }}</td><td class="whitespace-nowrap px-4 py-3 text-right">{{ $formatMoney($balance->amount) }}</td><td class="whitespace-nowrap px-4 py-3 text-right text-gray-500">{{ $formatMoney($balance->paid_amount) }}</td><td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-900">{{ $formatMoney($balance->balance) }}</td></tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">Tidak ada saldo {{ $tab }} terbuka yang sesuai pencarian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($balances)<div class="mt-5">{{ $balances->links() }}</div>@endif
            @endif
        </section>
    </div>
</x-app-layout>
