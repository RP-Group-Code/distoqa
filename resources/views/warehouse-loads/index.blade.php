<x-app-layout title="Load Barang Gudang">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Load Barang Gudang</h1>
                        <p class="text-sm text-gray-500">Master dokumen load barang gudang</p>
                    </div>
                    <a href="{{ route('warehouse-loads.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Tambah Load Barang Gudang</a>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-700">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">{{ session('error') }}</div>
                @endif

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Doc No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Delivery Order</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Gudang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Mobil</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Dibuat Oleh</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($warehouseLoads as $warehouseLoad)
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $warehouseLoad->doc_no }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouseLoad->delivery_doc_no ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouseLoad->gudang_nama ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouseLoad->mobil_plat_nomor ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ strtoupper($warehouseLoad->status) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouseLoad->created_by_name ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('warehouse-loads.edit', $warehouseLoad->id) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            <form method="POST" action="{{ route('warehouse-loads.destroy', $warehouseLoad->id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data Load Barang Gudang.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
