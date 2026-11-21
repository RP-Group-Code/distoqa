<x-app-layout :title="$label">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900">{{ $label }} {{ $document->doc_no ?? ('#'.$document->id) }}</h1>
                    <p class="mt-1 text-sm text-gray-500">{{ auth()->user()->officeBranch?->nama }} · {{ $entry->penginput ?? 'Penginput tidak tercatat' }}</p>
                </div>
                <a href="{{ route('branch-transactions.index') }}" class="text-sm text-indigo-600">Kembali ke Transaksi Cabang</a>
            </div>
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                @foreach (collect((array) $document)->except(['deleted_at', 'cabang_id', 'created_by']) as $key => $value)
                    <div class="rounded-lg bg-gray-50 p-3">
                        <dt class="text-xs font-medium text-gray-500">{{ str($key)->replace('_', ' ')->title() }}</dt>
                        <dd class="mt-1 break-words text-sm text-gray-900">{{ $value ?? '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($details->isNotEmpty())
                <h2 class="mb-3 mt-6 font-semibold text-gray-900">Detail Barang</h2>
                <div class="overflow-x-auto">
                    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50">
                            <tr>@foreach (array_keys((array) $details->first()) as $key)<th class="whitespace-nowrap px-3 py-2">{{ str($key)->replace('_', ' ')->title() }}</th>@endforeach</tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($details as $line)
                                <tr>@foreach ((array) $line as $value)<td class="px-3 py-2">{{ $value ?? '—' }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
