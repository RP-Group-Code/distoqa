<x-app-layout title="Tambah Supplier">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Tambah Supplier</h1>
                        <p class="text-sm text-gray-500">Input master data supplier</p>
                    </div>
                    <a href="{{ route('suppliers.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Data Supplier</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('suppliers.store') }}">
                    @csrf
                    @include('suppliers._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Simpan Supplier</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
