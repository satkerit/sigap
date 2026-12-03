<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Persetujuan Cut-Loss</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #111; }
        .kop { border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h1 { margin: 0; font-size: 16px; letter-spacing: 1px; }
        .kop p { margin: 2px 0; font-size: 10px; color: #444; }
        h2.title { text-align: center; font-size: 13px; text-decoration: underline; margin: 16px 0 4px; }
        .meta { text-align: center; font-size: 10px; color: #555; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.detail td { padding: 4px 6px; vertical-align: top; }
        table.detail td.label { width: 38%; color: #444; }
        table.detail td.sep { width: 2%; }
        table.grid th, table.grid td { border: 1px solid #999; padding: 5px 7px; }
        table.grid th { background: #f2f2f2; text-align: left; }
        .num { text-align: right; }
        .box { border: 1px solid #999; padding: 8px 10px; margin-bottom: 12px; }
        .box h3 { margin: 0 0 6px; font-size: 11px; }
        .sign td { text-align: center; padding-top: 46px; font-size: 10px; }
        .sign .line { border-top: 1px solid #111; padding-top: 4px; }
        .muted { color: #666; }
    </style>
</head>
<body>
    @php($settings = \App\Models\SystemSetting::allKeyed())
    <div class="kop">
        <h1>{{ $settings->get('app.name')?->value ?? config('app.name', 'SIGAP-BPRS') }}</h1>
        <p>{{ $settings->get('company.name')?->value ?? 'Unit Legal Corporate' }} - Penyelesaian Pembiayaan Bermasalah</p>
        @if ($settings->get('company.address')?->value)
            <p>{{ $settings->get('company.address')->value }}</p>
        @endif
        @if ($settings->get('company.phone')?->value || $settings->get('company.email')?->value)
            <p>{{ collect([$settings->get('company.phone')?->value, $settings->get('company.email')?->value])->filter()->implode(' | ') }}</p>
        @endif
    </div>

    <h2 class="title">LEMBAR PERSETUJUAN PENYELESAIAN PEMBIAYAAN BERMASALAH (CUT-LOSS)</h2>
    <div class="meta">Nomor: {{ \App\Models\SystemSetting::documentNumber('cutloss', (string) $case->account_number) }} | Tanggal cetak: {{ now()->translatedFormat($settings->get('document.date_format')?->value ?? 'd F Y') }}</div>

    <table class="detail">
        <tr><td class="label">Nama Debitur</td><td class="sep">:</td><td>{{ $case->debtor_name }}</td></tr>
        <tr><td class="label">Nomor Akad</td><td class="sep">:</td><td>{{ $case->account_number }}</td></tr>
        <tr><td class="label">Nomor CIF</td><td class="sep">:</td><td>{{ $case->cif_number }}</td></tr>
        <tr><td class="label">Kantor Cabang</td><td class="sep">:</td><td>{{ $case->branch?->name ?? '-' }}</td></tr>
        <tr><td class="label">PIC Legal</td><td class="sep">:</td><td>{{ $case->picLegal?->name ?? '-' }}</td></tr>
        <tr><td class="label">Jenis Akad</td><td class="sep">:</td><td>{{ $case->akad_type }}</td></tr>
        <tr><td class="label">Kategori Awal</td><td class="sep">:</td><td>{{ $case->initial_category?->label() }}</td></tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Uraian Kewajiban</th>
                <th class="num">Nilai (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Outstanding Pokok</td><td class="num">{{ number_format($calculation['pokok'], 0, ',', '.') }}</td></tr>
            <tr><td>Outstanding Margin</td><td class="num">{{ number_format($calculation['margin'], 0, ',', '.') }}</td></tr>
            <tr><td><strong>Total Kewajiban</strong></td><td class="num"><strong>{{ number_format($calculation['total_obligation'], 0, ',', '.') }}</strong></td></tr>
            <tr><td>Nilai Recovery Diterima</td><td class="num">{{ number_format($calculation['recovered_amount'], 0, ',', '.') }}</td></tr>
            <tr><td>Sisa Cut-Loss (dihapusbukukan)</td><td class="num">{{ number_format($calculation['cutloss_amount'], 0, ',', '.') }}</td></tr>
        </tbody>
    </table>

    <div class="box">
        <h3>Keputusan Penyelesaian</h3>
        <table class="detail">
            <tr><td class="label">Bentuk Penyelesaian</td><td class="sep">:</td><td>{{ $settlement->outcome_type?->label() }}</td></tr>
            <tr><td class="label">Tanggal Penyelesaian</td><td class="sep">:</td><td>{{ $settlement->settlement_date?->translatedFormat('d F Y') }}</td></tr>
            <tr><td class="label">Status Persetujuan</td><td class="sep">:</td><td>{{ $settlement->approval_status?->label() }}</td></tr>
            <tr><td class="label">Disetujui Oleh</td><td class="sep">:</td><td>{{ $settlement->approver?->name ?? '-' }}</td></tr>
            <tr><td class="label">Catatan</td><td class="sep">:</td><td>{{ $settlement->notes ?: '-' }}</td></tr>
        </table>
    </div>

    <p class="muted">Pengajuan disusun sesuai prinsip syariah (muqassah) dengan mengutamakan pemenuhan
        pokok terlebih dahulu, dan telah melalui tata kelola maker-checker-approver.</p>

    <table class="sign">
        <tr>
            <td width="33%">
                <div class="line">Pengaju (Maker)<br>{{ $case->picLegal?->name ?? '................' }}</div>
            </td>
            <td width="33%">
                <div class="line">Pemeriksa (Checker)<br>Head of Legal</div>
            </td>
            <td width="33%">
                <div class="line">Penyetuju (Approver)<br>{{ $settlement->approver?->name ?? '................' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
