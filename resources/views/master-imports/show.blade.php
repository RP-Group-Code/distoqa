<x-app-layout title="Detail Import">
    <div class="mx-auto max-w-6xl space-y-4 p-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-semibold">Import {{ $masters[$log->master] }}</h1>
            <a class="text-sm text-indigo-600" href="{{ route('master-imports.history') }}">Riwayat Import</a>
        </div>
        <div class="space-y-3 rounded-xl border bg-white p-5">
            <p><strong>{{ $log->filename }}</strong> · @include('master-imports.status')</p>
            <p class="text-sm">{{ $log->actor_name }} · Diunggah {{ $log->created_at }} · Terakhir diproses {{ $log->updated_at }}</p>
            <p>{{ $log->total }} baris data · {{ $log->inserted }} tersimpan · {{ $log->failed }} baris bermasalah</p>
            @if ($log->status === 'failed')
                <ul class="space-y-1 text-sm text-red-700">
                    @foreach (json_decode($log->errors, true) as $number => $fields)
                        @foreach ($fields as $field => $messages)
                            <li>{{ $number ? 'Baris '.$number.' · ' : '' }}{{ $field }} — {{ implode(' ', $messages) }}</li>
                        @endforeach
                    @endforeach
                </ul>
                <a class="inline-block text-indigo-600" href="{{ route('master-imports.index', ['master' => $log->master]) }}">Unggah file perbaikan</a>
            @endif
            @if ($rows)
                <h2 class="font-medium">Pratinjau {{ count($rows) }} dari {{ $log->total }} baris</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" data-datatable="false">
                        <thead><tr><th class="p-2">Baris</th>@foreach (array_keys(reset($rows)) as $column)<th class="p-2">{{ $column }}</th>@endforeach</tr></thead>
                        <tbody>@foreach ($rows as $number => $values)
                            <tr class="border-t"><td class="p-2">{{ $number }}</td>@foreach ($values as $value)<td class="p-2">{{ $value }}</td>@endforeach</tr>
                        @endforeach</tbody>
                    </table>
                </div>
                <form method="POST" action="{{ route('master-imports.confirm', $log->id) }}">@csrf <x-button>Konfirmasi import {{ $log->total }} baris</x-button></form>
            @endif
        </div>
    </div>
</x-app-layout>
