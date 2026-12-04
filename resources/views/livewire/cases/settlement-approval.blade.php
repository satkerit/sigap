@php
    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div>
        <flux:heading size="xl">Persetujuan Penyelesaian Cut-Loss</flux:heading>
        <flux:subheading>Tinjau dan setujui usulan penutupan kasus. Pengaju tidak dapat menyetujui pengajuannya sendiri.</flux:subheading>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <flux:card class="p-0">
        <div class="border-b border-neutral-200 px-4 py-4 sm:px-6 dark:border-neutral-700">
            <flux:heading size="sm">Menunggu Persetujuan ({{ $pending->total() }})</flux:heading>
        </div>

        <flux:table container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
            <flux:table.columns>
                <flux:table.column>Debitur</flux:table.column>
                <flux:table.column class="hidden md:table-cell">Cabang</flux:table.column>
                <flux:table.column class="hidden lg:table-cell">Pengaju (PIC)</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">Hasil</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">Recovery</flux:table.column>
                <flux:table.column>Cut-Loss</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($pending as $item)
                    <flux:table.row :key="$item->id">
                        <flux:table.cell>
                            <div class="font-medium">{{ $item->financingCase?->debtor_name }}</div>
                            <div class="font-mono text-xs text-neutral-600 dark:text-neutral-400">{{ $item->financingCase?->account_number }}</div>
                            <div class="mt-1 text-xs text-neutral-600 md:hidden dark:text-neutral-400">
                                {{ $item->financingCase?->branch?->name ?? '-' }} · {{ $item->outcome_type->label() }}
                            </div>
                        </flux:table.cell>
                        <flux:table.cell class="hidden md:table-cell">{{ $item->financingCase?->branch?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden lg:table-cell">{{ $item->financingCase?->picLegal?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $item->outcome_type->label() }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $rupiah($item->recovered_amount) }}</flux:table.cell>
                        <flux:table.cell>{{ $rupiah($item->cutloss_amount) }}</flux:table.cell>
                        <flux:table.cell>
                            @can('approve', $item)
                                <div class="flex gap-2">
                                    <flux:button size="sm" variant="primary" icon="check"
                                        wire:click="approve({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="approve"
                                        data-confirm="Setujui pengajuan ini dan tutup kasus?">
                                        <span class="hidden sm:inline">Setujui</span>
                                    </flux:button>
                                    <flux:button size="sm" variant="danger" icon="x-mark"
                                        wire:click="openRejectModal({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="openRejectModal">
                                        <span class="hidden sm:inline">Tolak</span>
                                    </flux:button>
                                </div>
                            @else
                                <flux:badge size="sm" color="zinc">Menunggu approver lain</flux:badge>
                            @endcan
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center text-sm text-neutral-600 dark:text-neutral-400">
                            Tidak ada pengajuan yang menunggu persetujuan. Pengajuan muncul setelah Legal Officer mengajukan kesepakatan pada sebuah kasus.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>

        @if ($pending->hasPages())
            <div class="border-t border-neutral-200 px-4 py-4 sm:px-6 dark:border-neutral-700">
                {{ $pending->links() }}
            </div>
        @endif
    </flux:card>

    <flux:card class="p-0">
        <div class="border-b border-neutral-200 px-4 py-4 sm:px-6 dark:border-neutral-700">
            <flux:heading size="sm">Riwayat Terbaru</flux:heading>
        </div>

        <flux:table container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
            <flux:table.columns>
                <flux:table.column>Debitur</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">Hasil</flux:table.column>
                <flux:table.column>Keputusan</flux:table.column>
                <flux:table.column class="hidden md:table-cell">Diputuskan Oleh</flux:table.column>
                <flux:table.column class="hidden lg:table-cell">Tanggal</flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($history as $item)
                    <flux:table.row :key="$item->id">
                        <flux:table.cell>
                            {{ $item->financingCase?->debtor_name }}
                            <div class="text-xs text-neutral-600 lg:hidden dark:text-neutral-400">{{ $item->updated_at->translatedFormat('d M Y') }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $item->outcome_type->label() }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$item->approval_status->value === 'APPROVED' ? 'green' : 'red'">
                                {{ $item->approval_status->label() }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="hidden md:table-cell">{{ $item->approver?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden lg:table-cell">{{ $item->updated_at->translatedFormat('d M Y H:i') }}</flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-8 text-center text-sm text-neutral-600 dark:text-neutral-400">Belum ada keputusan tercatat.</flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    {{-- Modal Tolak --}}
    <flux:modal wire:model="showRejectModal" class="w-full max-w-md">
        <form wire:submit="reject" class="space-y-4">
            <div>
                <flux:heading size="lg">Tolak Pengajuan</flux:heading>
                <flux:subheading>Berikan alasan penolakan agar pengaju dapat memperbaiki.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Catatan Penolakan</flux:label>
                <flux:textarea wire:model="rejectNotes" rows="3" />
                <flux:error name="rejectNotes" />
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showRejectModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="reject">Tolak Pengajuan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
