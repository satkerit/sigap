@php
    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Pemantauan Masa Probation</flux:heading>
        <flux:subheading>Pantau angsuran bulan 1 sampai {{ $months }} hasil restrukturisasi; tutup kasus setelah seluruh angsuran lunas.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    @if (session('error'))
        <flux:callout color="red" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($cases as $case)
            @php
                $paidCount = $case->probationMonitorings->where('is_paid', true)->count();
                $eligible = $case->probationMonitorings->count() >= $months && $paidCount === $months;
            @endphp
            <flux:card class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <flux:heading size="sm" class="break-words">{{ $case->debtor_name }}</flux:heading>
                        <flux:text class="break-all font-mono text-xs">{{ $case->account_number }}</flux:text>
                        <flux:text class="text-xs">{{ $case->branch?->name }} · PIC: {{ $case->picLegal?->name ?? '-' }}</flux:text>
                    </div>
                    <flux:badge size="sm" color="violet" class="shrink-0">Probation</flux:badge>
                </div>

                <div class="flex justify-between gap-4 text-sm">
                    <span class="shrink-0 text-neutral-600 dark:text-neutral-400">Total Kewajiban</span>
                    <span class="min-w-0 break-words text-right font-medium">{{ $rupiah($case->total_obligation) }}</span>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <flux:text class="text-xs font-medium">Checklist Angsuran</flux:text>
                        <flux:badge size="sm" :color="$eligible ? 'green' : 'amber'">{{ $paidCount }}/{{ $months }} Lunas</flux:badge>
                    </div>

                    @foreach (range(1, $months) as $month)
                        @php $record = $case->probationMonitorings->firstWhere('month_no', $month); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-neutral-200 px-3 py-2 text-sm dark:border-neutral-700">
                            <div class="flex min-w-0 items-center gap-2">
                                <flux:icon :name="$record?->is_paid ? 'check-circle' : 'clock'" variant="mini"
                                    class="shrink-0 {{ $record?->is_paid ? 'text-emerald-700 dark:text-emerald-400' : 'text-neutral-600 dark:text-neutral-400' }}" />
                                <span class="truncate">Angsuran Bulan {{ $month }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($record?->is_paid)
                                    <flux:text class="text-xs text-neutral-600 dark:text-neutral-400">
                                        {{ $record->paid_at?->translatedFormat('d M Y') }} · {{ $record->verifier?->name }}
                                    </flux:text>
                                @endif
                                @if ($record)
                                    <flux:button size="sm" :variant="$record->is_paid ? 'ghost' : 'primary'"
                                        wire:click="togglePaid({{ $record->id }})"
                                        wire:loading.attr="disabled" wire:target="togglePaid({{ $record->id }})">
                                        {{ $record->is_paid ? 'Batal' : 'Tandai Lunas' }}
                                    </flux:button>
                                @else
                                    <flux:text class="text-xs text-neutral-600 dark:text-neutral-400">Belum dibuat</flux:text>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <flux:button variant="filled" icon="check-badge" class="w-full"
                    :disabled="! $eligible"
                    wire:click="close({{ $case->id }})"
                    data-confirm="Tutup kasus sebagai Kembali Lancar?">
                    Tutup sebagai Kembali Lancar
                </flux:button>
                @unless ($eligible)
                    <flux:text class="text-xs">
                        Tombol aktif setelah seluruh {{ $months }} angsuran ditandai lunas.
                        Saat ini {{ $paidCount }} dari {{ $months }} lunas.
                    </flux:text>
                @endunless
            </flux:card>
        @empty
            <flux:card class="lg:col-span-2">
                <flux:text class="text-sm">Tidak ada kasus dalam masa pemantauan saat ini.</flux:text>
                <flux:text class="text-xs">Kasus masuk daftar ini setelah kesepakatan restrukturisasi disetujui.</flux:text>
            </flux:card>
        @endforelse
    </div>

    @if ($cases->hasPages())
        <div>
            {{ $cases->links() }}
        </div>
    @endif
</div>
