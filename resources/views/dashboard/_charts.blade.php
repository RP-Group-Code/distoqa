@php
    $trend = $analytics['trend'];
    $hasSales = isset($analytics['cards']['sales']);
    $hasPurchases = isset($analytics['cards']['purchases']);
    $rawMax = max(1, ...array_column($trend, 'sales'), ...array_column($trend, 'purchases'));
    $magnitude = pow(10, floor(log10($rawMax)));
    $chartMax = ceil($rawMax / $magnitude) * $magnitude;
    $compactAmount = fn ($value) => $value >= 1e9 ? number_format($value / 1e9, 1, ',', '.').' M' : ($value >= 1e6 ? number_format($value / 1e6, 1, ',', '.').' jt' : ($value >= 1000 ? number_format($value / 1000, 1, ',', '.').' rb' : number_format($value, 0, ',', '.')));
    $point = fn ($index, $amount) => [count($trend) > 1 ? 80 + $index * 860 / (count($trend) - 1) : 510, 270 - $amount / $chartMax * 230];
    $compositionTotal = array_sum(array_column($analytics['composition'], 'count'));
    $segments = [];
    $offset = 0;
    foreach ($analytics['composition'] as $slice) {
        $nextOffset = $offset + ($compositionTotal > 0 ? $slice['count'] / $compositionTotal * 100 : 0);
        $segments[] = $slice['color'].' '.$offset.'% '.$nextOffset.'%';
        $offset = $nextOffset;
    }
