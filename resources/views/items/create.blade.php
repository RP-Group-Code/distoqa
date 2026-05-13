<x-app-layout title="Tambah Barang">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Tambah Barang</h1>
                        <p class="text-sm text-gray-500">Input data barang baru</p>
                    </div>
                    <a href="{{ route('items.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">Kembali ke Data Barang</a>
                </div>

                <x-validation-errors class="mb-4" />

                <form id="itemCreateForm" method="POST" action="{{ route('items.store') }}">
                    @csrf

                    @include('items._form')

                    <div class="mt-6 flex justify-end">
                        <x-button type="submit">
                            Simpan Barang
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById('itemCreateForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const form = this;

            Swal.fire({
                title: 'Tambah barang?',
                text: 'Pastikan data barang sudah benar.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, simpan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
@endpush
