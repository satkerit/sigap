<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Berita Acara Penyelesaian</title>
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
        .sign td { text-align: center; padding-top: 46px; font-size: 10px; }
        .sign .line { border-top: 1px solid #111; padding-top: 4px; }
        .muted { color: #666; }
        .stage { font-weight: bold; }
        .stage-meta { color: #666; font-size: 10px; }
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

    <h2 class="title">BERITA ACARA PENYELESAIAN PEMBIAYAAN BERMASALAH</h2>
    <div class="meta">Nomor: {{ \App\Models\SystemSetting::documentNumber('berita_acara', (string) $case->account_number) }} | Tanggal cetak: {{ now()->translatedFormat($settings->get('document.date_format')?->value ?? 'd F Y') }}</div>

    <p>Pada hari ini, {{ now()->translatedFormat('l, d F Y') }}, telah diselesaikan pembiayaan bermasalah
        dengan rincian sebagai berikut:</p>

    <table class="detail">
        <tr><td class="label">Nama Debitur</td><td class="sep">:</td><td>{{ $case->debtor_name }}</td></tr>
        <tr><td class="label">Nomor Akad</td><td class="sep">:</td><td>{{ $case->account_number }}</td></tr>
        <tr><td class="label">Nomor CIF</td><td class="sep">:</td><td>{{ $case->cif_number }}</td></tr>
        <tr><td class="label">Kantor Cabang</td><td class="sep">:</td><td>{{ $case->branch?->name ?? '-' }}</td></tr>
        <tr><td class="label">PIC Legal</td><td class="sep">:</td><td>{{ $case->picLegal?->name ?? '-' }}</td></tr>
        <tr><td class="label">Status Kasus</td><td class="sep">:</td><td>{{ $case->status?->label() }}</td></tr>
    </table>

    <h3>1. Kronologi Gerak Aksi</h3>
    <table class="grid">
        <thead>
            <tr>
                <th width="14%">Tanggal</th>
                <th width="20%">Jalur</th>
                <th>Tahapan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($case->resolutionStrategies as $strategy)
                @foreach ($strategy->actionLogs as $log)
                    <tr>
                        <td>{{ $log->action_date?->format('d/m/Y') }}</td>
                        <td>{{ $strategy->method?->label() }}</td>
                        <td>
                            <span class="stage">{{ $log->stage_title }}</span>
                            @if ($log->description)
                                <div class="stage-meta">{{ $log->description }}</div>
                            @endif
                            <div class="stage-meta">oleh {{ $log->creator?->name ?? '-' }}</div>
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="3" class="muted">Belum ada catatan gerak aksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($settlement)
        <h3>2. Rincian Penyelesaian</h3>
        <table class="grid">
            <tbody>
                <tr><td>Bentuk Penyelesaian</td><td class="num">{{ $settlement->outcome_type?->label() }}</td></tr>
                <tr><td>Nilai Recovery Diterima (Rp)</td><td class="num">{{ number_format((float) $settlement->recovered_amount, 0, ',', '.') }}</td></tr>
                <tr><td>Sisa Cut-Loss (Rp)</td><td class="num">{{ number_format((float) $settlement->cutloss_amount, 0, ',', '.') }}</td></tr>
                <tr><td>Tanggal Penyelesaian</td><td class="num">{{ $settlement->settlement_date?->translatedFormat('d F Y') }}</td></tr>
                <tr><td>Disetujui Oleh</td><td class="num">{{ $settlement->approver?->name ?? '-' }}</td></tr>
            </tbody>
        </table>
    @endif

    <p>Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>

    <table class="sign">
        <tr>
            <td width="50%">
                <div class="line">PIC Legal<br>{{ $case->picLegal?->name ?? '................' }}</div>
            </td>
            <td width="50%">
                <div class="line">Penyetuju<br>{{ $settlement?->approver?->name ?? '................' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
