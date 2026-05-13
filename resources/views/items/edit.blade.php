<x-app-layout title="Edit Barang">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Edit Barang</h1>
                        <p class="text-sm text-gray-500">Ubah data barang dan lihat detail lengkap</p>
                    </div>
                    <a href="{{ route('items.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Data Barang</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form id="itemEditForm" method="POST" action="{{ route('items.update', $item) }}">
                    @csrf
                    @method('PUT')

                    @include('items._form', ['item' => $item])

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">
                            Update Barang
                        </x-button>
                    </div>
                </form>

                <div class="mt-8 rounded-lg border border-gray-200 bg-gray-50 p-4">
                    <h2 class="text-sm font-semibold text-gray-800">Semua Data Barang (Read Only)</h2>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Field</th>
                                    <th class="px-3 py-2 text-left font-semibold text-gray-600">Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($item->getAttributes() as $field => $value)
                                    <tr>
                                        <td class="px-3 py-2 font-medium text-gray-700">{{ $field }}</td>
                                        <td class="px-3 py-2 text-gray-600">{{ $value === null || $value === '' ? '-' : $value }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('itemEditForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const form = this;

            Swal.fire({
                title: 'Update barang?',
                text: 'Perubahan data akan disimpan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, update',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
@endpush
