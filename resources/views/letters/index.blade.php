<x-app-layout :title="$admin ? 'Surat Pegawai' : 'Administrasi Surat'">
    @if ($admin)
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 class="text-xl font-semibold text-gray-900">Surat & Persetujuan HC</h1>
                            <p class="text-sm text-gray-500">Daftar pengajuan surat pegawai, tanda tangan pemohon, dan persetujuan QR HC.</p>
                        </div>
                        @if ($available)
                            <a href="{{ route($prefix.'create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Buat Surat</a>
                        @endif
                    </div>

                    @include('human-capital._feedback')

                    @if (! $available)
                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                            Tabel surat belum tersedia. Jalankan migrasi database terlebih dahulu.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <thead class="bg-gray-50 text-gray-500">
                                    <tr>
                                        <th class="px-4 py-3">Nomor</th>
                                        <th class="px-4 py-3">Jenis</th>
                                        <th class="px-4 py-3">Pemohon</th>
                                        <th class="px-4 py-3">Perihal</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Tanggal</th>
                                        <th class="px-4 py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($letters as $letter)
                                        <tr>
                                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $letter->number }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">{{ \App\Models\EmployeeLetter::TYPES[$letter->type] ?? $letter->type }}</td>
                                            <td class="px-4 py-3">{{ $letter->creator_name }}</td>
                                            <td class="px-4 py-3">{{ $letter->subject }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                @if ($letter->status === 'approved')
                                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Disetujui HC</span>
                                                @else
                                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu HC</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $letter->created_at?->format('d/m/Y') }}</td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center gap-3">
                                                    <a href="{{ route($prefix.'show', $letter->id) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Detail</a>
                                                    <a href="{{ route($prefix.'download', $letter->id) }}" class="font-medium text-gray-700 hover:text-gray-900">PDF</a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada surat yang dibuat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $letters->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="mobile-head">
            <div>
                <h1 class="mobile-title">Administrasi Surat</h1>
                <p class="mobile-muted">Buat surat dengan tanda tangan di layar dan pantau status persetujuan HC.</p>
            </div>
            @if ($available)
                <a href="{{ route($prefix.'create') }}" class="mobile-button mobile-primary">Buat Surat</a>
            @endif
        </div>

        @if (! $available)
            <p class="mobile-notice mobile-notice-error" style="margin-top: 1rem;">Fitur surat belum tersedia. Hubungi administrator.</p>
        @else
            <div class="mobile-list">
                @forelse ($letters as $letter)
                    <article class="mobile-card">
                        <div class="mobile-card-row">
                            <strong>{{ $letter->number }}</strong>
                            @if ($letter->status === 'approved')
                                <span class="mobile-chip">Disetujui HC</span>
                            @else
                                <span class="mobile-chip" style="background: #fef3c7; color: #92400e;">Menunggu HC</span>
                            @endif
                        </div>
                        <p style="margin-top: .35rem; font-weight: 600;">{{ $letter->subject }}</p>
                        <p class="mobile-muted">{{ \App\Models\EmployeeLetter::TYPES[$letter->type] ?? $letter->type }} · {{ $letter->created_at?->format('d/m/Y') }}</p>
                        <div class="mobile-actions">
                            <a href="{{ route($prefix.'show', $letter->id) }}" class="mobile-button">Detail</a>
                            <a href="{{ route($prefix.'download', $letter->id) }}" class="mobile-button">Unduh PDF</a>
                        </div>
                    </article>
                @empty
                    <div class="mobile-card">
                        <p class="mobile-muted">Belum ada surat yang dibuat.</p>
                    </div>
                @endforelse
            </div>
            <div class="mobile-pager">{{ $letters->links() }}</div>
        @endif
    @endif
</x-app-layout>
