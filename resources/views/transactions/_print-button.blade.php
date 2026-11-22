<a href="{{ route($printRoute ?? 'transactions.print', [$type, $transaction->getKey()]) }}"
    target="_blank" rel="noopener"
    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-100">
    Print
</a>
