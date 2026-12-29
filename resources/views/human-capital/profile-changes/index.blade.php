<x-app-layout title="Manager Self-Service">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <h1 class="text-xl font-semibold text-gray-900">Manager Self-Service (MSS)</h1>
        <p class="mt-1 text-sm text-gray-500">Persetujuan perubahan data pribadi pegawai cabang Anda.</p>
        @if (session('success')) <p class="mt-4 text-sm text-green-700" role="status">{{ session('success') }}</p> @endif
        @if ($errors->any()) <p class="mt-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</p> @endif
        @if (! $available)
            <p class="mt-4 text-sm text-gray-600">Fitur belum tersedia. Migration pengajuan perubahan data perlu dijalankan.</p>
        @else
            <div class="mt-4 space-y-3">
                @forelse ($changes as $change)
                    <article class="rounded-lg border border-gray-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-semibold">{{ $change->employee_name }} · {{ $change->nip }}</h2><span class="text-sm">{{ ['pending' => 'Pending', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$change->status] ?? $change->status }}</span></div>
                        <p class="mt-2 text-sm font-medium">{{ \App\Http\Controllers\EmployeeProfileChangeController::FIELDS[$change->field] ?? $change->field }}</p>
                        <div class="mt-1 grid gap-2 break-words text-sm sm:grid-cols-2"><p>Data lama: {{ $change->old_value ?? '—' }}</p><p>Usulan: {{ $change->new_value ?? '—' }}</p></div>
                        <p class="mt-2 text-xs text-gray-500">Diajukan: {{ $change->created_at }} @if ($change->reviewed_at) · Diproses: {{ $change->reviewed_at }} @endif</p>
                        @if ($change->status === 'pending')
                            <form method="POST" action="{{ route('human-capital.profile-changes.review', $change->id) }}" class="mt-3 flex gap-2">
                                @csrf
                                <button name="decision" value="approved" class="rounded bg-indigo-600 px-3 py-2 text-sm font-medium text-white">Setujui</button>
                                <button name="decision" value="rejected" class="rounded border border-gray-300 px-3 py-2 text-sm font-medium">Tolak</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="rounded-lg bg-white p-4 text-sm text-gray-500">Belum ada pengajuan perubahan data.</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $changes->links() }}</div>
        @endif
    </div>
</x-app-layout>
