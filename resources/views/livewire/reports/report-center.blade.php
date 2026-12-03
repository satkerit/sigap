@php
    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Laporan & Ekspor</flux:heading>
        <flux:subheading>Unduh rekap kinerja Legal Corporate dan daftar kasus sesuai periode & cabang.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    {{-- Filter --}}
    <flux:card class="space-y-4">
        <div class="grid gap-4 md:grid-cols-3">
            <flux:field>
                <flux:label>Tanggal Mulai</flux:label>
                <flux:input type="date" wire:model.live="startDate" />
            </flux:field>

            <flux:field>
                <flux:label>Tanggal Akhir</flux:label>
                <flux:input type="date" wire:model.live="endDate" />
            </flux:field>

            <flux:field>
                <flux:label>Kantor Cabang</flux:label>
                @if ($isOverseer)
                    <flux:select wire:model.live="branchId">
                        <flux:select.option value="">Semua Cabang</flux:select.option>
                        @foreach ($branches as $branch)
                            <flux:select.option :value="$branch->id">{{ $branch->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @else
                    <flux:input :value="$branches->first()?->name ?? 'Tidak ada cabang'" disabled readonly />
                    <flux:text class="text-xs">Akun Anda hanya dapat mengakses data cabang ini.</flux:text>
                @endif
            </flux:field>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button variant="primary" icon="table-cells"
                :href="route('reports.cases', ['branch_id' => $isOverseer ? $branchId : null, 'start' => $startDate, 'end' => $endDate])"
                target="_blank" rel="noopener noreferrer">
                Unduh Daftar Kasus (Excel)
            </flux:button>
            <flux:button variant="outline" icon="chart-bar"
                :href="route('reports.performance', ['branch_id' => $isOverseer ? $branchId : null])"
                target="_blank" rel="noopener noreferrer">
                Unduh Kinerja Legal (Excel)
            </flux:button>
        </div>
    </flux:card>

    {{-- Ringkasan KPI pada periode terpilih --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Portofolio Bermasalah', 'value' => $rupiah($summary['total_portfolio']), 'icon' => 'banknotes'],
            ['label' => 'Recovery Bulan Ini', 'value' => $rupiah($summary['recovery_this_month']), 'icon' => 'arrow-trending-up'],
            ['label' => 'Rasio Penyelesaian', 'value' => number_format($summary['completion_ratio'], 1).'%', 'icon' => 'check-badge'],
            ['label' => 'Total Sisa Cut-Loss', 'value' => $rupiah($summary['total_cutloss']), 'icon' => 'scissors'],
        ] as $card)
            <flux:card class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <flux:text class="text-xs font-medium">{{ $card['label'] }}</flux:text>
                    <flux:icon :name="$card['icon']" variant="mini" class="size-5 text-neutral-600 dark:text-neutral-400" />
                </div>
                <flux:heading size="xl">{{ $card['value'] }}</flux:heading>
            </flux:card>
        @endforeach
    </div>

    {{-- Rekap per cabang --}}
    <flux:card class="p-0">
        <div class="border-b border-neutral-200 px-4 py-4 sm:px-6 dark:border-neutral-700">
            <flux:heading size="sm">Rekap per Kantor Cabang</flux:heading>
        </div>

        <flux:table container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
            <flux:table.columns>
                <flux:table.column>Cabang</flux:table.column>
                <flux:table.column>Total Kasus</flux:table.column>
                <flux:table.column>Selesai</flux:table.column>
                <flux:table.column>Recovery</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($perBranch as $row)
                    <flux:table.row :key="$row['branch']->id">
                        <flux:table.cell>{{ $row['branch']->name }}</flux:table.cell>
                        <flux:table.cell>{{ $row['total_cases'] }}</flux:table.cell>
                        <flux:table.cell>{{ $row['closed_cases'] }}</flux:table.cell>
                        <flux:table.cell>{{ $rupiah($row['recovery']) }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="4" class="text-center text-neutral-600 dark:text-neutral-400">Belum ada data cabang pada periode ini.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:callout icon="information-circle">
        Lembar Persetujuan Cut-Loss dan Berita Acara Penyelesaian dapat diunduh dalam format PDF
        dari halaman workspace masing-masing kasus.
    </flux:callout>
</div>
