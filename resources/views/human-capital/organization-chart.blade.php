@push('styles')
    <style>
        .hc-org-canvas { padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 1rem; background-color: #f8fafc; background-image: radial-gradient(#cbd5e1 .75px, transparent .75px); background-size: 18px 18px; }
        .hc-org-root { max-width: 27rem; margin: 0 auto 1.75rem; border-radius: 1rem; padding: 1.5rem; background: #0f172a; color: #fff; text-align: center; box-shadow: 0 8px 24px #0f172a18; }
        .hc-org-root-code { font-size: .7rem; letter-spacing: .15em; text-transform: uppercase; color: #a5b4fc; }
        .hc-org-root h2 { margin-top: .4rem; font-size: 1.25rem; font-weight: 700; overflow-wrap: anywhere; }
        .hc-org-root-location { margin-top: .35rem; font-size: .8rem; color: #cbd5e1; }
        .hc-org-root-count { display: inline-block; margin-top: .9rem; padding: .3rem .75rem; border: 1px solid #475569; border-radius: 999px; font-size: .75rem; }
        .hc-org-level { position: relative; margin-top: 1.75rem; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1rem; background: #fff; box-shadow: 0 2px 8px #0f172a04; }
        .hc-org-level::before { content: ''; position: absolute; top: -1.8rem; left: 50%; width: 2px; height: 1.8rem; background: #94a3b8; }
        .hc-org-level-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: 1rem; padding-left: .75rem; border-left: 4px solid var(--hc-org-accent); }
        .hc-org-level-title { color: #0f172a; font-size: .95rem; font-weight: 700; }
        .hc-org-level-meta { margin-top: .15rem; color: #64748b; font-size: .75rem; }
        .hc-org-level-count { padding: .3rem .65rem; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: .75rem; white-space: nowrap; }
        .hc-org-positions { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr)); align-items: start; gap: .85rem; }
        .hc-org-position { min-width: 0; overflow: hidden; border: 1px solid #e2e8f0; border-top: 3px solid var(--hc-org-accent); border-radius: .75rem; }
        .hc-org-position-header { padding: .8rem 1rem; background: #f8fafc; }
        .hc-org-position-header h4 { font-size: .8rem; font-weight: 700; color: #334155; overflow-wrap: anywhere; }
        .hc-org-position-header p { margin-top: .2rem; font-size: .7rem; color: #64748b; }
        .hc-org-person { display: flex; align-items: center; gap: .7rem; padding: .85rem 1rem; border-top: 1px solid #f1f5f9; }
        .hc-org-avatar { display: flex; flex: 0 0 2.25rem; height: 2.25rem; align-items: center; justify-content: center; border-radius: .65rem; background: #eef2ff; color: #4f46e5; font-size: .75rem; font-weight: 700; }
        .hc-org-person-info { flex: 1; min-width: 0; }
        .hc-org-person-name { color: #0f172a; font-size: .8rem; font-weight: 600; overflow-wrap: anywhere; }
        .hc-org-person-name:hover { color: #4f46e5; text-decoration: underline; }
        .hc-org-person-meta { margin-top: .2rem; color: #64748b; font-size: .7rem; overflow-wrap: anywhere; }
        @media (max-width: 640px) { .hc-org-canvas { padding: .9rem; } .hc-org-level { padding: .8rem; } .hc-org-root { padding: 1.2rem; } }
    </style>
@endpush

<x-app-layout title="Struktur Organisasi">
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <h1 class="text-xl font-semibold text-gray-900">Struktur Organisasi</h1>
                <p class="mt-1 text-sm text-gray-500">Managed Human Capital · Susunan berdasarkan kategori jabatan dan pegawai aktif per cabang.</p>
                <div class="mt-5">@include('human-capital._feedback')</div>
                <form method="GET" action="{{ route('human-capital.organization-chart.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="w-full sm:max-w-md">
                        <x-label for="cabang_id" value="Pilih Cabang *" />
                        <select id="cabang_id" name="cabang_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Pilih cabang terlebih dahulu</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) old('cabang_id', $selectedBranch?->id) === (string) $branch->id)>{{ $branch->kode }} — {{ $branch->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button>Tampilkan Struktur</x-button>
                </form>
            </div>

            @if (!$selectedBranch)
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center">
                    <svg aria-hidden="true" class="mx-auto mb-4 size-12 text-indigo-400" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="16" y="3" width="16" height="10" rx="2" /><path d="M24 13v10M8 31v-8h32v8" /><rect x="2" y="31" width="12" height="12" rx="2" /><rect x="18" y="31" width="12" height="12" rx="2" /><rect x="34" y="31" width="12" height="12" rx="2" /><path d="M24 23v8" />
                    </svg>
                    <h2 class="font-semibold text-gray-900">Pilih cabang untuk melihat bagan</h2>
                    <p class="mt-2 text-sm text-gray-500">Struktur organisasi akan ditampilkan setelah Anda memilih cabang dan menekan Tampilkan Struktur.</p>
                    @if ($branches->isEmpty())
                        <a href="{{ route('human-capital.branches.create') }}" class="mt-4 inline-block text-sm font-medium text-indigo-600">Tambahkan cabang di E-Branch</a>
                    @endif
                </div>
            @elseif ($employeeCount === 0)
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center">
                    <h2 class="font-semibold text-gray-900">Belum ada pegawai aktif di {{ $selectedBranch->nama }}</h2>
                    <a href="{{ route('human-capital.employees.index', ['cabang_id' => $selectedBranch->id]) }}" class="mt-3 inline-block text-sm font-medium text-indigo-600">Lihat Data Pegawai</a>
                </div>
            @else
                <section x-data="{ expanded: true }" aria-label="Bagan struktur organisasi {{ $selectedBranch->nama }}">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm text-gray-600"><span class="font-semibold text-gray-900">{{ $employeeCount }} pegawai aktif</span> · {{ $levels->count() }} jenjang kategori</p>
                        <div class="flex flex-wrap items-center gap-4">
                            <button type="button" @click="expanded = !expanded" :aria-pressed="!expanded" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50" x-text="expanded ? 'Ringkas Bagan' : 'Tampilkan Pegawai'">Ringkas Bagan</button>
                            <a href="{{ route('human-capital.employees.index', ['cabang_id' => $selectedBranch->id]) }}" class="text-sm font-medium text-indigo-600">Lihat Data Pegawai</a>
                        </div>
                    </div>
                    <div class="hc-org-canvas">
                        <div class="hc-org-root">
                            <p class="hc-org-root-code">Cabang {{ $selectedBranch->kode }}</p>
                            <h2>{{ $selectedBranch->nama }}</h2>
                            <p class="hc-org-root-location">{{ collect([$selectedBranch->kota, $selectedBranch->provinsi])->filter()->unique()->implode(' · ') }}</p>
                            <span class="hc-org-root-count">{{ $employeeCount }} pegawai aktif</span>
                        </div>
                        @foreach ($levels as $level)
                            <section class="hc-org-level" style="--hc-org-accent: {{ $level['accent'] }}" aria-label="{{ $level['label'] }}">
                                <div class="hc-org-level-header">
                                    <div>
                                        <h3 class="hc-org-level-title">{{ $level['label'] }}</h3>
                                        <p class="hc-org-level-meta">{{ $level['gradeRange'] ? 'Grade '.$level['gradeRange'] : 'Lengkapi kategori melalui Manage Jabatan' }}</p>
                                    </div>
                                    <span class="hc-org-level-count">{{ $level['positions']->count() }} jabatan · {{ $level['count'] }} pegawai</span>
                                </div>
                                <div class="hc-org-positions">
                                    @foreach ($level['positions'] as $position)
                                        <article class="hc-org-position">
                                            <div class="hc-org-position-header">
                                                <h4>{{ $position['name'] }}</h4>
                                                <p>{{ $position['employees']->count() }} pegawai</p>
                                            </div>
                                            <ul x-show="expanded">
                                                @foreach ($position['employees'] as $employee)
                                                    <li class="hc-org-person">
                                                        <span class="hc-org-avatar" aria-hidden="true">{{ collect(preg_split('/\s+/', trim($employee->nama)))->take(2)->map(fn ($name) => mb_strtoupper(mb_substr($name, 0, 1)))->implode('') }}</span>
                                                        <div class="hc-org-person-info">
                                                            <a href="{{ route('human-capital.employees.show', $employee->id) }}" class="hc-org-person-name">{{ $employee->nama }}</a>
                                                            <p class="hc-org-person-meta">NIP {{ $employee->nip }} · Grade {{ $employee->grade }}</p>
                                                        </div>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </article>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