@endphp
<section class="grid grid-cols-1 gap-6 xl:grid-cols-3" aria-label="Grafik analytics">
    @if ($hasSales || $hasPurchases)
        <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-4 shadow-sm sm:p-6 xl:col-span-2"
            x-data="{ sales: true, purchases: true }">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-lg font-semibold text-gray-900">Tren Penjualan & Pembelian</h2><p class="mt-1 text-xs text-gray-500">Total dokumen post · {{ $analytics['monthly'] ? 'per bulan' : 'per hari' }} · Rupiah</p></div>
                <div class="flex flex-wrap gap-3 text-xs">
                    @foreach (['sales' => ['Penjualan', '#10b981', $hasSales], 'purchases' => ['Pembelian', '#6366f1', $hasPurchases]] as $series => [$label, $color, $visible])
                        @if ($visible)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-100 px-2 py-2">
                                <input type="checkbox" x-model="{{ $series }}" checked class="rounded border-gray-300" style="color: {{ $color }}" />
                                <span>{{ $label }}</span>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>
            @if ($rawMax === 1 && array_sum(array_column($trend, 'sales')) + array_sum(array_column($trend, 'purchases')) == 0)
                <p class="mb-3 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-500">Belum ada nilai penjualan/pembelian post pada periode ini. Grafik menampilkan nilai nol.</p>
            @endif
            <div class="overflow-x-auto">
                <svg viewBox="0 0 980 320" class="min-w-[560px] w-full" role="img" aria-labelledby="dashboard-trend-title dashboard-trend-desc">
                    <title id="dashboard-trend-title">Grafik garis penjualan dan pembelian</title>
                    <desc id="dashboard-trend-desc">Nilai transaksi berstatus post pada periode terpilih. Arahkan ke titik untuk melihat nilai; data lengkap tersedia di bawah grafik.</desc>
                    <defs>
                        <linearGradient id="dashboard-sales-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#10b981" stop-opacity="0.14" /><stop offset="100%" stop-color="#10b981" stop-opacity="0" /></linearGradient>
                    </defs>
                    @for ($tick = 0; $tick <= 4; $tick++)
                        @php
                            $y = 270 - $tick / 4 * 230;
                        @endphp
                        <line x1="80" y1="{{ $y }}" x2="940" y2="{{ $y }}" stroke="#f1f5f9" stroke-width="1" />
                        <text x="65" y="{{ $y + 4 }}" text-anchor="end" fill="#94a3b8" font-size="11">{{ $compactAmount($chartMax * $tick / 4) }}</text>
                    @endfor
                    @foreach (['sales' => ['Penjualan', '#10b981', $hasSales], 'purchases' => ['Pembelian', '#6366f1', $hasPurchases]] as $series => [$label, $color, $visible])
                        @if ($visible)
                            @php
                                $points = [];
                                foreach ($trend as $index => $row) {
                                    [$x, $y] = $point($index, $row[$series]);
                                    $points[] = number_format($x, 2, '.', '').','.number_format($y, 2, '.', '');
                                }
                            @endphp
                            <g x-show="{{ $series }}">
                                @if ($series === 'sales' && count($trend) > 1)<polygon points="80,270 {{ implode(' ', $points) }} 940,270" fill="url(#dashboard-sales-fill)" />@endif
                                <polyline points="{{ implode(' ', $points) }}" fill="none" stroke="{{ $color }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                @foreach ($trend as $index => $row)
                                    @php
                                        [$x, $y] = $point($index, $row[$series]);
                                    @endphp
                                    <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="white" stroke="{{ $color }}" stroke-width="2"><title>{{ $row['label'] }} · {{ $label }}: {{ $formatMoney($row[$series]) }}</title></circle>
                                @endforeach
                            </g>
                        @endif
                    @endforeach
                    @foreach ($trend as $index => $row)
                        @if ($index === 0 || $index === count($trend) - 1 || $index % max(1, (int) ceil(count($trend) / 6)) === 0)
                            @php
                                [$x] = $point($index, 0);
                            @endphp
                            <text x="{{ $x }}" y="300" text-anchor="middle" fill="#94a3b8" font-size="11">{{ $row['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </div>
            <details class="mt-4 border-t border-gray-100 pt-4 text-xs text-gray-500">
                <summary class="cursor-pointer font-medium text-indigo-600">Lihat data grafik</summary>
                <div class="mt-3 max-h-64 overflow-auto">
                    <table data-datatable="false" class="min-w-full text-left"><thead><tr><th class="p-2">{{ $analytics['monthly'] ? 'Bulan' : 'Tanggal' }}</th>@if ($hasSales)<th class="p-2 text-right">Penjualan</th>@endif @if ($hasPurchases)<th class="p-2 text-right">Pembelian</th>@endif</tr></thead>
                        <tbody>@foreach ($trend as $row)<tr class="border-t border-gray-100"><td class="p-2">{{ $row['label'] }}</td>@if ($hasSales)<td class="whitespace-nowrap p-2 text-right">{{ $formatMoney($row['sales']) }}</td>@endif @if ($hasPurchases)<td class="whitespace-nowrap p-2 text-right">{{ $formatMoney($row['purchases']) }}</td>@endif</tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        </div>
    @endif
    <div class="min-w-0 rounded-xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6 {{ $hasSales || $hasPurchases ? '' : 'xl:col-span-3' }}">
        <h2 class="text-lg font-semibold text-gray-900">Komposisi Dokumen</h2>
        <p class="mt-1 text-xs text-gray-500">Jumlah dokumen selesai pada periode terpilih</p>
        <div class="mx-auto my-7 flex size-44 items-center justify-center rounded-full" style="background: {{ $compositionTotal > 0 ? 'conic-gradient('.implode(', ', $segments).')' : '#f1f5f9' }}" role="img" aria-label="Pie chart komposisi: {{ collect($analytics['composition'])->map(fn ($slice) => $slice['label'].' '.$slice['count'].' dokumen')->implode(', ') }}">
            <div class="flex size-32 flex-col items-center justify-center rounded-full bg-white"><span class="text-3xl font-semibold text-gray-900">{{ number_format($compositionTotal, 0, ',', '.') }}</span><span class="mt-1 text-xs text-gray-500">dokumen</span></div>
        </div>
        <ul class="space-y-3">
            @foreach ($analytics['composition'] as $slice)
                <li class="flex items-center justify-between gap-3 text-sm"><span class="flex items-center gap-2 text-gray-500"><span class="size-2.5 rounded-full" style="background: {{ $slice['color'] }}" aria-hidden="true"></span>{{ $slice['label'] }}</span><span class="font-semibold text-gray-900">{{ $slice['count'] }} <span class="ml-1 text-xs font-normal text-gray-400">{{ $compositionTotal > 0 ? number_format($slice['count'] / $compositionTotal * 100, 1, ',', '.') : '0' }}%</span></span></li>
            @endforeach
        </ul>
        <p class="mt-5 text-xs leading-relaxed text-gray-400">Penjualan & pembelian: post. Load: loaded / post. Setiap jenis dokumen dihitung sendiri, termasuk jika berasal dari rangkaian transaksi yang sama.</p>
        @if ($compositionTotal === 0)<p class="mt-3 text-xs text-gray-500">Belum ada dokumen selesai pada periode ini.</p>@endif
    </div>
    @if ($analytics['loadStatuses'] !== [])
        <div class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6 xl:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="font-semibold text-gray-900">Status Load Barang</h2><span class="text-xs text-gray-500">Semua status pada periode terpilih</span></div>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($analytics['loadStatuses'] as $status)
                    <div class="flex items-center gap-3 rounded-lg border border-gray-100 px-4 py-3"><span class="text-sm text-gray-500">{{ ucwords(str_replace('_', ' ', $status['label'])) }}</span><span class="rounded-md bg-sky-50 px-2 py-1 text-sm font-semibold text-sky-700">{{ $status['count'] }}</span></div>
                @endforeach
            </div>
        </div>
    @endif
</section>
