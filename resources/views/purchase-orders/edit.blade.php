<x-app-layout title="Edit Purchase Order">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Purchase Order</h1>
                        <p class="text-sm text-gray-500">Ubah transaksi purchase order</p>
                    </div>
                    <a href="{{ route('purchase-orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Purchase Order</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('purchase-orders.update', $purchaseOrder) }}">
                    @csrf
                    @method('PUT')
                    @include('purchase-orders._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Purchase Order</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
