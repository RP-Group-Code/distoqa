<x-app-layout title="Dashboard">
    <section class="mobile-hero">
        <h1 class="mobile-title">Dashboard {{ auth()->user()->hasAppRole('salesman') ? 'Salesman' : 'Driver' }}</h1>
        <p>{{ auth()->user()->name }} · {{ auth()->user()->officeBranch->nama }}</p>
    </section>
    <nav class="mobile-grid" aria-label="Menu kerja">
        @if (auth()->user()->hasAppRole('salesman'))
            <a class="mobile-card" href="{{ route('mobile.listing', 'orders') }}"><strong>Sales Order</strong><span aria-hidden="true">→</span></a>
        @else
            <a class="mobile-card" href="{{ route('mobile.listing', 'cars') }}"><strong>Mobil</strong><span aria-hidden="true">→</span></a>
        @endif
        @foreach (['loads' => 'Load Barang', 'customers' => 'Customer', 'items' => 'Data Barang', 'good-stock' => 'Gudang'] as $section => $label)
            <a class="mobile-card" href="{{ route('mobile.listing', $section) }}"><strong>{{ $label }}</strong><span aria-hidden="true">→</span></a>
        @endforeach
        <a class="mobile-card" href="{{ route('mobile.profile') }}"><strong>Profil Saya</strong><span aria-hidden="true">→</span></a>
    </nav>
</x-app-layout>
