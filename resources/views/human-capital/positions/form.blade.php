<x-app-layout :title="$position->exists ? 'Edit Jabatan' : 'Tambah Jabatan'">
    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ $position->exists ? 'Edit Jabatan' : 'Tambah Jabatan' }}</h1>
                    <a href="{{ route('human-capital.positions.index') }}" class="text-sm text-indigo-600">Kembali</a>
                </div>
                @include('human-capital._feedback')
                <form method="POST" action="{{ $position->exists ? route('human-capital.positions.update', $position) : route('human-capital.positions.store') }}">
                    @csrf
                    @if ($position->exists) @method('PUT') @endif
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach (['kode' => 'Kode Jabatan', 'nama' => 'Nama Jabatan'] as $field => $label)
                            <div><x-label :for="$field" :value="$label.' *'" /><x-input :id="$field" :name="$field" :value="old($field, $position->$field)" :maxlength="$field === 'kode' ? 100 : 255" required class="mt-1 block w-full" /></div>
                        @endforeach
                        <div class="sm:col-span-2">
                            <x-label for="kategori" value="Kategori Jabatan *" />
                            <select id="kategori" name="kategori" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih kategori jabatan</option>
                                @foreach (App\Models\JobPosition::EMPLOYMENT_CATEGORIES as $value => $rule)
                                    <option value="{{ $value }}" @selected(old('kategori', $position->kategori) === $value)>{{ $rule['label'] }} — Grade {{ $rule['grade_min'] }}–{{ $rule['grade_max'] }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Kategori menentukan pilihan grade dan format NIP pegawai yang menggunakan jabatan ini.</p>
                        </div>
                        @foreach (['deskripsi' => 'Deskripsi', 'tanggung_jawab' => 'Tanggung Jawab'] as $field => $label)
                            <div class="sm:col-span-2">
                                <x-label :for="$field" :value="$label" />
                                <textarea id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="5000" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old($field, $position->$field) }}</textarea>
                            </div>
                        @endforeach
                        <div>
                            <x-label for="status" value="Status *" />
                            <select id="status" name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach (['active' => 'Aktif', 'inactive' => 'Tidak Aktif'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $position->status ?? 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end"><x-button>Simpan Jabatan</x-button></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
