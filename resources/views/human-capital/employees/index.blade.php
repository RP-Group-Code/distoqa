<x-app-layout title="Manage Pegawai">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h1 class="text-xl font-semibold text-gray-900">Manage Pegawai</h1><p class="text-sm text-gray-500">Managed Human Capital · Data kepegawaian, jabatan, dan kompensasi.</p></div>
                    <a href="{{ route('human-capital.employees.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Tambah Pegawai</a>
                </div>
                @include('human-capital._feedback')
                <form method="GET" class="mb-4 flex flex-wrap gap-2">
                    <label for="q" class="sr-only">Cari pegawai</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="NIP, nama, atau branch" class="w-full sm:w-80" />
                    <label for="cabang_id" class="sr-only">Filter cabang</label>
                    <select id="cabang_id" name="cabang_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-72">
                        <option value="">Semua cabang</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) $selectedBranch === (string) $branch->id)>{{ $branch->kode }} — {{ $branch->nama }}</option>
                        @endforeach
                    </select>
                    <x-button>Cari</x-button><a href="{{ route('human-capital.employees.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">NIP</th><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Jabatan</th><th class="px-4 py-3">Grade / Branch</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($employees as $employee)
                                <tr>
                                    <td class="px-4 py-3">{{ $employee->nip }}</td><td class="px-4 py-3 font-medium text-gray-900">{{ $employee->nama }}</td>
                                    <td class="px-4 py-3">{{ $employee->jobPosition?->nama ?? '—' }}</td>
                                    <td class="px-4 py-3"><div>{{ $employee->grade ?: '—' }}</div><div class="text-gray-500">{{ $employee->officeBranch?->nama ?? ($employee->branch ?: '—') }}</div></td>
                                    <td class="px-4 py-3">{{ $employee->status === 'active' ? 'Aktif' : 'Tidak Aktif' }}</td>
                                    <td class="px-4 py-3"><div class="flex items-center gap-3">
                                        <a href="{{ route('human-capital.employees.show', $employee) }}" class="font-medium text-indigo-600">Detail</a>
                                        <a href="{{ route('human-capital.employees.edit', $employee) }}" class="font-medium text-indigo-600">Edit</a>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Pegawai tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $employees->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
