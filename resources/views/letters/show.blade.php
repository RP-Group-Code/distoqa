@php
    $isMobile = str_starts_with($prefix, 'mobile.');
    $typeLabel = \App\Models\EmployeeLetter::TYPES[$letter->type] ?? $letter->type;
@endphp
<x-app-layout :title="'Detail Surat ' . $letter->number">
    <div class="{{ $isMobile ? '' : 'py-8' }}">
        <div class="{{ $isMobile ? '' : 'mx-auto max-w-4xl px-4 sm:px-6 lg:px-8' }}">
            <div class="{{ $isMobile ? 'mobile-card' : 'rounded-xl border border-gray-100 bg-white p-6 shadow-sm' }}">
                <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="{{ $isMobile ? 'mobile-title' : 'text-xl font-semibold text-gray-900' }}">{{ $letter->number }}</h1>
                        <p class="{{ $isMobile ? 'mobile-muted' : 'text-sm text-gray-500' }}">{{ $typeLabel }} · {{ $letter->creator_name }}</p>
                    </div>
                    <div>
                        @if ($letter->status === 'approved')
                            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Disetujui HC</span>
                        @else
                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu Persetujuan HC</span>
                        @endif
                    </div>
                </div>

                @if ($admin)
                    @include('human-capital._feedback')
                @endif

                <div class="mb-5 flex flex-wrap gap-2">
                    <a href="{{ route($prefix.'print', $letter->id) }}" target="_blank" rel="noopener" class="{{ $isMobile ? 'mobile-button' : 'rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50' }}">
                        Pratinjau / Cetak
                    </a>
                    <a href="{{ route($prefix.'download', $letter->id) }}" class="{{ $isMobile ? 'mobile-button mobile-primary' : 'rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700' }}">
                        Unduh PDF
                    </a>
                    @if ($admin && $letter->status === 'pending')
                        <form method="POST" action="{{ route($prefix.'approve', $letter->id) }}" onsubmit="return confirm('Setujui surat ini dan terbitkan tanda tangan QR HC?');">
                            @csrf
                            <button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                                Setujui Surat (Terbitkan QR)
                            </button>
                        </form>
                    @endif
                    <a href="{{ route($prefix.'index') }}" class="{{ $isMobile ? 'mobile-button' : 'rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900' }}">
                        Kembali
                    </a>
                </div>

                @if ($letter->status !== 'approved')
                    <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                        Surat ini belum disetujui HC. Dokumen tetap dapat diunduh/dicetak, tetapi belum memiliki tanda persetujuan QR HC.
                    </div>
                @endif

                <dl class="divide-y divide-gray-100 text-sm">
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-gray-500">Perusahaan</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $letter->company_name }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-gray-500">Kepada Yth.</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $letter->recipient }}</dd>
                    </div>
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-gray-500">Perihal</dt>
                        <dd class="sm:col-span-2 font-medium text-gray-900">{{ $letter->subject }}</dd>
                    </div>
                    @if ($letter->attachment)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                            <dt class="font-medium text-gray-500">Lampiran</dt>
                            <dd class="sm:col-span-2 text-gray-900">{{ $letter->attachment }}</dd>
                        </div>
                    @endif
                    @if ($letter->type === 'cuti' && $letter->leave_start && $letter->leave_end)
                        <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                            <dt class="font-medium text-gray-500">Periode Cuti / Izin</dt>
                            <dd class="sm:col-span-2 text-gray-900">{{ $letter->leave_start->format('d/m/Y') }} s/d {{ $letter->leave_end->format('d/m/Y') }}</dd>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3">
                        <dt class="font-medium text-gray-500">Isi Surat</dt>
                        <dd class="sm:col-span-2 whitespace-pre-line text-gray-900">{{ $letter->body }}</dd>
                    </div>
                </dl>

                <div class="mt-6 grid grid-cols-1 gap-4 border-t border-gray-100 pt-5 sm:grid-cols-2">
                    <div class="rounded-lg border border-gray-200 p-4 text-center">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Tanda Tangan Pemohon</p>
                        <img src="data:image/png;base64,{{ $letter->signature_png }}" alt="Tanda tangan pemohon" class="mx-auto max-h-24 object-contain">
                        <p class="mt-2 font-semibold text-gray-900">{{ $letter->creator_name }}</p>
                    </div>

                    @if ($letter->status === 'approved' && $qr)
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 text-center">
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-emerald-700">Disetujui Secara Elektronik</p>
                            <img src="{{ $qr }}" alt="QR Persetujuan HC" class="mx-auto h-28 w-28">
                            <p class="mt-2 text-xs font-semibold text-gray-700">{{ $letter->company_name }}</p>
                            <p class="font-semibold text-gray-900">{{ $letter->approver_name }}</p>
                            <p class="text-xs text-gray-500">{{ $letter->approved_at?->format('d/m/Y H:i') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
