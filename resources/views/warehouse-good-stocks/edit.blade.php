<x-app-layout title="Edit Gudang GoodStock">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Gudang GoodStock</h1>
                        <p class="text-sm text-gray-500">Ubah stok barang baik di gudang</p>
                    </div>
                    <a href="{{ route('good-stocks.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Gudang GoodStock</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('good-stocks.update', $goodStock) }}">
                    @csrf
                    @method('PUT')
                    @include('warehouse-good-stocks._form')
                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update GoodStock</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
