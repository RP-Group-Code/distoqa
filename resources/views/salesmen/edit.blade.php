<x-app-layout title="Edit Salesman">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Salesman</h1>
                        <p class="text-sm text-gray-500">Ubah master data salesman</p>
                    </div>
                    <a href="{{ route('salesmen.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Salesman</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('salesmen.update', $salesman) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('salesmen._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Salesman</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
