<x-app-layout :title="$employee->exists ? 'Edit Pegawai' : 'Tambah Pegawai'">
    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ $employee->exists ? 'Edit Pegawai' : 'Tambah Pegawai' }}</h1>
                    <a href="{{ route('human-capital.employees.index') }}" class="text-sm text-indigo-600">Kembali</a>
                </div>
                @include('human-capital._feedback')
                @if ($positions->isEmpty())
                    <p class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800">Belum ada jabatan aktif. <a href="{{ route('human-capital.positions.create') }}" class="underline">Tambah jabatan</a> sebelum menyimpan pegawai.</p>
                @endif
                <form method="POST" action="{{ $employee->exists ? route('human-capital.employees.update', $employee) : route('human-capital.employees.store') }}"
                    x-data="{
                        positionRules: @js($positionRules),
                        position: @js((string) old('jabatan_id', $employee->jabatan_id ?? '')),
                        grade: @js((string) old('grade', $employee->grade ?? '')),
                        get rule() { return this.positionRules[this.position] ?? null; },
                        get grades() { return this.rule?.grades ?? []; },
                    }"
                    x-effect="if (!grades.includes(grade)) grade = ''"
                >
                    @csrf
                    @if ($employee->exists) @method('PUT') @endif
                    <h2 class="mb-4 font-semibold text-gray-900">Identitas dan Kontak</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach (['nip' => 'NIP', 'nama' => 'Nama Pegawai', 'tempat_lahir' => 'Tempat Lahir', 'kontak' => 'Kontak', 'email' => 'Email'] as $field => $label)
                            <div>
                                <x-label :for="$field" :value="$label.(in_array($field, ['nip', 'nama']) ? ' *' : '')" />
                                <input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field, $employee->$field) }}"
                                    maxlength="{{ $field === 'nip' ? 100 : ($field === 'kontak' ? 50 : 255) }}" @required(in_array($field, ['nip', 'nama']))
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @if ($field === 'nip')
                                    <p class="mt-1 text-xs text-gray-500" x-text="rule ? 'Format NIP: ' + rule.nip_prefix + 'x'.repeat(rule.nip_digits) + '. Contoh: ' + rule.nip_example : 'Pilih jabatan untuk melihat format NIP.'"></p>
                                @endif
                            </div>
                        @endforeach
                        <div>
                            <x-label for="tanggal_lahir" value="Tanggal Lahir" />
                            <x-input id="tanggal_lahir" name="tanggal_lahir" type="date" :value="old('tanggal_lahir', $employee->tanggal_lahir?->format('Y-m-d'))" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-label for="jenis_kelamin" value="Jenis Kelamin" />
                            <select id="jenis_kelamin" name="jenis_kelamin" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih jenis kelamin</option>
                                @foreach (['male' => 'Laki-laki', 'female' => 'Perempuan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('jenis_kelamin', $employee->jenis_kelamin) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-label for="user_id" value="Akun User (opsional)" />
                            <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Tanpa akun user</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected((string) old('user_id', $employee->user_id) === (string) $user->id)>{{ $user->name }} ({{ $user->username }})</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Satu akun user hanya dapat terhubung ke satu pegawai.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <x-label for="alamat" value="Alamat" />
                            <textarea id="alamat" name="alamat" rows="3" maxlength="5000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat', $employee->alamat) }}</textarea>
                        </div>
                    </div>
                    <h2 class="mb-4 mt-6 border-t border-gray-100 pt-5 font-semibold text-gray-900">Kepegawaian dan Kompensasi</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-label for="jabatan_id" value="Jabatan *" />
                            <select id="jabatan_id" name="jabatan_id" x-model="position" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih jabatan</option>
                                @foreach ($positions as $position)
                                    <option value="{{ $position->id }}" @selected((string) old('jabatan_id', $employee->jabatan_id) === (string) $position->id)>{{ $position->nama }}{{ $position->status === 'inactive' ? ' (Tidak Aktif)' : '' }}</option>
                                @endforeach
                            </select>
                            <p x-cloak x-show="position && !rule" class="mt-1 text-xs text-amber-700">Jabatan belum memiliki kategori. <a href="{{ route('human-capital.positions.index') }}" class="underline">Atur kategori di Manage Jabatan</a>.</p>
                        </div>
                        <div><x-label for="tanggal_masuk" value="Tanggal Masuk *" /><x-input id="tanggal_masuk" name="tanggal_masuk" type="date" :value="old('tanggal_masuk', $employee->tanggal_masuk?->format('Y-m-d'))" required class="mt-1 block w-full" /></div>
                        <div>
                            <x-label for="grade" value="Grade *" />
                            <select id="grade" name="grade" x-model="grade" :disabled="!rule" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100">
                                <option value="">Pilih grade</option>
                                <template x-for="value in grades" :key="value">
                                    <option :value="value" :selected="grade === value" x-text="'Grade ' + value"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <x-label for="cabang_id" value="Cabang Kantor *" />
                            <select id="cabang_id" name="cabang_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih cabang</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('cabang_id', $employee->exists ? $employee->cabang_id : $defaultBranch) === (string) $branch->id)>{{ $branch->kode }} — {{ $branch->nama }}{{ $branch->deleted_at ? ' (Tidak Aktif)' : '' }}</option>
                                @endforeach
                            </select>
                            @if ($branches->isEmpty())
                                <p class="mt-1 text-xs text-amber-700">Tambahkan master cabang melalui <a href="{{ route('human-capital.branches.create') }}" class="underline">E-Branch</a> terlebih dahulu.</p>
                            @elseif ($employee->exists && !$employee->cabang_id && $employee->branch)
                                <p class="mt-1 text-xs text-gray-500">Cabang sebelumnya: {{ $employee->branch }}. Pilih cabang dari E-Branch.</p>
                            @endif
                        </div>
                        @foreach (['salary' => 'Salary (Rp)', 'tunjangan' => 'Tunjangan (Rp)'] as $field => $label)
                            <div><x-label :for="$field" :value="$label.' *'" /><x-input :id="$field" :name="$field" type="number" min="0" max="999999999999999" step="0.01" :value="old($field, $employee->$field ?? '0')" required class="mt-1 block w-full" /></div>
                        @endforeach
                        <div>
                            <x-label for="status" value="Status *" />
                            <select id="status" name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach (['active' => 'Aktif', 'inactive' => 'Tidak Aktif'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $employee->status ?? 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end"><x-button>Simpan Pegawai</x-button></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
