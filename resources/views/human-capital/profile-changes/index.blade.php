<x-app-layout title="Manager Self-Service">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">Manager Self-Service (MSS)</h1>
        <p class="mt-1 text-sm text-gray-500">Persetujuan perubahan data pribadi pegawai sesuai akses cabang.</p>
        @if (session('success')) <p class="mt-4 text-sm text-green-700" role="status">{{ session('success') }}</p> @endif
        @if ($errors->any()) <p class="mt-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</p> @endif
        @if (! $available)
            <p class="mt-4 text-sm text-gray-600">Fitur belum tersedia. Migration pengajuan perubahan data perlu dijalankan.</p>
        @else
            <form method="GET" action="{{ route('human-capital.profile-changes.index') }}" class="mt-4 flex flex-wrap gap-2">
                <label for="mss-search" class="sr-only">Cari nama atau NIP</label>
                <x-input id="mss-search" name="q" type="search" :value="$search" maxlength="100" placeholder="Cari nama atau NIP" class="w-full sm:w-80" />
                <label for="mss-status" class="sr-only">Filter status pengajuan</label>
                <select id="mss-status" name="status" class="w-full rounded-md border-gray-300 shadow-sm sm:w-48">
                    <option value="">Semua status</option>
                    <option value="pending" @selected($status === 'pending')>Pending</option>
                    <option value="approved" @selected($status === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                </select>
                <x-button>Cari</x-button>
                <a href="{{ route('human-capital.profile-changes.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
            </form>
            <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-gray-500"><tr>
                        <th scope="col" class="px-4 py-3">NIP</th>
                        <th scope="col" class="px-4 py-3">Nama</th>
                        <th scope="col" class="px-4 py-3">Cabang</th>
                        <th scope="col" class="px-4 py-3">Pengajuan</th>
                        <th scope="col" class="px-4 py-3">Pending</th>
                        <th scope="col" class="px-4 py-3">Aksi</th>
                    </tr></thead>
                    @forelse ($employees as $employee)
                        <tbody x-data="{ open: false }" class="divide-y divide-gray-100">
                            <tr>
                                <td class="px-4 py-3">{{ $employee->nip }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $employee->employee_name }}</td>
                                <td class="px-4 py-3">{{ $employee->branch_name ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $employee->total_changes }}</td>
                                <td class="px-4 py-3">{{ $employee->pending_count }}</td>
                                <td class="px-4 py-3">
                                    <button type="button" class="font-medium text-indigo-600" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mss-details-{{ $employee->employee_id }}" x-text="open ? 'Tutup detail' : 'Detail approval'">Detail approval</button>
                                </td>
                            </tr>
                            <tr x-cloak x-show="open" id="mss-details-{{ $employee->employee_id }}">
                                <td colspan="6" class="bg-gray-50 px-4 py-4">
                                    <h2 class="mb-3 font-semibold text-gray-900">Detail pengajuan · {{ $employee->employee_name }}</h2>
                                    <div class="space-y-3">
                                        @foreach ($changesByEmployee->get($employee->employee_id, collect()) as $change)
                                            <article class="rounded-lg border border-gray-200 bg-white p-4">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <h3 class="font-medium">{{ \App\Http\Controllers\EmployeeProfileChangeController::FIELDS[$change->field] ?? $change->field }}</h3>
                                                    <span>{{ ['pending' => 'Pending', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$change->status] ?? $change->status }}</span>
                                                </div>
                                                <div class="mt-2 grid gap-2 break-words sm:grid-cols-2"><p>Data lama: {{ $change->old_value ?? '—' }}</p><p>Usulan: {{ $change->new_value ?? '—' }}</p></div>
                                                <p class="mt-2 text-xs text-gray-500">Diajukan: {{ $change->created_at }} @if ($change->reviewed_at) · Diproses: {{ $change->reviewed_at }} @endif</p>
                                                @if ($change->status === 'pending')
                                                    <form method="POST" action="{{ route('human-capital.profile-changes.review', $change->id) }}" class="mt-3 flex gap-2">
                                                        @csrf
                                                        <button name="decision" value="approved" class="rounded bg-indigo-600 px-3 py-2 text-sm font-medium text-white">Setujui</button>
                                                        <button name="decision" value="rejected" class="rounded border border-gray-300 px-3 py-2 text-sm font-medium">Tolak</button>
                                                    </form>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tbody><tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada pengajuan yang cocok.</td></tr></tbody>
                    @endforelse
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-500">Jumlah pengajuan dan detail mengikuti filter status yang dipilih.</p>
            <div class="mt-4">{{ $employees->links() }}</div>
        @endif
    </div>
</x-app-layout>
