<x-app-layout title="Tambah Harga Jual">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Tambah Harga Jual</h1>
                        <p class="text-sm text-gray-500">Input master harga jual</p>
                    </div>
                    <a href="{{ route('sales-prices.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Harga Jual</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('sales-prices.store') }}">
                    @csrf
                    @include('sales-prices._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Simpan Harga Jual</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
