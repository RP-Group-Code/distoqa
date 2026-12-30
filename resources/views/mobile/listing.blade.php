@php
    $locationShared = app(\App\Support\UserActivityRecorder::class)->hasActiveLocation(auth()->user(), request());
@endphp
<x-app-layout :title="$title">
    <div class="mobile-head">
        <h1 class="mobile-title">{{ $title }}</h1>
        @if ($section === 'orders')
            <a class="mobile-button mobile-primary{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.sales-orders.create') }}" @if ($locationShared) href="{{ route('mobile.sales-orders.create') }}" @else aria-disabled="true" tabindex="-1" @endif>Tambah Order</a>
        @elseif ($section === 'customers' && $isSalesman)
            <a class="mobile-button mobile-primary{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.customers.create') }}" @if ($locationShared) href="{{ route('mobile.customers.create') }}" @else aria-disabled="true" tabindex="-1" @endif>Tambah Customer</a>
        @endif
    </div>

    @if (isset($stockTabs[$section]))
        <nav class="mobile-tabs" aria-label="Kategori stok">
            @foreach ($stockTabs as $tab => $label)
                <a class="mobile-button" href="{{ route('mobile.listing', $tab) }}" @if ($tab === $section) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    <form class="mobile-search" method="GET">
        <input type="search" name="q" value="{{ $search }}" maxlength="100" aria-label="Cari {{ $title }}" placeholder="Cari {{ $title }}">
        <button type="submit" class="mobile-button">Cari</button>
    </form>

    <div class="mobile-list">
        @forelse ($records as $record)
            <article class="mobile-card">
                @switch($section)
                    @case('orders')
                        <div class="mobile-card-row">
                            <h2>{{ $record->doc_no }}</h2>
                            <span class="mobile-chip">{{ \Illuminate\Support\Str::headline($record->status) }}</span>
                        </div>
                        <p class="mobile-muted">{{ $record->customer?->nama }} · {{ $record->details_count }} baris barang</p>
                        @unless (\App\Support\TransactionEditLock::isLocked($record->status))
                            <div class="mobile-actions">
                                <a class="mobile-button{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.sales-orders.edit', $record) }}" @if ($locationShared) href="{{ route('mobile.sales-orders.edit', $record) }}" @else aria-disabled="true" tabindex="-1" @endif>Edit</a>
                                <form method="POST" action="{{ route('mobile.sales-orders.destroy', $record) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="mobile-button mobile-danger{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard @if (!$locationShared) disabled aria-disabled="true" @endif>Hapus</button>
                                </form>
                            </div>
                        @endunless
                        @break
                    @case('customers')
                        <h2>{{ $record->nama }}</h2>
                        <p class="mobile-muted">{{ $record->kode }}{{ $record->alamat ? ' · '.$record->alamat : '' }}</p>
                        @if ($record->kontak)
                            <p class="mobile-muted">{{ $record->kontak }}</p>
                        @endif
                        @break
                    @case('items')
                        <h2>{{ $record->nama }}</h2>
                        <p class="mobile-muted">{{ $record->Kdbrg ?: $record->sku }}{{ $record->satuan1 ? ' · '.$record->satuan1->nama : '' }}</p>
                        @break
                    @case('cars')
                        <h2>{{ $record->plat_nomor }}</h2>
                        <p class="mobile-muted">{{ collect([$record->nama, $record->carType?->nama])->filter()->implode(' · ') }}</p>
                        @break
                    @case('loads')
                        <div class="mobile-card-row">
                            <h2>{{ $record->doc_no }}</h2>
                            <span class="mobile-chip">{{ \Illuminate\Support\Str::headline($record->status) }}</span>
                        </div>
                        <p class="mobile-muted">{{ collect([$record->sourceDeliveries()->map(fn ($do) => $do->doc_no.' · '.$do->salesOrder?->customer?->nama)->implode(', '), $record->warehouse?->nama, $record->car?->plat_nomor])->filter()->implode(' · ') }}</p>
                        @if ($record->details->isNotEmpty())
                            <details>
                                <summary>Barang dimuat ({{ $record->details->count() }})</summary>
                                <ul>
                                    @foreach ($record->details as $detail)
                                        <li>
                                            <span>{{ $detail->item?->nama ?? 'Barang #'.$detail->barang_id }} @if ($record->sourceDeliveries()->count() > 1) · {{ $record->sourceDeliveries()->firstWhere('id', $detail->delivery_head_id)?->doc_no }} @endif</span>
                                            <strong>{{ rtrim(rtrim(number_format($detail->qty, 2, ',', '.'), '0'), ',') }} {{ $detail->item?->satuan1?->nama }}</strong>
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                        @break
                    @default
                        <div class="mobile-card-row">
                            <h2>{{ $record->item?->nama ?? 'Barang #'.$record->barang_id }}</h2>
                            <span class="mobile-chip">{{ rtrim(rtrim(number_format($record->qty, 2, ',', '.'), '0'), ',') }} {{ $record->item?->satuan1?->nama }}</span>
                        </div>
                        <p class="mobile-muted">{{ $record->warehouse?->nama }}</p>
                @endswitch
            </article>
        @empty
            <p class="mobile-card">Belum ada data.</p>
        @endforelse
    </div>

    @if ($records->hasPages())
        <nav class="mobile-actions mobile-pager" aria-label="Halaman data">
            @if ($records->previousPageUrl())
                <a class="mobile-button" href="{{ $records->previousPageUrl() }}">Sebelumnya</a>
            @endif
            <span class="mobile-muted">{{ $records->currentPage() }} / {{ $records->lastPage() }}</span>
            @if ($records->nextPageUrl())
                <a class="mobile-button" href="{{ $records->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @endif
</x-app-layout>
