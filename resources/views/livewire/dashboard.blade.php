@php
    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');

    $recoveryBranches = $perBranch->filter(fn ($row) => $row['recovery'] > 0)->sortByDesc('recovery')->values();
    $routeDistribution = $perCategory->filter(fn ($row) => $row['total'] > 0)->values();
    $routeColors = ['#075985', '#0284c7', '#0369a1'];
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Dashboard KPI</flux:heading>
        <flux:subheading>Ringkasan penyelesaian pembiayaan bermasalah per {{ now()->translatedFormat('d M Y') }}.</flux:subheading>
    </div>

    {{-- Angka pokok: satu angka utama, tiga pendukung --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <flux:card class="space-y-3 lg:row-span-2">
            <flux:text class="text-xs font-medium">Total Portofolio Bermasalah</flux:text>
            <flux:heading size="xl">{{ $rupiah($summary['total_portfolio']) }}</flux:heading>
            <flux:separator />
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1">
                    <flux:text class="text-xs">Kasus aktif</flux:text>
                    <div class="text-lg font-semibold tabular-nums">{{ number_format($summary['active_cases'], 0, ',', '.') }}</div>
                </div>
                <div class="space-y-1">
                    <flux:text class="text-xs">Kasus selesai</flux:text>
                    <div class="text-lg font-semibold tabular-nums">{{ number_format($summary['closed_cases'], 0, ',', '.') }}</div>
                </div>
            </div>
            <flux:progress :value="$summary['completion_ratio']" color="sky" class="mt-1" />
            <flux:text class="text-xs">
                {{ number_format($summary['completion_ratio'], 1, ',', '.') }}% dari
                {{ number_format($summary['total_cases'], 0, ',', '.') }} kasus berstatus selesai.
            </flux:text>
        </flux:card>

        <flux:card class="space-y-1">
            <flux:text class="text-xs font-medium">Recovery Bulan Ini</flux:text>
            <flux:heading size="lg">{{ $rupiah($summary['recovery_this_month']) }}</flux:heading>
            <flux:text class="text-xs">
                @if ($summary['recovery_this_month'] > 0)
                    Akumulasi kesepakatan disetujui periode {{ now()->translatedFormat('F Y') }}.
                @else
                    Belum ada kesepakatan yang disetujui pada {{ now()->translatedFormat('F Y') }}.
                @endif
            </flux:text>
        </flux:card>

        <flux:card class="space-y-1">
            <flux:text class="text-xs font-medium">Total Sisa Cut-Loss</flux:text>
            <flux:heading size="lg">{{ $rupiah($summary['total_cutloss']) }}</flux:heading>
            <flux:text class="text-xs">
                Akumulasi seluruh kesepakatan yang disetujui.
            </flux:text>
        </flux:card>
    </div>

    {{-- Grafik: satu pertanyaan per grafik --}}
    <div class="grid gap-4 lg:grid-cols-5">
        <flux:card class="lg:col-span-3">
            <flux:heading size="sm">Cabang mana yang paling banyak memulihkan pembiayaan?</flux:heading>
            <flux:subheading>Total recovery dari kesepakatan yang disetujui, urut terbesar.</flux:subheading>

            @if ($recoveryBranches->isEmpty())
                <div class="mt-4 flex h-72 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-neutral-300 px-4 text-center dark:border-neutral-700">
                    <flux:text class="text-sm font-medium">Belum ada recovery yang disetujui.</flux:text>
                    <flux:text class="text-xs">Grafik terisi setelah kesepakatan pada sebuah kasus disetujui approver.</flux:text>
                </div>
            @else
                <div class="mt-4"
                    x-data="{
                        chart: null,
                        init() {
                            const dark = document.documentElement.classList.contains('dark');
                            const fmt = (v) => 'Rp ' + new Intl.NumberFormat('id-ID').format(v);

                            this.chart = new ApexCharts($refs.el, {
                                chart: {
                                    type: 'bar',
                                    height: {{ max(180, $recoveryBranches->count() * 56 + 40) }},
                                    toolbar: { show: false },
                                    fontFamily: 'Instrument Sans, sans-serif',
                                    foreColor: dark ? '#a3a3a3' : '#525252',
                                    background: 'transparent',
                                },
                                series: [{ name: 'Recovery', data: @js($recoveryBranches->pluck('recovery')->map(fn ($v) => (float) $v)->all()) }],
                                plotOptions: {
                                    bar: { horizontal: true, borderRadius: 4, borderRadiusApplication: 'end', barHeight: '55%' },
                                },
                                dataLabels: { enabled: false },
                                xaxis: {
                                    categories: @js($recoveryBranches->pluck('branch.name')->all()),
                                    labels: { formatter: (v) => 'Rp ' + new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 }).format(v) },
                                    axisBorder: { show: false },
                                    axisTicks: { show: false },
                                },
                                yaxis: {
                                    labels: { style: { fontSize: '12px' }, maxWidth: 180 },
                                },
                                grid: { borderColor: dark ? '#404040' : '#e5e5e5', strokeDashArray: 4, xaxis: { lines: { show: true } }, yaxis: { lines: { show: false } }, padding: { right: 16 } },
                                tooltip: { y: { formatter: fmt } },
                                colors: ['#0284c7'],
                            });
                            this.chart.render();
                        },
                        destroy() { this.chart?.destroy(); }
                    }"
                    x-init="init()"
                >
                    <div x-ref="el" class="w-full"></div>
                </div>
            @endif
        </flux:card>

        <flux:card class="lg:col-span-2">
            <flux:heading size="sm">Jalur penyelesaian mana yang paling sering dipakai?</flux:heading>
            <flux:subheading>Jumlah kasus unik per jalur penyelesaian.</flux:subheading>

            @if ($routeDistribution->isEmpty())
                <div class="mt-4 flex h-64 flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-neutral-300 px-4 text-center dark:border-neutral-700">
                    <flux:text class="text-sm font-medium">Belum ada strategi penyelesaian tercatat.</flux:text>
                    <flux:text class="text-xs">Distribusi tampil setelah Legal Officer menetapkan jalur pada sebuah kasus.</flux:text>
                </div>
            @else
                <div class="mt-4"
                    x-data="{
                        chart: null,
                        init() {
                            const dark = document.documentElement.classList.contains('dark');

                            this.chart = new ApexCharts($refs.el, {
                                chart: {
                                    type: 'donut',
                                    height: 260,
                                    fontFamily: 'Instrument Sans, sans-serif',
                                    foreColor: dark ? '#a3a3a3' : '#525252',
                                    background: 'transparent',
                                },
                                series: @js($routeDistribution->pluck('total')->all()),
                                labels: @js($routeDistribution->pluck('label')->all()),
                                colors: @js($routeColors),
                                stroke: { colors: [dark ? '#171717' : '#ffffff'], width: 2 },
                                legend: {
                                    position: 'bottom',
                                    horizontalAlign: 'left',
                                    fontSize: '12px',
                                    itemMargin: { horizontal: 8, vertical: 4 },
                                    markers: { size: 6, offsetX: -2 },
                                    labels: { colors: dark ? '#a3a3a3' : '#525252' },
                                },
                                plotOptions: {
                                    pie: {
                                        expandOnClick: false,
                                        donut: {
                                            size: '58%',
                                            labels: {
                                                show: true,
                                                name: { show: false },
                                                value: {
                                                    show: true,
                                                    fontSize: '20px',
                                                    fontWeight: 600,
                                                    color: dark ? '#fafafa' : '#171717',
                                                    formatter: (v) => new Intl.NumberFormat('id-ID').format(v),
                                                },
                                                total: {
                                                    show: true,
                                                    label: 'Kasus',
                                                    fontSize: '11px',
                                                    color: dark ? '#a3a3a3' : '#525252',
                                                    formatter: (w) => new Intl.NumberFormat('id-ID').format(
                                                        w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                                                    ),
                                                },
                                            },
                                        },
                                    },
                                },
                                dataLabels: { enabled: false },
                                tooltip: { y: { formatter: (v) => new Intl.NumberFormat('id-ID').format(v) + ' kasus' } },
                            });
                            this.chart.render();
                        },
                        destroy() { this.chart?.destroy(); }
                    }"
                    x-init="init()"
                >
                    <div x-ref="el" class="w-full"></div>
                </div>
            @endif
        </flux:card>
    </div>

    {{-- Leaderboard & Agenda --}}
    <div class="grid gap-4 lg:grid-cols-3">
        <flux:card class="p-0 lg:col-span-2">
            <div class="space-y-1 border-b border-neutral-200 px-4 py-4 sm:px-6 dark:border-neutral-700">
                <flux:heading size="sm">Leaderboard Kinerja Legal Corporate</flux:heading>
                <flux:subheading>Peringkat PIC berdasarkan nilai recovery.</flux:subheading>
            </div>

            <flux:table container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
                <flux:table.columns>
                    <flux:table.column>PIC Legal</flux:table.column>
                    <flux:table.column align="end" class="hidden sm:table-cell">Kasus</flux:table.column>
                    <flux:table.column align="end" class="hidden sm:table-cell">Selesai</flux:table.column>
                    <flux:table.column align="end" class="hidden md:table-cell">Recovery</flux:table.column>
                    <flux:table.column align="end">SLA</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($perPic as $row)
                        <flux:table.row :key="$row['user']->id">
                            <flux:table.cell>
                                <div class="font-medium">{{ $row['user']->name }}</div>
                                <div class="text-xs text-neutral-600 dark:text-neutral-400">{{ $row['user']->branch?->name ?? '-' }}</div>
                                <div class="text-xs tabular-nums text-neutral-600 sm:hidden dark:text-neutral-400">
                                    {{ $row['total_cases'] }} kasus · {{ $row['completed_cases'] }} selesai
                                </div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="hidden tabular-nums sm:table-cell">{{ $row['total_cases'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="hidden tabular-nums sm:table-cell">{{ $row['completed_cases'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="hidden tabular-nums md:table-cell">{{ $row['recovery'] > 0 ? $rupiah($row['recovery']) : '-' }}</flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:badge size="sm" :color="$row['sla_compliance'] >= 90 ? 'emerald' : ($row['sla_compliance'] >= 70 ? 'amber' : 'rose')">
                                    {{ number_format($row['sla_compliance'], 0) }}%
                                </flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="text-center text-neutral-600 dark:text-neutral-400">
                                Belum ada akun Legal Officer dengan cabang. Tambahkan PIC pada modul Manajemen User.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

        <flux:card>
            <flux:heading size="sm">Agenda 7 Hari ke Depan</flux:heading>
            <flux:subheading>Jadwal sidang &amp; jatuh tempo tindak lanjut.</flux:subheading>

            <div class="mt-4 space-y-3">
                @forelse ($agenda as $item)
                    <div wire:key="agenda-{{ $item->id }}" class="flex items-start gap-3 rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                        <div class="w-10 shrink-0 text-center">
                            <div class="text-lg font-semibold leading-tight tabular-nums">{{ $item->next_action_date?->format('d') }}</div>
                            <div class="text-xs text-neutral-600 dark:text-neutral-400">{{ $item->next_action_date?->translatedFormat('M') }}</div>
                        </div>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium">{{ $item->stage_title }}</div>
                            <div class="truncate text-xs text-neutral-600 dark:text-neutral-400">
                                {{ $item->resolutionStrategy?->financingCase?->debtor_name ?? '-' }}
                                &middot; {{ $item->resolutionStrategy?->financingCase?->branch?->name ?? '-' }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center gap-1 rounded-lg border border-dashed border-neutral-300 px-4 py-6 text-center dark:border-neutral-700">
                        <flux:text class="text-sm font-medium">Tidak ada agenda dalam 7 hari ke depan.</flux:text>
                        <flux:text class="text-xs">Jadwal muncul dari tanggal tindak lanjut yang diisi pada gerak aksi kasus.</flux:text>
                    </div>
                @endforelse
            </div>
        </flux:card>
    </div>
</div>
