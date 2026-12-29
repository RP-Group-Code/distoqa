<x-app-layout title="Employment Lifecycle">
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><h1 class="text-xl font-semibold text-gray-900">Employment Lifecycle</h1><p class="mt-1 text-sm text-gray-500">Riwayat rotasi dan mutasi vertikal antar cabang. Gaji dan tunjangan tetap.</p></div>
                    @if (\App\Support\BranchData::id() === null)
                        <a href="{{ route('human-capital.transfers.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-indigo-700">Buat Mutasi</a>
                    @endif
                </div>
                @include('human-capital._feedback')
                <form method="GET" class="mb-4 flex flex-wrap gap-2">
                    @if ($employeeFilter)<input type="hidden" name="pegawai_id" value="{{ $employeeFilter }}">@endif
                    <label for="q" class="sr-only">Cari riwayat mutasi</label>
                    <x-input id="q" name="q" type="search" :value="$search" maxlength="100" placeholder="Nama, NIP lama, atau NIP baru" class="w-full sm:w-80" />
                    <x-button>Cari</x-button><a href="{{ route('human-capital.transfers.index') }}" class="self-center text-sm text-indigo-600">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-gray-500"><tr><th class="px-4 py-3">Waktu / Jenis</th><th class="px-4 py-3">Pegawai / NIP</th><th class="px-4 py-3">Asal</th><th class="px-4 py-3">Tujuan</th><th class="px-4 py-3">Detail</th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($transfers as $transfer)
                                <tr class="align-top">
                                    <td class="px-4 py-3"><div class="whitespace-nowrap text-xs text-gray-500">{{ $transfer->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div><div class="mt-1 font-medium">{{ $transfer->jenis === 'rotasi' ? 'Rotasi' : 'Vertikal — '.ucfirst($transfer->arah) }}</div></td>
                                    <td class="px-4 py-3"><a href="{{ route('human-capital.employees.show', $transfer->pegawai_id) }}" class="font-medium text-indigo-600">{{ $transfer->nama_pegawai }}</a><div class="mt-1 text-xs text-gray-500">{{ $transfer->nip_lama }} → {{ $transfer->nip_baru }}</div></td>
                                    <td class="px-4 py-3"><div>{{ $transfer->cabang_asal_nama }}</div><div class="mt-1 text-gray-500">{{ $transfer->jabatan_asal_nama }}</div><div class="mt-1 text-xs text-gray-500">Grade {{ $transfer->grade_asal }}</div></td>
                                    <td class="px-4 py-3"><div>{{ $transfer->cabang_tujuan_nama }}</div><div class="mt-1 text-gray-500">{{ $transfer->jabatan_tujuan_nama }}</div><div class="mt-1 text-xs text-gray-500">Grade {{ $transfer->grade_tujuan }}</div></td>
                                    <td class="px-4 py-3"><details><summary class="cursor-pointer font-medium text-indigo-600">Lihat Detail</summary><p class="mt-2 whitespace-pre-line break-words text-gray-700">{{ $transfer->alasan }}</p><p class="mt-2 text-xs text-gray-500">Diproses oleh {{ $transfer->nama_pemroses }}</p></details></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Riwayat mutasi tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $transfers->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
