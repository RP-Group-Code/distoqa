<x-app-layout title="Riwayat Import">
    <div class="mx-auto max-w-7xl space-y-4 p-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Riwayat Import</h1>
            <a href="{{ route('master-imports.index') }}" class="text-sm text-indigo-600">Import Master Data</a>
        </div>
        <div class="overflow-x-auto rounded-xl border bg-white">
            <table data-datatable="false" class="w-full text-left text-sm">
                <thead class="bg-gray-50"><tr>
                    @foreach (['Waktu unggah', 'Pengimpor', 'Master / File', 'Status', 'Total', 'Berhasil', 'Gagal'] as $label)
                        <th class="px-4 py-3">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr class="border-t">
                            <td class="px-4 py-3">{{ $log->created_at }}</td>
                            <td class="px-4">{{ $log->actor_name }}</td>
                            <td class="px-4"><a class="text-indigo-600" href="{{ route('master-imports.show', $log->id) }}">{{ $masters[$log->master] }} · {{ $log->filename }}</a></td>
                            <td class="px-4">@include('master-imports.status')</td>
                            <td class="px-4">{{ $log->total }}</td><td class="px-4">{{ $log->inserted }}</td><td class="px-4">{{ $log->failed }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-5 text-center text-gray-500">Belum ada riwayat impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</x-app-layout>
