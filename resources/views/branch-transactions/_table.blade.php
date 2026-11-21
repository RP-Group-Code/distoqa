<div class="overflow-x-auto">
    <table data-datatable="false" class="min-w-full divide-y divide-gray-200 text-left text-sm">
        <thead class="bg-gray-50 text-gray-600">
            <tr>
                <th class="px-4 py-3">Dokumen</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">Cabang</th>
                <th class="px-4 py-3">Penginput</th>
                <th class="px-4 py-3">Waktu Input</th>
                <th class="px-4 py-3">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($activity as $entry)
                @php($document = $documents->get($entry->jenis)?->get($entry->dokumen_id))
                <tr>
                    <td class="px-4 py-3"><a class="font-medium text-indigo-600" href="{{ route('branch-transactions.show', $entry->id) }}">{{ $document->doc_no ?? ('#'.$entry->dokumen_id) }}</a></td>
                    <td class="px-4 py-3">{{ $types[$entry->jenis][0] }}</td>
                    <td class="px-4 py-3">{{ $entry->cabang }}</td>
                    <td class="px-4 py-3">{{ $entry->penginput ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $entry->created_at ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $document->status ?? $document->payment_status ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada transaksi untuk cabang ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
