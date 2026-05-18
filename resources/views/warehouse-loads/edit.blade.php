<x-app-layout title="Edit Load Barang Gudang">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Load Barang Gudang</h1>
                        <p class="text-sm text-gray-500">Ubah dokumen load barang per gudang</p>
                    </div>
                    <a href="{{ route('warehouse-loads.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Load Barang Gudang</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form method="POST" action="{{ route('warehouse-loads.update', $warehouseLoad) }}">
                    @csrf
                    @method('PUT')
                    @include('warehouse-loads._form')
                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">Update Load Barang Gudang</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
