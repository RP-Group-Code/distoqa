@php
    $logoFile = public_path(config('letters.logo_path', 'images/logo-distoqa.png'));
    $logoSrc = is_file($logoFile)
        ? 'data:'.(mime_content_type($logoFile) ?: 'image/png').';base64,'.base64_encode(file_get_contents($logoFile))
        : null;
    $formCode = trim((string) config('letters.form_code'));
    $branch = trim((string) config('letters.company_branch'));
    $address = trim((string) config('letters.company_address'));
    $phone = trim((string) config('letters.company_phone'));
    $fax = trim((string) config('letters.company_fax'));
    $website = trim((string) config('letters.company_website'));
    $priority = trim((string) config('letters.priority_label'));
    $letterDate = $letter->created_at?->copy()->locale('id')->translatedFormat('d F Y');
    $approvedDate = $letter->approved_at?->copy()->locale('id')->translatedFormat('d F Y H:i');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $letter->number }} - {{ $letter->subject }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 18mm 18mm 18mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            color: #111111;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
        }
        .sheet {
            width: 100%;
            background: #ffffff;
        }
        .form-code {
            text-align: right;
            font-size: 7.5pt;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .letterhead {
            width: 100%;
            border-collapse: collapse;
        }
        .letterhead td {
            vertical-align: middle;
        }
        .logo-cell {
            width: 78px;
            text-align: left;
            padding-right: 10px;
        }
        .logo-img {
            max-width: 72px;
            max-height: 62px;
        }
        .logo-spacer {
            width: 78px;
        }
        .company-cell {
            text-align: center;
        }
        .company-name {
            font-size: 15.5pt;
            font-weight: bold;
            letter-spacing: 0.2px;
            margin: 0 0 2px 0;
            text-transform: uppercase;
        }
        .company-branch {
            font-size: 8.5pt;
            font-weight: bold;
            margin: 0 0 1px 0;
            text-transform: uppercase;
        }
        .company-contact {
            font-size: 7.5pt;
            line-height: 1.3;
            margin: 0;
        }
        .priority-row {
            margin-top: 6px;
            text-align: right;
        }
        .priority-box {
            display: inline-block;
            border: 2px solid #000000;
            padding: 2px 26px;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin-right: 12%;
        }
        .double-rule {
            margin: 8px 0 14px 0;
            border-top: 2.5px solid #000000;
            border-bottom: 1px solid #000000;
            height: 4px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table td {
            vertical-align: top;
            font-size: 9.5pt;
        }
        .meta-left {
            width: 58%;
            padding-right: 14px;
        }
        .meta-right {
            width: 42%;
            padding-left: 10px;
        }
        .meta-fields {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-fields td {
            padding: 1px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 68px;
        }
        .meta-sep {
            width: 10px;
        }
        .meta-date {
            margin-bottom: 10px;
        }
        .recipient-block p {
            margin: 0 0 2px 0;
        }
        .recipient-name {
            font-weight: bold;
        }
        .recipient-place {
            text-decoration: underline;
        }
        .leave-summary {
            margin: 12px 0;
            padding: 8px 10px;
            border: 1px solid #333333;
            font-size: 9.5pt;
        }
        .body-content {
            text-align: justify;
            font-size: 10pt;
            line-height: 1.5;
            margin: 10px 0 24px 0;
        }
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .signatures-table td {
            width: 50%;
            vertical-align: top;
            font-size: 9.5pt;
        }
        .sig-left {
            text-align: left;
            padding-right: 20px;
        }
        .sig-right {
            text-align: center;
            padding-left: 20px;
        }
        .sig-title {
            margin: 0 0 6px 0;
            font-weight: bold;
        }
        .sig-image-box {
            height: 76px;
            margin: 4px 0;
        }
        .sig-image {
            max-height: 72px;
            max-width: 180px;
        }
        .sig-name {
            font-weight: bold;
            margin: 4px 0 0 0;
            text-decoration: underline;
        }
        .approval-box {
            display: inline-block;
            border: 1px solid #1f2937;
            padding: 8px 14px;
            text-align: center;
            min-width: 185px;
        }
        .approval-label {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #065f46;
            margin: 0 0 4px 0;
        }
        .qr-image {
            width: 92px;
            height: 92px;
            display: block;
            margin: 0 auto 4px auto;
        }
        .approval-company {
            font-size: 8pt;
            font-weight: bold;
            margin: 2px 0 1px 0;
        }
        .approval-name {
            font-size: 9pt;
            font-weight: bold;
            margin: 0;
            text-decoration: underline;
        }
        .approval-time {
            font-size: 7pt;
            color: #374151;
            margin: 2px 0 0 0;
        }
        .print-toolbar {
            display: none;
        }
        @if ($print)
        @media screen {
            body {
                background: #eef0f3;
                padding: 16px;
            }
            .print-toolbar {
                display: flex;
                justify-content: flex-end;
                gap: 8px;
                max-width: 210mm;
                margin: 0 auto 12px auto;
            }
            .print-toolbar button,
            .print-toolbar a {
                padding: 8px 16px;
                border: 0;
                border-radius: 6px;
                font: inherit;
                font-size: 9.5pt;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
            }
            .btn-print {
                background: #1f2937;
                color: #ffffff;
            }
            .btn-back {
                background: #ffffff;
                color: #1f2937;
                border: 1px solid #d1d5db;
            }
            .sheet {
                max-width: 210mm;
                min-height: 297mm;
                margin: 0 auto;
                padding: 14mm 16mm;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.12);
            }
        }
        @endif
        @media print {
            .print-toolbar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    @if ($print)
        <div class="print-toolbar">
            <button type="button" class="btn-print" onclick="window.print()">Cetak</button>
            <button type="button" class="btn-back" onclick="window.close()">Tutup</button>
        </div>
    @endif

    <div class="sheet">
        @if ($formCode !== '')
            <div class="form-code">{{ $formCode }}</div>
        @endif

        <table class="letterhead">
            <tr>
                @if ($logoSrc)
                    <td class="logo-cell">
                        <img src="{{ $logoSrc }}" alt="Logo" class="logo-img">
                    </td>
                @endif
                <td class="company-cell">
                    <p class="company-name">{{ $letter->company_name }}</p>
                    @if ($branch !== '')
                        <p class="company-branch">{{ $branch }}</p>
                    @endif
                    @if ($address !== '')
                        <p class="company-contact">{{ $address }}</p>
                    @endif
                    @if ($phone !== '')
                        <p class="company-contact">Telepon : {{ $phone }}</p>
                    @endif
                    @if ($fax !== '')
                        <p class="company-contact">Facsimile : {{ $fax }}</p>
                    @endif
                    @if ($website !== '')
                        <p class="company-contact">Website : {{ $website }}</p>
                    @endif
                </td>
                @if ($logoSrc)
                    <td class="logo-spacer"></td>
                @endif
            </tr>
        </table>

        @if ($priority !== '')
            <div class="priority-row">
                <span class="priority-box">{{ $priority }}</span>
            </div>
        @endif

        <div class="double-rule"></div>

        <table class="meta-table">
            <tr>
                <td class="meta-left">
                    <table class="meta-fields">
                        <tr>
                            <td class="meta-label">Nomor</td>
                            <td class="meta-sep">:</td>
                            <td>{{ $letter->number }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Lampiran</td>
                            <td class="meta-sep">:</td>
                            <td>{{ $letter->attachment ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Perihal</td>
                            <td class="meta-sep">:</td>
                            <td>{{ $letter->subject }}</td>
                        </tr>
                    </table>
                </td>
                <td class="meta-right">
                    <p class="meta-date">{{ $letterDate }}</p>
                    <div class="recipient-block">
                        <p>Kepada Yth.</p>
                        <p class="recipient-name">{{ $letter->recipient }}</p>
                        <p>Di <span class="recipient-place">Tempat</span></p>
                    </div>
                </td>
            </tr>
        </table>

        @if ($letter->type === 'cuti' && $letter->leave_start && $letter->leave_end)
            <div class="leave-summary">
                <strong>Periode Izin / Cuti:</strong>
                {{ $letter->leave_start->copy()->locale('id')->translatedFormat('d F Y') }}
                s/d
                {{ $letter->leave_end->copy()->locale('id')->translatedFormat('d F Y') }}
            </div>
        @endif

        <div class="body-content">{!! nl2br(e($letter->body)) !!}</div>

        <table class="signatures-table">
            <tr>
                <td class="sig-left">
                    <p class="sig-title">Pemohon,</p>
                    <div class="sig-image-box">
                        <img src="data:image/png;base64,{{ $letter->signature_png }}" alt="Tanda tangan pemohon" class="sig-image">
                    </div>
                    <p class="sig-name">{{ $letter->creator_name }}</p>
                </td>
                <td class="sig-right">
                    @if ($letter->status === 'approved' && $qr)
                        <div class="approval-box">
                            <p class="approval-label">Approved · Disetujui Elektronik</p>
                            <img src="{{ $qr }}" alt="QR Persetujuan HC" class="qr-image">
                            <p class="approval-company">{{ $letter->company_name }}</p>
                            <p class="approval-name">{{ $letter->approver_name }}</p>
                            @if ($approvedDate)
                                <p class="approval-time">{{ $approvedDate }}</p>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
