<x-app-layout title="Manage Jabatan">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h1 class="text-xl font-semibold text-gray-900">Manage Jabatan</h1><p class="text-sm text-gray-500">Managed Human Capital · Master jabatan dan tanggung jawab.</p></div>
                    <a href="{{ route('human-capital.positions.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Tambah Jabatan</a>
                </div>
                @include('human-capital._feedback')
                <form method="GET" class="mb-4 flex flex-wrap gap-2">
                    <label for="q" class="sr-only">Cari jabatan</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="Kode atau nama jabatan" class="w-full sm:w-80" />
                    <x-button>Cari</x-button><a href="{{ route('human-capital.positions.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama / Detail</th><th class="px-4 py-3">Pegawai</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($positions as $position)
                                <tr>
                                    <td class="px-4 py-3">{{ $position->kode }}</td>
                                    <td class="max-w-md px-4 py-3">
                                        <div class="font-medium text-gray-900">{{ $position->nama }}</div>
                                        <details class="mt-1 text-gray-600"><summary class="cursor-pointer text-indigo-600">Detail jabatan</summary>
                                            <p class="mt-2 font-medium">Deskripsi</p><p class="whitespace-pre-line break-words">{{ $position->deskripsi ?: '—' }}</p>
                                            <p class="mt-2 font-medium">Tanggung jawab</p><p class="whitespace-pre-line break-words">{{ $position->tanggung_jawab ?: '—' }}</p>
                                        </details>
                                    </td>
                                    <td class="px-4 py-3">{{ $position->employees_count }}</td>
                                    <td class="px-4 py-3">{{ $position->status === 'active' ? 'Aktif' : 'Tidak Aktif' }}</td>
                                    <td class="px-4 py-3"><div class="flex items-center gap-3">
                                        <a href="{{ route('human-capital.positions.edit', $position) }}" class="font-medium text-indigo-600">Edit</a>
                                        @if ($position->employees_count === 0)
                                            <form method="POST" action="{{ route('human-capital.positions.destroy', $position) }}" onsubmit="return confirm('Hapus jabatan ini?')">
                                                @csrf @method('DELETE')<button class="font-medium text-rose-600">Hapus</button>
                                            </form>
                                        @endif
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Jabatan tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $positions->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
