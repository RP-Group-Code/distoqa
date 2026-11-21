<x-app-layout title="Dashboard">
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold text-gray-900">Dashboard</h1>
            <p class="mt-1 text-sm text-gray-500">{{ auth()->user()->officeBranch?->nama }}</p>
            <p class="mt-4 text-sm text-gray-600"><span class="text-2xl font-semibold text-gray-900">{{ $total }}</span> transaksi sesuai akses akun</p>
        </section>
        <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-gray-900">Aktivitas Transaksi Terbaru</h2>
                <a href="{{ route('branch-transactions.index') }}" class="text-sm font-medium text-indigo-600">Lihat Transaksi Cabang</a>
            </div>
            @include('branch-transactions._table')
        </section>
    </div>
</x-app-layout>
