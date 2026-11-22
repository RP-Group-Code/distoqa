<x-app-layout title="Tambah Customer">
    @php($mobile = request()->routeIs('mobile.*'))
    <div class="{{ $mobile ? 'mobile-form-page' : 'py-8' }}">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Tambah Customer</h1>
                        @unless ($mobile)
                            <p class="text-sm text-gray-500">Input master data customer</p>
                        @endunless
                    </div>
                    <a href="{{ $mobile ? route('mobile.listing', 'customers') : route('customers.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">{{ $mobile ? 'Kembali' : 'Kembali ke Customer' }}</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route($mobile ? 'mobile.customers.store' : 'customers.store') }}" enctype="multipart/form-data">
                    @csrf
                    @include('customers._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Simpan Customer</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
