<x-app-layout title="E-Branch">
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-semibold text-gray-900">E-Branch</h1>
                        <p class="text-sm text-gray-500">Managed Human Capital · Master cabang kantor dan lokasi.</p>
                    </div>
                    @if (!$showForm && \App\Support\BranchData::id() === null)
                        <a href="{{ route('human-capital.branches.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Tambah Cabang</a>
                    @endif
                </div>
                @include('human-capital._feedback')

                @if ($showForm)
                    <div class="mb-6 border-b border-gray-100 pb-6">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <h2 class="text-lg font-semibold text-gray-900">{{ $branch ? 'Edit Cabang' : 'Tambah Cabang' }}</h2>
                            <a href="{{ route('human-capital.branches.index') }}" class="text-sm text-indigo-600">Kembali ke Daftar</a>
                        </div>
                        <form method="POST" action="{{ $branch ? route('human-capital.branches.update', $branch->id) : route('human-capital.branches.store') }}">
                            @csrf
                            @if ($branch) @method('PUT') @endif
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                @foreach (['kode' => 'Kode Cabang', 'nama' => 'Nama Cabang', 'provinsi' => 'Provinsi', 'kota' => 'Kota / Kabupaten', 'kode_pos' => 'Kode Pos'] as $field => $label)
                                    <div>
                                        <x-label :for="$field" :value="$label.' *'" />
                                        <x-input :id="$field" :name="$field" type="text" :value="old($field, $branch?->$field)" :maxlength="$field === 'kode' ? 100 : ($field === 'nama' ? 255 : 112)" required class="mt-1 block w-full" />
                                    </div>
                                @endforeach
                                <div class="sm:col-span-2">
                                    <x-label for="alamat_lokasi" value="Alamat Lokasi *" />
                                    <textarea id="alamat_lokasi" name="alamat_lokasi" rows="3" maxlength="112" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat_lokasi', $branch?->alamat_lokasi) }}</textarea>
                                </div>
                            </div>
                            <div class="mt-5 flex justify-end"><x-button>Simpan Cabang</x-button></div>
                        </form>
                    </div>
                @endif

                <form method="GET" action="{{ route('human-capital.branches.index') }}" class="mb-4 flex flex-wrap gap-2">
                    <label for="q" class="sr-only">Cari cabang</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="Kode, nama, kota, atau provinsi" class="w-full sm:w-80" />
                    <x-button>Cari</x-button>
                    <a href="{{ route('human-capital.branches.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500">
                            <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Cabang</th><th class="px-4 py-3">Alamat Lokasi</th><th class="px-4 py-3">Kota / Provinsi</th><th class="px-4 py-3">Kode Pos</th><th class="px-4 py-3">Aksi</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($branches as $item)
                                <tr>
                                    <td class="px-4 py-3">{{ $item->kode }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $item->nama }}</td>
                                    <td class="max-w-xs whitespace-pre-line break-words px-4 py-3">{{ $item->alamat_lokasi }}</td>
                                    <td class="px-4 py-3"><div>{{ $item->kota }}</div><div class="text-gray-500">{{ $item->provinsi }}</div></td>
                                    <td class="px-4 py-3">{{ $item->kode_pos }}</td>
                                    <td class="px-4 py-3"><a href="{{ route('human-capital.branches.edit', $item->id) }}" class="font-medium text-indigo-600">Edit</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Cabang tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $branches->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
