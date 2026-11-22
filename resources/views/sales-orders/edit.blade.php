@php($mobile = request()->routeIs('mobile.*'))
<x-app-layout :title="$mobile ? $docNo : 'Edit Sales Order'">
    <div class="{{ $mobile ? 'mobile-form-page' : 'py-8' }}">
        <div class="mx-auto w-full px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                @unless ($mobile)
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h1 class="text-xl font-semibold text-gray-900">Edit Sales Order</h1>
                            <p class="text-sm text-gray-500">Ubah transaksi sales order</p>
                        </div>
                        <a href="{{ route('sales-orders.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Sales Order</a>
                    </div>
                @endunless

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route($mobile ? 'mobile.sales-orders.update' : 'sales-orders.update', $salesOrder) }}">
                    @csrf
                    @method('PUT')
                    @include('sales-orders._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Sales Order</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
