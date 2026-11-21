<x-app-layout title="Data Gudang">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">Data Gudang</h1>
                        <p class="text-sm text-gray-500">Master data gudang</p>
                    </div>

                    @can('create', App\Models\Warehouse::class)
                        <a href="{{ route('warehouses.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">Tambah Gudang</a>
                    @endcan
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
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kode</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Cabang</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Toggle Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($warehouses as $warehouse)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouse->kode }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $warehouse->nama }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouse->assignedBranches()->filter(fn ($branch) => $viewAll || $branch->id === $branchId)->sortBy('nama')->pluck('nama')->implode(', ') ?: '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $warehouse->status === 'active' ? 'Aktif' : 'Non-Aktif' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center gap-2">
                                            @can('update', $warehouse)
                                                <a href="{{ route('warehouses.edit', $warehouse) }}" class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Edit</a>
                                            @endcan
                                            @can('delete', $warehouse)
                                                @php($detachBranch = !$viewAll && $warehouse->assignedBranches()->count() > 1)
                                                <form method="POST" action="{{ route('warehouses.destroy', $warehouse) }}"
                                                    data-confirm-title="{{ $detachBranch ? 'Lepas gudang dari cabang Anda?' : 'Hapus gudang?' }}"
                                                    data-confirm-message="{{ $detachBranch ? 'Gudang tetap tersedia untuk cabang lain yang terdaftar.' : 'Gudang akan dihapus dari Master Gudang.' }}"
                                                    data-confirm-label="{{ $detachBranch ? 'Lepas Cabang' : 'Hapus Gudang' }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 transition hover:bg-rose-100">{{ $detachBranch ? 'Lepas Cabang' : 'Hapus' }}</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right">
                                        @can('update', $warehouse)
                                            <form method="POST" action="{{ route('warehouses.toggle-status', $warehouse) }}">
                                                @csrf
                                                <button type="submit" class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $warehouse->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}" aria-label="Ubah status gudang {{ $warehouse->nama }}">
                                                    <span class="inline-block h-4 w-4 rounded-full bg-white transition {{ $warehouse->status === 'active' ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">Belum ada data gudang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
