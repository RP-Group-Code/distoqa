<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} {{ $transaction->doc_no }}</title>
    @php
        $approvalNotice = '!! Hasil cetak harus ditandatangani sekurang-kurangnya oleh penanggung jawab sebagai tanda pengesahan data.';
        $liabilityNotice = 'Segala bentuk kesalahan, kecurangan, dan kerugian ditanggung oleh penanda tangan.';
    @endphp
    <style>
        @page {
            size: A5 landscape;
            margin: 10mm 12mm 18mm;
            @bottom-center {
                content: "{{ $approvalNotice }}\a{{ $liabilityNotice }}";
                white-space: pre-line;
                font: 8pt/1.35 Arial, sans-serif;
                width: 100%;
                text-align: left;
                vertical-align: top;
                padding-top: 2mm;
            }
            @bottom-left { content: none; }
            @bottom-right { content: none; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font: 10pt/1.4 Arial, sans-serif; }
        h1, h2, p, dl, dd { margin: 0; }
        h1, h2 { font-size: 12pt; }
        h1 { text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        th { font-weight: 600; text-align: left; }
        .document { position: relative; }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-20deg);
            color: #111;
            opacity: 0.12;
            print-color-adjust: exact;
            font-size: clamp(36pt, 12vw, 70pt);
            font-weight: 700;
            line-height: 1.05;
            text-align: center;
            max-width: 80%;
            pointer-events: none;
            user-select: none;
        }
        .watermark-identity { margin-top: 0.3em; font-size: 0.32em; overflow-wrap: anywhere; }
        .document-header, .items, .document-footer { position: relative; }
        .document-header, .document-footer { display: flex; justify-content: space-between; gap: 6mm; }
        .document-header { margin-bottom: 4mm; }
        .metadata { width: 57mm; flex: 0 0 auto; }
        .metadata h1, .document-number { text-align: right; overflow-wrap: anywhere; }
        .metadata dl { display: grid; grid-template-columns: auto 1fr; gap: 0.5mm 3mm; margin-top: 2mm; }
        .metadata dd { text-align: right; overflow-wrap: anywhere; }
        .party { margin-top: 3mm; overflow-wrap: anywhere; }
        .items { border-bottom: 1px dashed; }
        .items thead { display: table-header-group; border-block: 1px dashed; }
        .items th, .items td { padding: 1mm 1.5mm; vertical-align: top; }
        .items tr { break-inside: avoid; }
        .delivery-heading { border-top: 1px dashed; break-after: avoid; }
        .item-name { overflow-wrap: anywhere; }
        .number { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .empty { text-align: center; }
        .document-footer { margin-top: 3mm; break-inside: avoid; }
        .signatures { display: flex; flex: 1; gap: 4mm; text-align: center; }
        .signature { flex: 1; }
        .signature-line { border-top: 1px solid; margin-top: 15mm; }
        .totals { width: 57mm; flex: 0 0 auto; }
        .totals th, .totals td { padding: 0.5mm 1mm; }
        .total { border-top: 1px dashed; font-weight: 700; }
        .print-toolbar { display: none; }
        .print-warning { margin-top: 5mm; padding-top: 1.5mm; border-top: 1px solid; font-size: 8pt; line-height: 1.35; }
        @media print {
            .watermark { position: fixed; font-size: 70pt; }
            .print-warning { display: none; }
            .document-header { margin-bottom: 2mm; }
            .items th, .items td { padding-block: .55mm; }
            .signature-line { margin-top: 12mm; }
        }
        @media screen {
            body { padding: 16px; background: #eef0f3; }
            .print-toolbar { display: flex; justify-content: flex-end; max-width: 210mm; margin: 0 auto 12px; }
            .print-toolbar button { padding: 8px 18px; border: 0; border-radius: 6px; background: #1f2937; color: #fff; font: inherit; cursor: pointer; }
            .document { max-width: 210mm; margin: auto; padding: 10mm 12mm; overflow-x: auto; background: white; box-shadow: 0 2px 12px #0002; }
            .document-header, .items, .document-footer { min-width: 145mm; }
        }
    </style>
</head>
<body>
    @php
        $money = fn ($value) => number_format($value, 2, ',', '.');
        $quantity = fn ($value) => rtrim(rtrim($money($value), '0'), ',');
    @endphp

    <div class="print-toolbar">
        <button type="button" onclick="window.print()">Cetak</button>
    </div>
    <main class="document">
        <div class="watermark" aria-hidden="true">
            <p>DistoQa</p>
            @if (filled($printerIdentity))
                <p class="watermark-identity">{{ $printerIdentity }}</p>
            @endif
        </div>
        <header class="document-header">
            <div>
                <h2>{{ config('app.name', 'DistoQA') }}</h2>
                @if ($branch)
                    <p>{{ $branch->nama }} ({{ $branch->kode }})</p>
                @endif
                @if ($isLoad)
                    <div class="party">
                        <p><strong>No. Kendaraan</strong> {{ $transaction->car?->plat_nomor ?? '—' }}</p>
                        <p><strong>Gudang</strong> {{ $transaction->warehouse?->nama ?? '—' }}</p>
                    </div>
                @elseif ($party)
                    <div class="party">
                        <p><strong>{{ $partyLabel }}</strong> {{ $party->nama }}</p>
                        @if ($party->alamat)
                            <p>{{ $party->alamat }}</p>
                        @endif
                    </div>
                @endif
            </div>
            <div class="metadata">
                <h1>{{ $title }}</h1>
                <p class="document-number">{{ $transaction->doc_no }}</p>
                <dl>
                    @if ($transaction->created_at)
                        <dt>Tanggal</dt><dd>{{ $transaction->created_at->format('d/m/Y') }}</dd>
                    @endif
                    @foreach ($references as $label => $value)
                        @if (filled($value))
                            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                        @endif
                    @endforeach
                    @if (filled($paymentTerm))
                        <dt>Termin</dt><dd>{{ $paymentTerm }} Hari</dd>
                    @endif
                    @if ($dueDate)
                        <dt>Jatuh Tempo</dt><dd>{{ \Illuminate\Support\Carbon::parse($dueDate)->format('d/m/Y') }}</dd>
                    @endif
                    @if ($status)
                        <dt>{{ $transaction->payment_status ? 'Pembayaran' : 'Status' }}</dt>
                        <dd>{{ \Illuminate\Support\Str::headline($status) }}</dd>
                    @endif
                    <dt>{{ $printerLabel }}</dt><dd>{{ $printerIdentity ?? '—' }}</dd>
                </dl>
            </div>
        </header>

        <table class="items">
            <thead>
                <tr>
                    <th scope="col">No.</th>
                    <th scope="col">Kode Barang / Nama Barang</th>
                    <th scope="col" class="number">Qty</th>
                    @if ($showAmounts)
                        <th scope="col" class="number">Harga Satuan</th>
                        <th scope="col" class="number">Diskon</th>
                        <th scope="col" class="number">Sub Total</th>
                    @endif
                </tr>
            </thead>
            @foreach ($lineGroups as $deliveryId => $group)
            <tbody>
                @if ($isLoad)
                    @php($source = $sources->get($deliveryId))
                    <tr class="delivery-heading">
                        <th colspan="3" scope="rowgroup">{{ $source?->doc_no ?? 'DO belum tercatat' }} — {{ $source?->salesOrder?->customer?->nama ?? 'Customer belum tercatat' }} — {{ $source?->salesOrder?->salesman?->nama ?? 'Salesman belum ditetapkan' }}</th>
                    </tr>
                @endif
                @foreach ($group as $line)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="item-name">{{ filled($line['code']) ? $line['code'].' - ' : '' }}{{ $line['name'] }} @if (!empty($line['source_so']))<small>({{ $line['source_so'] }})</small>@endif</td>
                        <td class="number">{{ $quantity($line['quantity']) }} {{ $line['unit'] }}</td>
                        @if ($showAmounts)
                            <td class="number">{{ $money($line['price']) }}</td>
                            <td class="number">{{ $quantity($line['discount_rate']) }}%</td>
                            <td class="number">{{ $money($line['subtotal']) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            @endforeach
            @if ($lines->isEmpty())
                <tbody><tr><td colspan="{{ $showAmounts ? 6 : 3 }}" class="empty">Belum ada detail barang.</td></tr></tbody>
            @endif
        </table>

        <footer class="document-footer">
            <div class="signatures">
                @foreach ($signatures as $label)
                    <div class="signature">
                        <p>{{ $label }}</p>
                        <div class="signature-line"></div>
                    </div>
                @endforeach
            </div>
            @if ($showAmounts)
                <table class="totals">
                    <tbody>
                        <tr><th scope="row">DPP</th><td class="number">{{ $money($lines->sum('dpp')) }}</td></tr>
                        <tr><th scope="row">Diskon</th><td class="number">{{ $money($lines->sum('discount')) }}</td></tr>
                        <tr><th scope="row">PPN</th><td class="number">{{ $money($lines->sum('tax')) }}</td></tr>
                        <tr class="total"><th scope="row">Total ({{ $currency }})</th><td class="number">{{ $money($lines->sum('total')) }}</td></tr>
                    </tbody>
                </table>
            @endif
        </footer>
        <aside class="print-warning" aria-label="Peringatan pengesahan">
            <p><strong>{{ $approvalNotice }}</strong></p>
            <p>{{ $liabilityNotice }}</p>
        </aside>
    </main>
</body>
</html>
