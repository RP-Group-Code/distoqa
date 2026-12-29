<x-app-layout title="Log Aktivitas User">
    @php
        $dateTime = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') : '—';
        $runtime = fn ($seconds) => sprintf('%02d:%02d:%02d', intdiv((int) $seconds, 3600), intdiv((int) $seconds % 3600, 60), (int) $seconds % 60);
    @endphp
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
            <h1 class="text-xl font-semibold text-gray-900">Log Aktivitas User</h1>
            <p class="mt-1 text-sm text-gray-500">{{ auth()->user()->officeBranch?->nama }} · Waktu ditampilkan dalam WIB. Klik user untuk melihat riwayat.</p>
            <p class="mt-2 text-xs text-gray-500">Runtime dihitung sejak login sampai logout/timeout, termasuk waktu idle selama sesi berlaku. Beberapa tab pada sesi yang sama dihitung sekali; sesi perangkat berbeda dijumlahkan. Lokasi dan baterai adalah laporan terakhir browser.</p>
            @if (! $ready)
                <p role="status" class="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">Penyimpanan log belum tersedia. Migration log aktivitas perlu diterapkan sebelum pencatatan dapat dimulai.</p>
            @else
                <form method="GET" class="my-5 flex flex-wrap items-center gap-2">
                    <label for="q" class="sr-only">Cari username atau nama</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="Cari username atau nama" class="w-full sm:w-80" />
                    <x-button>Cari</x-button><a href="{{ route('user-logs.index') }}" class="text-sm text-indigo-600">Reset</a>
                </form>
                <p class="mb-2 text-xs text-gray-400">Geser tabel ke kanan untuk melihat seluruh kolom perangkat dan Total Runtime.</p>
                <div class="overflow-x-auto" tabindex="0" aria-label="Tabel log user, dapat digeser ke kanan">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr>
                            @foreach (['User', 'Nama', 'Last Menu / Aksi', 'Last Transaksi', 'Last Action', 'Last Logon', 'Last Logout', 'Last Latitude', 'Last Longitude', 'Last Battery', 'Total Runtime'] as $heading)<th class="whitespace-nowrap px-3 py-3">{{ $heading }}</th>@endforeach
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $user)
                                @php
                                    $transaction = $lastTransactions->get($user->last_transaction_id);
                                    $activity = $lastActivities->get($user->last_activity_id);
                                    $cells = [$user->name, $activity?->document_no ?? 'Belum tercatat', $transaction?->document_no ?? '—', $transaction?->action ?? 'Belum ada transaksi', $dateTime($user->last_logon), $dateTime($user->last_logout), $user->last_latitude ?? 'Tidak tersedia', $user->last_longitude ?? 'Tidak tersedia', $user->last_battery !== null ? $user->last_battery.'%' : 'Tidak tersedia', $runtime($user->runtime_seconds ?? 0)];
                                @endphp
                                <tr>
                                    <td class="px-3 py-3"><a href="{{ route('user-logs.index', ['user' => $user->id]) }}#riwayat-user" class="font-medium text-indigo-600">{{ $user->username ?: '#'.$user->id }}</a><span class="mt-1 block text-xs {{ $user->online ? 'text-emerald-600' : 'text-gray-400' }}">{{ $user->online ? 'Sesi aktif' : 'Tidak aktif' }}</span></td>
                                    @foreach ($cells as $index => $value)
                                        <td class="px-3 py-3 {{ in_array($index, [4, 5, 9], true) ? 'whitespace-nowrap' : '' }}">{{ $value }}
                                            @if ($index === 1 && $activity)<span class="mt-1 block text-xs font-medium text-indigo-600">{{ $activity->action }}</span><span class="block whitespace-nowrap text-xs text-gray-400">{{ $dateTime($activity->occurred_at) }}</span>@endif
                                            @if ($index === 2 && $transaction)<span class="mt-1 block whitespace-nowrap text-xs text-gray-400">{{ $dateTime($transaction->occurred_at) }}</span>@endif
                                            @if ($index === 3 && $transaction?->status)<span class="mt-1 block text-xs text-gray-400">{{ $transaction->status }}</span>@endif
                                            @if ($index === 6 && $user->location_reported_at)<span class="mt-1 block whitespace-nowrap text-xs text-gray-400">{{ $dateTime($user->location_reported_at) }}</span>@endif
                                            @if ($index === 8 && $user->battery_reported_at)<span class="mt-1 block whitespace-nowrap text-xs text-gray-400">{{ $dateTime($user->battery_reported_at) }}</span>@endif
                                            @if ($index === 9)<span class="mt-1 block text-xs text-gray-400">jam:menit:detik</span>@endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="11" class="px-3 py-8 text-center text-gray-500">User tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-5">{{ $users->links() }}</div>
            @endif
        </section>
        @if ($selectedUser)
            <section id="riwayat-user" class="scroll-mt-20 rounded-xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat {{ $selectedUser->username }} — {{ $selectedUser->name }}</h2>
                <p class="mt-1 text-xs text-gray-500">Hanya aksi berhasil yang tercatat. Nama dan nomor dokumen disimpan saat aktivitas terjadi. Riwayat tidak memiliki aksi edit/hapus.</p>
                <div class="mt-5 overflow-x-auto"><table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500"><tr><th class="px-3 py-3">Waktu WIB</th><th class="px-3 py-3">User / Nama</th><th class="px-3 py-3">Action</th><th class="px-3 py-3">Dokumen</th><th class="px-3 py-3">Status</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">@forelse ($history as $entry)<tr><td class="whitespace-nowrap px-3 py-3">{{ $dateTime($entry->occurred_at) }}</td><td class="px-3 py-3">{{ $entry->username }}<span class="block text-xs text-gray-400">{{ $entry->nama }}</span></td><td class="px-3 py-3">{{ $entry->action }}</td><td class="px-3 py-3">{{ $entry->document_no ?? '—' }}</td><td class="px-3 py-3">{{ $entry->status ?: '—' }}</td></tr>@empty<tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">Belum ada riwayat aktivitas.</td></tr>@endforelse</tbody>
                </table></div>
                <div class="mt-5">{{ $history->links() }}</div>
                <h3 class="mt-7 font-semibold text-gray-900">Riwayat Sesi</h3>
                <p class="mt-1 text-xs text-gray-500">Sesi yang sudah berjalan sebelum fitur tersedia dihitung sejak pertama teramati; waktu login sebelumnya tidak ditebak. Timeout adalah batas sesi dari komunikasi terakhir, bukan logout eksplisit.</p>
                <div class="mt-4 overflow-x-auto"><table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500"><tr><th class="px-3 py-3">Mulai Dicatat</th><th class="px-3 py-3">Logon</th><th class="px-3 py-3">Komunikasi Terakhir</th><th class="px-3 py-3">Logout</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Runtime</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">@forelse ($sessions as $session)<tr><td class="whitespace-nowrap px-3 py-3">{{ $dateTime($session->started_at) }}</td><td class="whitespace-nowrap px-3 py-3">{{ $dateTime($session->login_at) }}</td><td class="whitespace-nowrap px-3 py-3">{{ $dateTime($session->last_seen_at) }}</td><td class="whitespace-nowrap px-3 py-3">{{ $dateTime($session->logout_at) }}</td><td class="px-3 py-3">{{ $session->sessionStatus() }}</td><td class="px-3 py-3">{{ $runtime($session->runtimeSeconds()) }}</td></tr>@empty<tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">Belum ada sesi tercatat.</td></tr>@endforelse</tbody>
                </table></div>
                <div class="mt-5">{{ $sessions->links() }}</div>
            </section>
        @endif
    </div>
</x-app-layout>
