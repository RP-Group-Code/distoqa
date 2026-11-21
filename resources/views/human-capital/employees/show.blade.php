<x-app-layout title="Detail Pegawai">
    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h1 class="text-xl font-semibold text-gray-900">{{ $employee->nama }}</h1><p class="text-sm text-gray-500">Detail Pegawai · {{ $employee->nip }}</p></div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('human-capital.employees.index') }}" class="text-sm text-indigo-600">Kembali</a>
                        <a href="{{ route('human-capital.employees.edit', $employee) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm text-white">Edit Pegawai</a>
                    </div>
                </div>
                @include('human-capital._feedback')
                <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'NIP' => $employee->nip,
                        'Nama' => $employee->nama,
                        'Jabatan' => $employee->jobPosition?->nama,
                        'Akun User' => $employee->user?->username,
                        'Tempat Lahir' => $employee->tempat_lahir,
                        'Tanggal Lahir' => $employee->tanggal_lahir?->format('d/m/Y'),
                        'Jenis Kelamin' => ['male' => 'Laki-laki', 'female' => 'Perempuan'][$employee->jenis_kelamin] ?? null,
                        'Kontak' => $employee->kontak,
                        'Email' => $employee->email,
                        'Tanggal Masuk' => $employee->tanggal_masuk?->format('d/m/Y'),
                        'Grade' => $employee->grade,
                        'Branch Kantor' => $employee->officeBranch?->nama ?? $employee->branch,
                        'Salary' => 'Rp '.number_format((float) $employee->salary, 2, ',', '.'),
                        'Tunjangan' => 'Rp '.number_format((float) $employee->tunjangan, 2, ',', '.'),
                        'Status' => $employee->status === 'active' ? 'Aktif' : 'Tidak Aktif',
                        'Alamat' => $employee->alamat,
                    ] as $label => $value)
                        <div><dt class="font-medium text-gray-500">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line break-words text-gray-900">{{ $value ?: '—' }}</dd></div>
                    @endforeach
                </dl>
                <div class="mt-8 border-t border-gray-100 pt-5">
                    <p class="mb-3 text-sm text-gray-500">Untuk pegawai yang sudah tidak bekerja, gunakan status Tidak Aktif agar data tetap tersimpan.</p>
                    @if ($employee->transfers_count > 0)
                        <a href="{{ route('human-capital.transfers.index', ['pegawai_id' => $employee->id]) }}" class="text-sm font-medium text-indigo-600">Lihat riwayat mutasi</a>
                        <p class="mt-2 text-sm text-gray-500">Pegawai dengan riwayat mutasi tidak dapat dihapus.</p>
                    @else
                        <form method="POST" action="{{ route('human-capital.employees.destroy', $employee) }}" onsubmit="return confirm('Hapus permanen data pegawai ini? Akun user tetap tersimpan.')">
                            @csrf @method('DELETE')
                            <button class="rounded-md border border-rose-200 px-3 py-2 text-sm font-medium text-rose-600">Hapus Pegawai</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
