@php
    $locationShared = app(\App\Support\UserActivityRecorder::class)->hasActiveLocation(auth()->user(), request());
    $primarySection = auth()->user()->hasAppRole('salesman') ? 'orders' : 'cars';
    $primaryLabel = auth()->user()->hasAppRole('salesman') ? 'Sales Order' : 'Mobil';
@endphp
<x-app-layout title="Dashboard">
    <section class="mobile-hero">
        <h1 class="mobile-title">Dashboard {{ auth()->user()->hasAppRole('salesman') ? 'Salesman' : 'Driver' }}</h1>
        <p>{{ auth()->user()->name }} · {{ auth()->user()->officeBranch->nama }}</p>
    </section>
    <nav class="mobile-grid" aria-label="Menu kerja">
        <a class="mobile-card{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.listing', $primarySection) }}" @if ($locationShared) href="{{ route('mobile.listing', $primarySection) }}" @else aria-disabled="true" tabindex="-1" @endif><strong>{{ $primaryLabel }}</strong><span aria-hidden="true">→</span></a>
        @foreach (['loads' => 'Load Barang', 'customers' => 'Customer', 'items' => 'Data Barang', 'good-stock' => 'Gudang'] as $section => $label)
            <a class="mobile-card{{ $locationShared ? '' : ' mobile-disabled' }}" data-location-guard data-href="{{ route('mobile.listing', $section) }}" @if ($locationShared) href="{{ route('mobile.listing', $section) }}" @else aria-disabled="true" tabindex="-1" @endif><strong>{{ $label }}</strong><span aria-hidden="true">→</span></a>
        @endforeach
        <a class="mobile-card" href="{{ route('mobile.profile') }}"><strong>Profil Saya</strong><span aria-hidden="true">→</span></a>
    </nav>
</x-app-layout>
