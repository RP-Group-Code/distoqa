<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Surat {{ $letter->number }}</title>
    <style>
        body {
            margin: 0;
            padding: 24px 16px;
            background: #f1f5f9;
            color: #0f172a;
            font-family: system-ui, -apple-system, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            box-sizing: border-box;
        }
        .card {
            width: min(100%, 440px);
            background: #ffffff;
            border: 1px solid #d1fae5;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #d1fae5;
            color: #065f46;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        h1 {
            margin: 12px 0 6px 0;
            font-size: 20px;
        }
        p {
            margin: 0;
            color: #475569;
            font-size: 14px;
        }
        dl {
            margin: 20px 0 0 0;
            border-top: 1px solid #e2e8f0;
        }
        dt {
            margin-top: 12px;
            font-size: 12px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
        }
        dd {
            margin: 2px 0 0 0;
            font-size: 15px;
            font-weight: 600;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <main class="card">
        <span class="badge">Dokumen Valid</span>
        <h1>Surat Terverifikasi</h1>
        <p>Dokumen ini telah disetujui secara elektronik oleh Human Capital.</p>

        <dl>
            <dt>Nomor Surat</dt>
            <dd>{{ $letter->number }}</dd>

            <dt>Perusahaan</dt>
            <dd>{{ $letter->company_name }}</dd>

            <dt>Disetujui Oleh</dt>
            <dd>{{ $letter->approver_name }}</dd>

            <dt>Tanggal Persetujuan</dt>
            <dd>{{ $letter->approved_at?->copy()->locale('id')->translatedFormat('d F Y H:i') }}</dd>
        </dl>
    </main>
</body>
</html>
