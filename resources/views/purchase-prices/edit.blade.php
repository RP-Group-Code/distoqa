<x-app-layout title="Edit Harga Beli">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Harga Beli</h1>
                        <p class="text-sm text-gray-500">Ubah master harga beli</p>
                    </div>
                    <a href="{{ route('purchase-prices.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Harga Beli</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('purchase-prices.update', $purchasePrice) }}">
                    @csrf
                    @method('PUT')
                    @include('purchase-prices._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Harga Beli</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
