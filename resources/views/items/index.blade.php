<x-app-layout title="Data Barang">
    <div class="py-8">
        <div class="mx-auto max-w-[96rem] px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Data Barang</h1>
                        <p class="text-sm text-gray-500">Referensi barang makanan & minuman</p>
                    </div>

                    <a href="{{ route('items.create') }}"
                        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                        Tambah Barang
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Kdbarang</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Nama Barang</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Supplier Barang</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Satuan 1</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Isi 1</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Satuan 2</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Isi 2</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Satuan 3</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Isi 3</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Satuan 4</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Isi 4</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Harga Beli</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Status</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Created At</th>
                                <th
                                    class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Action</th>
                                <th
                                    class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Toggle Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($items as $item)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->Kdbrg ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $item->nama }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->supplier?->nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->satuan1?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->isi1 !== null ? number_format((float) $item->isi1, 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->satuanDua?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->isi2 !== null ? number_format((float) $item->isi2, 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->satuanTiga?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->isi3 !== null ? number_format((float) $item->isi3, 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->satuanEmpat?->kode ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->isi4 !== null ? number_format((float) $item->isi4, 0, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ number_format((float) $item->harga_beli, 2, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item->status === 'active' ? 'Aktif' : 'Non-Aktif' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ optional($item->created_at)->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('items.edit', $item) }}"
                                                class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('items.destroy', $item) }}"
                                                class="js-delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        <form method="POST" action="{{ route('items.toggle-status', $item) }}">
                                            @csrf
                                            <button type="submit" class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $item->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-label="Ubah status barang {{ $item->nama }}">
                                                <span class="inline-block h-4 w-4 rounded-full bg-white transition {{ $item->status === 'active' ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data barang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    timer: 1800,
                    showConfirmButton: false
                });
            @endif
        });
    </script>
@endpush
