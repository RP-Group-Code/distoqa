@php
    $transferOld = collect(['jenis', 'pegawai_id', 'arah', 'grade_tujuan', 'jabatan_tujuan_id', 'cabang_tujuan_id'])
        ->mapWithKeys(fn ($field) => [$field => is_scalar(old($field)) ? (string) old($field) : ''])->all();
@endphp
<x-app-layout title="Buat Mutasi Pegawai">
    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3"><h1 class="text-xl font-semibold text-gray-900">Buat Mutasi Pegawai</h1><a href="{{ route('human-capital.transfers.index') }}" class="text-sm text-indigo-600">Kembali</a></div>
                @include('human-capital._feedback')
                <form method="POST" action="{{ route('human-capital.transfers.store') }}"
                    x-data="{
                        optionUrl: @js(route('human-capital.transfers.options', [], false)),
                        jenis: @js($transferOld['jenis']), employee: @js($transferOld['pegawai_id']),
                        direction: @js($transferOld['arah']), grade: @js($transferOld['grade_tujuan']),
                        targetPosition: @js($transferOld['jabatan_tujuan_id']), targetBranch: @js($transferOld['cabang_tujuan_id']),
                        source: null, snapshot: '', grades: [], positions: [], loading: false, error: '', requestId: 0,
                        init() { if (this.jenis && this.employee) this.refresh(); },
                        reset() {
                            this.requestId++; this.source = null; this.snapshot = ''; this.grades = []; this.positions = [];
                            this.grade = ''; this.targetPosition = ''; this.targetBranch = ''; this.error = ''; this.loading = false;
                        },
                        async refresh() {
                            const requestId = ++this.requestId;
                            if (!this.jenis || !this.employee) return;
                            this.loading = true; this.error = '';
                            try {
                                const params = new URLSearchParams({ jenis: this.jenis, pegawai_id: this.employee });
                                if (this.jenis === 'vertikal' && this.direction) params.set('arah', this.direction);
                                if (this.grade) params.set('grade_tujuan', this.grade);
                                if (this.targetBranch) params.set('cabang_tujuan_id', this.targetBranch);
                                const response = await fetch(this.optionUrl + '?' + params, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                                if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) throw new Error('Sesi perlu diverifikasi ulang. Muat ulang halaman.');
                                if (response.status >= 500) throw new Error('Pilihan mutasi belum dapat dimuat. Coba kembali.');
                                const data = await response.json();
                                if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'Sesi atau pilihan tidak valid. Muat ulang halaman.');
                                if (requestId !== this.requestId) return;
                                this.source = data.source; this.snapshot = data.snapshot; this.grades = data.grades;
                                this.grade = data.selected_grade; this.positions = data.positions;
                                if (!this.positions.some(position => position.id === this.targetPosition)) this.targetPosition = '';
                                if (this.targetBranch === this.source.cabang_id) this.targetBranch = '';
                            } catch (error) {
                                if (requestId !== this.requestId) return;
                                this.source = null; this.snapshot = ''; this.grades = []; this.positions = []; this.grade = ''; this.targetPosition = '';
                                this.error = error.message || 'Pilihan mutasi belum dapat dimuat. Coba kembali.';
                            } finally {
                                if (requestId === this.requestId) this.loading = false;
                            }
                        },
                        get changesNip() { return this.source && this.positions.some(position => position.id === this.targetPosition && position.kategori !== this.source.kategori); },
                    }"
                >
                    @csrf
                    <input type="hidden" name="snapshot" :value="snapshot">
                    <p class="mb-5 rounded-md bg-indigo-50 p-3 text-sm text-indigo-800">Mutasi langsung berlaku setelah disimpan. Akun login yang terhubung ikut pindah cabang; gaji dan tunjangan tetap.</p>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="jenis" value="1. Jenis Mutasi *" />
                            <select id="jenis" name="jenis" x-model="jenis" @change="employee = ''; direction = ''; reset()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih jenis mutasi</option><option value="rotasi">Rotasi — kategori dan grade tetap</option><option value="vertikal">Vertikal — naik / turun</option>
                            </select>
                        </div>
                        <div>
                            <x-label for="pegawai_id" value="2. Nama Pegawai *" />
                            <select id="pegawai_id" name="pegawai_id" x-model="employee" :disabled="!jenis" @change="direction = ''; reset(); refresh()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih pegawai aktif</option>
                                @foreach ($employees as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->nama }} — {{ $employee->nip }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p x-cloak x-show="loading" role="status" class="mt-3 text-sm text-gray-500">Memuat pilihan mutasi...</p>
                    <p x-cloak x-show="error" x-text="error" role="alert" class="mt-3 rounded-md bg-rose-50 p-3 text-sm text-rose-700"></p>
                    <div x-cloak x-show="source" class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <h2 class="mb-3 font-semibold text-gray-900">Data Pegawai Saat Ini</h2>
                        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-gray-500">NIP</dt><dd class="font-medium" x-text="source?.nip"></dd></div>
                            <div><dt class="text-gray-500">Cabang Asal</dt><dd class="font-medium" x-text="source?.cabang"></dd></div>
                            <div><dt class="text-gray-500">Jabatan Asal</dt><dd class="font-medium" x-text="source?.jabatan"></dd></div>
                            <div><dt class="text-gray-500">Grade Asal</dt><dd class="font-medium" x-text="source?.grade"></dd></div>
                        </dl>
                    </div>
                    <h2 class="mb-4 mt-6 font-semibold text-gray-900">Tujuan Mutasi</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div x-cloak x-show="jenis === 'vertikal'">
                            <x-label for="arah" value="Arah Vertikal *" />
                            <select id="arah" name="arah" x-model="direction" :disabled="jenis !== 'vertikal' || !source" :required="jenis === 'vertikal'" @change="grade = ''; targetPosition = ''; refresh()" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih arah</option><option value="naik">Naik — grade lebih tinggi</option><option value="turun">Turun — grade lebih rendah</option>
                            </select>
                        </div>
                        <div>
                            <x-label for="cabang_tujuan_id" value="Cabang Tujuan *" />
                            <select id="cabang_tujuan_id" name="cabang_tujuan_id" x-model="targetBranch" @change="grade = ''; targetPosition = ''; refresh()" :disabled="!source || loading" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih cabang tujuan lain</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" :disabled="source?.cabang_id === @js((string) $branch->id)">{{ $branch->kode }} — {{ $branch->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-label for="grade_tujuan" value="Grade Tujuan *" />
                            <select id="grade_tujuan" name="grade_tujuan" x-model="grade" :disabled="!source || loading || !grades.length" @change="targetPosition = ''; refresh()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih grade yang tersedia</option><template x-for="value in grades" :key="value"><option :value="value" :selected="grade === value" x-text="'Grade ' + value"></option></template>
                            </select>
                        </div>
                        <div>
                            <x-label for="jabatan_tujuan_id" value="Jabatan Tujuan *" />
                            <select id="jabatan_tujuan_id" name="jabatan_tujuan_id" x-model="targetPosition" :disabled="!source || loading || !positions.length" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih jabatan sesuai grade</option><template x-for="position in positions" :key="position.id"><option :value="position.id" :selected="targetPosition === position.id" x-text="position.nama"></option></template>
                            </select>
                            <p x-cloak x-show="source && targetBranch && jenis === 'vertikal' && direction && !grades.length && !loading" class="mt-1 text-xs text-amber-700">Tidak ada jabatan dan grade yang memenuhi arah mutasi ini.</p>
                        </div>
                        <div class="sm:col-span-2"><x-label for="alasan" value="Alasan / Keterangan Mutasi *" /><textarea id="alasan" name="alasan" rows="4" maxlength="2000" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ is_string(old('alasan')) ? old('alasan') : '' }}</textarea></div>
                    </div>
                    <p x-cloak x-show="changesNip" class="mt-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800">Kategori jabatan berubah. NIP baru akan dibuat sesuai kategori tujuan; NIP lama dan baru tersimpan di riwayat.</p>
                    <div class="mt-6 flex justify-end"><x-button type="submit" x-bind:disabled="loading || !source || !grade || !targetPosition || !targetBranch">Simpan Mutasi</x-button></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
