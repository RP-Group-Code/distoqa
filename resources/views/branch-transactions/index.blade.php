<x-app-layout title="Transaksi Cabang">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold text-gray-900">Transaksi Cabang</h1>
            <p class="mt-1 text-sm text-gray-500">{{ auth()->user()->officeBranch?->nama }}</p>
            <form method="GET" class="my-4 flex flex-wrap gap-2">
                <label for="jenis" class="sr-only">Jenis transaksi</label>
                <select id="jenis" name="jenis" class="w-full rounded-md border-gray-300 sm:w-72">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $key => $type)
                        <option value="{{ $key }}" @selected($selectedType === $key)>{{ $type[0] }}</option>
                    @endforeach
                </select>
                <x-button>Filter</x-button>
            </form>
            @include('branch-transactions._table')
            <div class="mt-4">{{ $activity->links() }}</div>
        </section>
    </div>
</x-app-layout>
