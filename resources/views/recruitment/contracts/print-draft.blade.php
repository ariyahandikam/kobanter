<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Draft Kontrak {{ $contract->contract_number }} — {{ $organization }}</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 20mm; }
        body { font-family: "Times New Roman", Georgia, serif; color: #111; line-height: 1.55; font-size: 11.5pt; margin: 0; padding: 20px; background: #eef1f5; }
        .sheet { max-width: 210mm; margin: 0 auto; background: #fff; padding: 18mm 20mm; box-shadow: 0 6px 24px rgba(0,0,0,.08); }
        .toolbar { max-width: 210mm; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; font-family: system-ui, sans-serif; }
        .btn { padding: 8px 16px; border-radius: 6px; border: 1px solid #1e3a5f; background: #1e3a5f; color: #fff; text-decoration: none; cursor: pointer; font-size: 13px; }
        .btn-sec { background: #fff; color: #1e3a5f; }
        .header { text-align: center; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 18px; }
        .header h1 { font-size: 14pt; margin: 0; text-transform: uppercase; letter-spacing: .5px; }
        .header p { margin: 3px 0 0; font-size: 10.5pt; }
        .title { text-align: center; margin-bottom: 16px; }
        .title h2 { font-size: 12.5pt; margin: 0; text-transform: uppercase; text-decoration: underline; }
        .title .no { font-size: 10.5pt; margin-top: 3px; }
        table.meta { width: 100%; border-collapse: collapse; margin: 10px 0 14px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.meta td:first-child { width: 190px; }
        .clauses { white-space: pre-wrap; margin: 14px 0 22px; text-align: justify; }
        .signatures { display: flex; justify-content: space-between; margin-top: 30px; page-break-inside: avoid; }
        .sig-box { width: 44%; text-align: center; }
        .sig-space { height: 74px; display: flex; align-items: center; justify-content: center; color: #888; font-size: 9pt; }
        .materai { border: 1px dashed #888; padding: 6px 12px; display: inline-block; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: none; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('recruitment.contracts.show', $contract) }}" class="btn btn-sec">&larr; Kembali ke Detail Kontrak</a>
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
    </div>

    <div class="sheet">
        <div class="header">
            <h1>{{ $organization }}</h1>
            <p>Dokumen Resmi Kemitraan Operasional Angkutan Umum</p>
        </div>

        <div class="title">
            <h2>{{ $contract->contract_type }}</h2>
            <div class="no">Nomor: <strong>{{ $contract->contract_number }}</strong></div>
        </div>

        <p>Pada hari ini, tanggal <strong>{{ $contract->effective_from->translatedFormat('d F Y') }}</strong>, bertempat di Kantor {{ $organization }}, yang bertanda tangan di bawah ini:</p>

        <table class="meta">
            <tr>
                <td><strong>PIHAK PERTAMA</strong></td>
                <td>: {{ $signatoryName }} ({{ $signatoryTitle }}) bertindak untuk dan atas nama <strong>{{ $organization }}</strong>.</td>
            </tr>
            <tr>
                <td><strong>PIHAK KEDUA (Mitra Driver)</strong></td>
                <td>: <strong>{{ $contract->user?->name }}</strong></td>
            </tr>
            <tr>
                <td>Nomor Induk / Akun</td>
                <td>: {{ $contract->user?->identity_number ?? '(Diterbitkan saat aktivasi)' }} / {{ $contract->user?->username }}</td>
            </tr>
            <tr>
                <td>Nomor HP / SIM</td>
                <td>: {{ $contract->user?->phone ?? '-' }} / {{ $contract->user?->profile?->driver_license_number ?? $contract->application?->driver_license_number ?? '-' }}</td>
            </tr>
            <tr>
                <td>Alamat Domisili</td>
                <td>: {{ $contract->user?->profile?->address ?? $contract->application?->address ?? '-' }}</td>
            </tr>
            <tr>
                <td>Trayek / Penugasan</td>
                <td>: {{ $contract->route_info ?? 'Sesuai penugasan operasional KOBANTER' }}</td>
            </tr>
            <tr>
                <td>Masa Berlaku Perjanjian</td>
                <td>: <strong>{{ $contract->effective_from->translatedFormat('d F Y') }}</strong> sampai dengan <strong>{{ $contract->effective_until->translatedFormat('d F Y') }}</strong></td>
            </tr>
        </table>

        <p>Kedua belah pihak sepakat untuk mengikatkan diri dalam perjanjian kemitraan Mitra Driver dengan ketentuan sebagai berikut:</p>

        <div class="clauses">{{ $contract->terms_snapshot }}</div>

        <p>Demikian perjanjian ini dibuat dalam rangkap 2 (dua) bermaterai cukup dan ditandatangani oleh kedua belah pihak dalam keadaan sadar tanpa paksaan.</p>

        <div class="signatures">
            <div class="sig-box">
                <div><strong>PIHAK PERTAMA</strong></div>
                <div>{{ $signatoryTitle }}</div>
                <div class="sig-space">&nbsp;</div>
                <div><strong><u>{{ $signatoryName }}</u></strong></div>
            </div>
            <div class="sig-box">
                <div><strong>PIHAK KEDUA</strong></div>
                <div>Mitra Driver</div>
                <div class="sig-space"><span class="materai">Materai Rp10.000</span></div>
                <div><strong><u>{{ $contract->user?->name }}</u></strong></div>
            </div>
        </div>
    </div>
</body>
</html>
