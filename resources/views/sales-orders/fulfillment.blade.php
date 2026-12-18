<x-app-layout title="Pemenuhan Sales Order">
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <a href="{{ auth()->user()->isAdmin() || auth()->user()->hasAppRole('finance') ? route('sales-orders.index') : route('deliveries.index') }}" class="text-indigo-600">Kembali ke Daftar Transaksi</a>
                <h1 class="mt-3 text-xl font-semibold">Pemenuhan {{ $salesOrder->doc_no }}</h1>
                <p>{{ $salesOrder->customer?->nama }} · Status dokumen: {{ $salesOrder->status === 'post' ? 'Approved (legacy post)' : ucfirst($salesOrder->status) }}</p>
                <p class="mt-2 font-semibold">{{ $progress['status'] }}</p>
                <p class="mt-2 text-sm text-gray-500">Pemenuhan dihitung dari qty diterima customer per detail SO. DO, loading, reserved habis, dan pembayaran tidak otomatis berarti pesanan terpenuhi. Semua qty dalam satuan terkecil.</p>
                @if (session('success'))
                    <p role="status" class="mt-3 text-emerald-700">{{ session('success') }}</p>
                @endif
                <x-validation-errors class="mt-3" />
                @unless ($ready)
                    <p role="alert" class="mt-3 text-amber-700">Migration konfirmasi penerimaan belum diterapkan. Status belum dapat mencerminkan penerimaan customer.</p>
                @endunless
                <div class="mt-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead><tr>
                            @foreach (['Barang', 'Satuan', 'Qty SO', 'Diterima', 'Sisa Belum Dipenuhi'] as $heading)
                                <th class="px-4 py-3 text-left text-sm">{{ $heading }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ($progress['rows'] as $row)
                                <tr>
                                    <td class="px-4 py-3">{{ $row['line']->item?->nama }} · {{ $row['line']->item?->sku }} <small>#{{ $row['line']->id }}</small></td>
                                    <td class="px-4 py-3">{{ $row['line']->item?->satuan1?->nama ?? 'Belum diatur' }}</td>
                                    @foreach (['ordered', 'received', 'remaining'] as $key)
                                        <td class="px-4 py-3">{{ number_format($row[$key], 2, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($ready && !$progress['complete'] && in_array($salesOrder->status, ['approved', 'post'], true))
                @forelse ($loads as $loadLines)
                    @php
                        $load = $loadLines->first();
                        $previous = $receipts->where('load_barang_head_id', $load->load_id)->where('delivery_head_id', $load->delivery_id)->flatMap->lines->groupBy('barang_id');
                        $capacity = $loadLines->groupBy('barang_id')->map(fn ($lines, $itemId) => max(0, $lines->sum('qty') - ($previous->get($itemId)?->sum('qty') ?? 0)));
                    @endphp
                    @if ($capacity->sum() > 0)
                        <form method="POST" action="{{ route('delivery-receipts.store', $salesOrder) }}" class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                            @csrf
                            <input type="hidden" name="submission_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <input type="hidden" name="load_barang_head_id" value="{{ $load->load_id }}">
                            <input type="hidden" name="delivery_head_id" value="{{ $load->delivery_id }}">
                            <h2 class="text-lg font-semibold">Konfirmasi {{ $load->delivery_no }} · {{ $load->load_no }}</h2>
                            <p class="mt-2 text-sm text-gray-500">Isi jumlah yang benar-benar diterima pada penyerahan ini. Catatan tidak otomatis membatalkan sisa pesanan. Konfirmasi tersimpan tidak dapat diedit atau dihapus.</p>
                            <div class="mt-4 grid gap-4 md:grid-cols-2">
                                <label>Nama penerima
                                    <input name="recipient" required maxlength="150" class="mt-1 block w-full rounded-md border-gray-300" value="{{ old('recipient') }}">
                                </label>
                                <label>Waktu diterima (WIB)
                                    <input type="datetime-local" name="received_at" required max="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="mt-1 block w-full rounded-md border-gray-300">
                                </label>
                            </div>
                            <div class="mt-4 overflow-x-auto">
                                <table class="min-w-full"><thead><tr>
                                    <th class="px-3 py-2 text-left">Barang / Satuan</th>
                                    <th class="px-3 py-2 text-left">Sisa SO</th>
                                    <th class="px-3 py-2 text-left">Sisa Muatan untuk DO</th>
                                    <th class="px-3 py-2 text-left">Qty Diterima Sekarang</th>
                                </tr></thead><tbody>
                                    @foreach ($progress['rows'] as $index => $row)
                                        @if ($row['remaining'] > 0 && $capacity->get($row['line']->barang_id, 0) > 0)
                                            <tr>
                                                <td class="px-3 py-2">{{ $row['line']->item?->nama }} · {{ $row['line']->item?->satuan1?->nama }} <small>Detail #{{ $row['line']->id }}</small></td>
                                                <td class="px-3 py-2">{{ number_format($row['remaining'], 2, ',', '.') }}</td>
                                                <td class="px-3 py-2">{{ number_format($capacity->get($row['line']->barang_id), 2, ',', '.') }}</td>
                                                <td class="px-3 py-2">
                                                    <input type="hidden" name="lines[{{ $index }}][sales_order_detail_id]" value="{{ $row['line']->id }}">
                                                    <input type="number" name="lines[{{ $index }}][qty]" min="0" max="{{ min($row['remaining'], $capacity->get($row['line']->barang_id)) }}" step="0.01" value="0" required class="w-36 rounded-md border-gray-300">
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody></table>
                            </div>
                            <label class="mt-4 block">Catatan penerimaan / selisih
                                <textarea name="notes" maxlength="2000" class="mt-1 block w-full rounded-md border-gray-300">{{ old('notes') }}</textarea>
                            </label>
                            <button type="submit" class="mt-4 rounded-md bg-indigo-600 px-4 py-2 text-white">Simpan Konfirmasi Penerimaan</button>
                        </form>
                    @endif
                @empty
                    <p class="rounded-xl bg-white p-6">Belum ada muatan berstatus loaded untuk SO ini.</p>
                @endforelse
            @endif

            <div class="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold">Riwayat Konfirmasi Penerimaan</h2>
                @forelse ($receipts as $receipt)
                    <div class="mt-4 border-t border-gray-200 pt-4">
                        <p class="font-semibold">{{ $receipt->doc_no }}</p>
                        <p class="text-sm">{{ $receipt->received_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB · Penerima: {{ $receipt->recipient }} · Dicatat: {{ $receipt->createdBy?->name ?? 'User #'.$receipt->created_by }}</p>
                        <p class="text-sm">{{ $receipt->notes }}</p>
                        @foreach ($receipt->lines as $line)
                            @php($source = $salesOrder->details->firstWhere('id', $line->sales_order_detail_id))
                            <p class="text-sm">{{ $source?->item?->nama }} · {{ number_format((float) $line->qty, 2, ',', '.') }} {{ $source?->item?->satuan1?->nama }}</p>
                        @endforeach
                    </div>
                @empty
                    <p class="mt-3 text-sm text-gray-500">Belum ada konfirmasi. Transaksi lama tidak otomatis dianggap telah diterima.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
