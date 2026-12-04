@php
    use App\Enums\CaseStatusEnum;

    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $statusColor = fn (CaseStatusEnum $status) => match ($status) {
        CaseStatusEnum::OPEN => 'sky',
        CaseStatusEnum::IN_PROGRESS => 'amber',
        CaseStatusEnum::PROBATION => 'violet',
        CaseStatusEnum::CLOSED => 'green',
    };
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    {{-- Kepala halaman --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 space-y-1">
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('cases.index')" wire:navigate>Kasus</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $financingCase->account_number }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <flux:heading size="xl">{{ $financingCase->debtor_name }}</flux:heading>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <flux:badge size="sm" :color="$statusColor($financingCase->status)">{{ $financingCase->status->label() }}</flux:badge>
                <flux:text class="font-mono text-xs">{{ $financingCase->account_number }}</flux:text>
                <flux:text class="text-xs">CIF {{ $financingCase->cif_number ?? '-' }}</flux:text>
                <flux:text class="text-xs">{{ $financingCase->branch?->name }}</flux:text>
            </div>
        </div>

        <div class="flex w-full flex-wrap gap-2 sm:w-auto">
            @if ($canUpdate && $financingCase->status === CaseStatusEnum::OPEN)
                <flux:button variant="outline" icon="play" wire:click="startProgress" wire:loading.attr="disabled" wire:target="startProgress">Mulai Proses</flux:button>
            @endif
            @if ($canUpdate)
                <flux:button variant="outline" icon="arrows-right-left" wire:click="openStrategyModal">Ganti / Eskalasi Jalur</flux:button>
            @endif
            @if ($canCreateAction)
                <flux:button variant="primary" icon="plus" wire:click="openActionModal">Tambah Tahapan</flux:button>
            @endif
            @if ($canUpdate && $financingCase->status !== CaseStatusEnum::CLOSED && $outstanding['total'] > 0)
                <flux:button variant="outline" icon="banknotes" wire:click="openPaymentModal">Catat Pembayaran</flux:button>
            @endif
            @if ($canUpdate)
                <flux:button variant="outline" icon="pencil-square" wire:click="openCaseEdit">Ubah Kasus</flux:button>
            @endif
            @if ($canDelete)
                <flux:button variant="ghost" icon="trash" wire:click="deleteCase"
                    data-confirm="Hapus kasus {{ $financingCase->account_number }} ({{ $financingCase->debtor_name }})? Tindakan ini tidak dapat dibatalkan.">
                    Hapus Kasus
                </flux:button>
            @endif
            @if ($canSubmitSettlement && $financingCase->status !== CaseStatusEnum::CLOSED)
                <flux:button variant="outline" icon="scissors" wire:click="openSettlementModal">Ajukan Penyelesaian</flux:button>
            @endif
            @if ($settlement)
                <flux:button variant="ghost" icon="document-arrow-down"
                    :href="route('reports.settlement', $financingCase)" target="_blank" rel="noopener noreferrer">
                    Lembar Persetujuan (PDF)
                </flux:button>
            @endif
            @if ($settlement && $settlement->approval_status->value === 'APPROVED')
                <flux:button variant="ghost" icon="document-text"
                    :href="route('reports.berita-acara', $financingCase)" target="_blank" rel="noopener noreferrer">
                    Berita Acara (PDF)
                </flux:button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    @if (session('error'))
        <flux:callout color="red" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: info --}}
        <div class="min-w-0 space-y-6">
            <flux:card class="space-y-3">
                <flux:heading size="sm">Informasi Pembiayaan</flux:heading>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Jenis Akad</dt><dd class="min-w-0 break-words text-right font-medium">{{ $financingCase->akad_type ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Kategori Awal</dt><dd class="min-w-0 break-words text-right font-medium">{{ $financingCase->initial_category->label() }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="shrink-0 text-neutral-600 dark:text-neutral-400">PIC Legal</dt><dd class="min-w-0 break-words text-right font-medium">{{ $financingCase->picLegal?->name ?? 'Belum ditugaskan' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Target Selesai</dt><dd class="min-w-0 break-words text-right font-medium">{{ $financingCase->target_completion_date?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                </dl>
            </flux:card>

            {{-- Pencatatan outstanding: plafond awal, outstanding awal, outstanding berjalan --}}
            <flux:card class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <flux:heading size="sm">Outstanding &amp; Pembayaran</flux:heading>
                    <flux:badge size="sm" :color="$outstanding['total'] <= 0 ? 'green' : 'amber'">
                        {{ $outstanding['total'] <= 0 ? 'Lunas' : 'Berjalan' }}
                    </flux:badge>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs text-neutral-600 dark:text-neutral-400">
                        <span>Terbayar {{ $rupiah($outstanding['paid_total']) }}</span>
                        <span>{{ $outstanding['progress'] }}%</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700" role="progressbar"
                        aria-valuenow="{{ $outstanding['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $outstanding['progress'] }}%"></div>
                    </div>
                </div>

                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Plafond Awal Pokok</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $rupiah($outstanding['plafond_pokok']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Plafond Awal Margin</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $rupiah($outstanding['plafond_margin']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2 dark:border-neutral-700">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Outstanding Awal (masuk penanganan)</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $rupiah($outstanding['awal_total']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Sisa Pokok Berjalan</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $rupiah($outstanding['pokok']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Sisa Margin Berjalan</dt>
                        <dd class="text-right font-medium tabular-nums">{{ $rupiah($outstanding['margin']) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-neutral-200 pt-2 dark:border-neutral-700">
                        <dt class="shrink-0 text-neutral-600 dark:text-neutral-400">Total Sisa Outstanding</dt>
                        <dd class="text-right font-semibold tabular-nums">{{ $rupiah($outstanding['total']) }}</dd>
                    </div>
                </dl>

                <div class="space-y-2 border-t border-neutral-200 pt-3 dark:border-neutral-700">
                    <div class="flex items-center justify-between gap-2">
                        <flux:text class="text-xs font-medium uppercase tracking-wide text-neutral-500">Riwayat Pembayaran</flux:text>
                        @if ($canUpdate && $financingCase->status !== CaseStatusEnum::CLOSED)
                            <flux:button size="xs" variant="subtle" icon="plus" wire:click="openPaymentModal" aria-label="Catat pembayaran">
                                <span class="hidden sm:inline">Catat</span>
                            </flux:button>
                        @endif
                    </div>
                    @forelse ($payments as $payment)
                        <div class="rounded-lg border border-neutral-200 p-2.5 text-sm dark:border-neutral-700">
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 break-words font-medium">{{ $payment->payment_date->translatedFormat('d M Y') }}</span>
                                <div class="flex shrink-0 items-center gap-1">
                                    <span class="text-xs font-semibold tabular-nums">{{ $rupiah($payment->principal_amount + $payment->margin_amount) }}</span>
                                    @if ($canUpdate && $financingCase->status !== CaseStatusEnum::CLOSED)
                                        <flux:button size="xs" variant="subtle" icon="pencil-square" wire:click="openPaymentModal({{ $payment->id }})" aria-label="Ubah pembayaran" />
                                        <flux:button size="xs" variant="subtle" icon="trash" wire:click="deletePayment({{ $payment->id }})"
                                            data-confirm="Hapus pembayaran {{ $rupiah($payment->principal_amount + $payment->margin_amount) }} tanggal {{ $payment->payment_date->translatedFormat('d M Y') }}? Outstanding akan dikembalikan." aria-label="Hapus pembayaran" />
                                    @endif
                                </div>
                            </div>
                            <div class="mt-0.5 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-neutral-600 dark:text-neutral-400">
                                <span>Pokok: {{ $rupiah($payment->principal_amount) }}</span>
                                <span>Margin: {{ $rupiah($payment->margin_amount) }}</span>
                                @if ($payment->reference_no)<span>Ref: {{ $payment->reference_no }}</span>@endif
                            </div>
                            @if ($payment->notes)
                                <div class="mt-1 break-words text-xs text-neutral-500 dark:text-neutral-400">{{ $payment->notes }}</div>
                            @endif
                        </div>
                    @empty
                        <flux:text class="text-xs">Belum ada pembayaran tercatat.</flux:text>
                    @endforelse
                </div>
            </flux:card>

            <flux:card class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <flux:heading size="sm">Agunan</flux:heading>
                    @if ($canUpdate)
                        <flux:button size="sm" variant="subtle" icon="plus" wire:click="openCollateralModal" aria-label="Tambah agunan">
                            <span class="hidden sm:inline">Tambah</span>
                        </flux:button>
                    @endif
                </div>
                @forelse ($collaterals as $collateral)
                    <div class="rounded-lg border border-neutral-200 p-3 text-sm dark:border-neutral-700">
                        <div class="flex items-center justify-between gap-2">
                            <span class="min-w-0 break-words font-medium">{{ $collateral->type }}</span>
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($collateral->is_ayda)
                                    <flux:badge size="sm" color="violet">AYDA</flux:badge>
                                @endif
                                @if ($canUpdate)
                                    <flux:button size="xs" variant="subtle" icon="pencil-square" wire:click="openCollateralModal({{ $collateral->id }})" aria-label="Ubah agunan" />
                                    <flux:button size="xs" variant="subtle" icon="trash" wire:click="deleteCollateral({{ $collateral->id }})"
                                        data-confirm="Hapus agunan {{ $collateral->type }}?" aria-label="Hapus agunan" />
                                @endif
                            </div>
                        </div>
                        <div class="text-xs text-neutral-600 dark:text-neutral-400">Sertifikat: {{ $collateral->certificate_no ?? '-' }}</div>
                        <div class="mt-1 flex flex-wrap justify-between gap-x-4 text-xs">
                            <span>Nilai Pasar: {{ $rupiah($collateral->market_value) }}</span>
                            <span>Nilai Likuidasi: {{ $rupiah($collateral->liquidation_value) }}</span>
                        </div>
                    </div>
                @empty
                    <flux:text class="text-sm">Belum ada data agunan.</flux:text>
                @endforelse
            </flux:card>

            <flux:card class="space-y-3">
                <flux:heading size="sm">Riwayat Jalur Penyelesaian</flux:heading>
                <div class="space-y-2">
                    @forelse ($strategyHistory as $strategy)
                        <div class="rounded-lg border border-neutral-200 p-3 text-sm dark:border-neutral-700">
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0 break-words font-medium">{{ $strategy->method->label() }}</span>
                                <div class="flex shrink-0 items-center gap-1">
                                    <flux:badge size="sm" :color="$strategy->status === 'ACTIVE' ? 'green' : 'zinc'">{{ $strategy->status }}</flux:badge>
                                    @if ($canUpdate && $strategy->status !== 'ACTIVE')
                                        <flux:button size="xs" variant="subtle" icon="check-circle" wire:click="activateStrategy({{ $strategy->id }})" aria-label="Aktifkan jalur ini" title="Aktifkan jalur ini" />
                                    @endif
                                    @if ($canUpdate)
                                        <flux:button size="xs" variant="subtle" icon="trash" wire:click="deleteStrategy({{ $strategy->id }})"
                                            data-confirm="Hapus jalur {{ $strategy->method->label() }}?" aria-label="Hapus jalur" />
                                    @endif
                                </div>
                            </div>
                            <div class="text-xs text-neutral-600 dark:text-neutral-400">{{ $strategy->category->label() }}</div>
                            @if ($strategy->court_case_no)
                                <div class="text-xs text-neutral-600 dark:text-neutral-400">No. Perkara: {{ $strategy->court_case_no }} ({{ $strategy->court_name }})</div>
                            @endif
                            <div class="text-xs text-neutral-600 dark:text-neutral-400">Mulai: {{ $strategy->started_at?->translatedFormat('d M Y') ?? '-' }}</div>
                        </div>
                    @empty
                        <flux:text class="text-sm">Belum ada jalur penyelesaian.</flux:text>
                    @endforelse
                </div>
            </flux:card>

            @if ($settlement)
                <flux:card class="space-y-2">
                    <flux:heading size="sm">Ringkasan Penyelesaian</flux:heading>
                    <div class="flex justify-between text-sm"><span class="text-neutral-600 dark:text-neutral-400">Hasil</span><span class="font-medium">{{ $settlement->outcome_type->label() }}</span></div>
                    <div class="flex justify-between text-sm"><span class="text-neutral-600 dark:text-neutral-400">Recovery</span><span class="font-medium">{{ $rupiah($settlement->recovered_amount) }}</span></div>
                    <div class="flex justify-between text-sm"><span class="text-neutral-600 dark:text-neutral-400">Cut-Loss</span><span class="font-medium">{{ $rupiah($settlement->cutloss_amount) }}</span></div>
                    <div class="flex justify-between text-sm"><span class="text-neutral-600 dark:text-neutral-400">Status Persetujuan</span>
                        <flux:badge size="sm" :color="match ($settlement->approval_status->value) { 'APPROVED' => 'green', 'REJECTED' => 'red', default => 'amber' }">
                            {{ $settlement->approval_status->label() }}
                        </flux:badge>
                    </div>
                </flux:card>
            @endif
        </div>

        {{-- Kolom kanan: timeline --}}
        <flux:card class="space-y-4 lg:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <flux:heading size="sm">Timeline Gerak Aksi</flux:heading>
                    <flux:subheading>Kronologi tahapan penyelesaian kasus.</flux:subheading>
                </div>
                @if ($activeStrategy)
                    <flux:badge size="sm" color="green">Jalur aktif: {{ $activeStrategy->method->label() }}</flux:badge>
                @endif
            </div>

            <div class="space-y-4">
                @forelse ($timelineItems as $item)
                    <div class="relative border-l-2 border-neutral-200 pl-4 dark:border-neutral-700">
                        <div class="absolute -left-[7px] top-1.5 size-3 rounded-full bg-sky-600"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 break-words font-medium">{{ $item->stage_title }}</div>
                            <div class="flex shrink-0 items-center gap-1">
                                <flux:text class="text-xs">{{ $item->action_date?->translatedFormat('d M Y') }}</flux:text>
                                @can('update', $item)
                                    <flux:button size="xs" variant="subtle" icon="pencil-square" wire:click="openActionEdit({{ $item->id }})" aria-label="Ubah tahapan" />
                                @endcan
                                @can('delete', $item)
                                    <flux:button size="xs" variant="subtle" icon="trash" wire:click="deleteAction({{ $item->id }})"
                                        data-confirm="Hapus tahapan {{ $item->stage_title }}?" aria-label="Hapus tahapan" />
                                @endcan
                            </div>
                        </div>
                        <div class="text-xs text-neutral-600 dark:text-neutral-400">
                            {{ $item->stage_code ? $item->stage_code.' · ' : '' }}{{ $item->creator?->name }}
                            · {{ $item->resolutionStrategy?->method?->label() }}
                        </div>
                        @if ($item->description)
                            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-300">{{ $item->description }}</p>
                        @endif
                        <div class="mt-1 flex flex-wrap gap-3 text-xs text-neutral-600 dark:text-neutral-400">
                            @if ($item->legal_cost > 0)
                                <span>Biaya legal: {{ $rupiah($item->legal_cost) }}</span>
                            @endif
                            @if ($item->next_action_date)
                                <span>Tindak lanjut: {{ $item->next_action_date->translatedFormat('d M Y') }}</span>
                            @endif
                        </div>

                        @if ($item->documents->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($item->documents as $doc)
                                    @if (app(\App\Services\PrivateDocumentService::class)->exists($doc))
                                        <a href="{{ $this->signedUrl($doc) }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex max-w-full min-w-0 items-center gap-1 rounded-md border border-neutral-300 px-2 py-1 text-xs hover:bg-neutral-50 dark:border-neutral-600 dark:hover:bg-neutral-800">
                                            <flux:icon name="paper-clip" variant="micro" class="shrink-0" />
                                            <span class="truncate">{{ $doc->doc_type }} - {{ $doc->file_name }}</span>
                                        </a>
                                    @else
                                        <span title="Berkas tidak ditemukan di penyimpanan"
                                            class="inline-flex max-w-full min-w-0 items-center gap-1 rounded-md border border-dashed border-neutral-300 px-2 py-1 text-xs text-neutral-400 dark:border-neutral-600">
                                            <flux:icon name="document-magnifying-glass" variant="micro" class="shrink-0" />
                                            <span class="truncate">{{ $doc->doc_type }} - {{ $doc->file_name }} (berkas hilang)</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <flux:text class="text-sm">Belum ada catatan gerak aksi.</flux:text>
                @endforelse
            </div>
        </flux:card>
    </div>

    {{-- Modal: Tambah / Ubah Tahapan --}}
    <flux:modal wire:model="showActionModal" class="w-full max-w-xl">
        <form wire:submit="{{ $editingActionId ? 'updateAction' : 'saveAction' }}" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingActionId ? 'Ubah Tahapan Gerak Aksi' : 'Tambah Tahapan Gerak Aksi' }}</flux:heading>
                <flux:subheading>{{ $editingActionId ? 'Perbarui catatan tahapan; dokumen baru akan ditambahkan.' : 'Catat tahapan baru beserta bukti dokumen bila ada.' }}</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Jalur Penyelesaian</flux:label>
                <flux:select wire:model="strategyId" placeholder="Pilih jalur" :disabled="$editingActionId !== null">
                    @foreach ($strategyHistory as $strategy)
                        <flux:select.option value="{{ $strategy->id }}">
                            {{ $strategy->method->label() }} ({{ $strategy->status }})
                        </flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="strategyId" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Judul Tahapan</flux:label>
                    <flux:input wire:model="stage_title" placeholder="cth. Somasi Pertama" />
                    <flux:error name="stage_title" />
                </flux:field>
                <flux:field>
                    <flux:label>Kode Tahapan</flux:label>
                    <flux:input wire:model="stage_code" placeholder="cth. SOMASI-1" />
                    <flux:error name="stage_code" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Deskripsi</flux:label>
                <flux:textarea wire:model="description" rows="3" />
                <flux:error name="description" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:field>
                    <flux:label>Tanggal Aksi</flux:label>
                    <flux:input type="date" wire:model="action_date" />
                    <flux:error name="action_date" />
                </flux:field>
                <flux:field>
                    <flux:label>Tindak Lanjut</flux:label>
                    <flux:input type="date" wire:model="next_action_date" />
                    <flux:error name="next_action_date" />
                </flux:field>
                <flux:field>
                    <flux:label>Biaya Legal</flux:label>
                    <flux:input type="number" step="0.01" wire:model="legal_cost" placeholder="0" />
                    <flux:error name="legal_cost" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Jenis Dokumen</flux:label>
                    <flux:select wire:model="doc_type">
                        <flux:select.option value="BERITA_ACARA">Berita Acara</flux:select.option>
                        <flux:select.option value="SOMASI">Surat Somasi</flux:select.option>
                        <flux:select.option value="PUTUSAN">Putusan Pengadilan</flux:select.option>
                        <flux:select.option value="BUKTI_BAYAR">Bukti Pembayaran</flux:select.option>
                        <flux:select.option value="LAINNYA">Lainnya</flux:select.option>
                    </flux:select>
                    <flux:error name="doc_type" />
                </flux:field>
                <flux:field>
                    <flux:label>Dokumen Bukti</flux:label>
                    <flux:input type="file" wire:model="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" />
                    <flux:text class="text-xs">PDF, JPG, PNG, atau DOC/DOCX. Maksimal 10 MB.</flux:text>
                    <flux:error name="document" />
                </flux:field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showActionModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveAction, updateAction, document">Simpan Tahapan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Ganti / Eskalasi Jalur --}}
    <flux:modal wire:model="showStrategyModal" class="w-full max-w-lg">
        <form wire:submit="saveStrategy" class="space-y-4">
            <div>
                <flux:heading size="lg">Ganti / Eskalasi Jalur</flux:heading>
                <flux:subheading>Bila sudah ada jalur aktif, jalur lama akan ditandai ESCALATED.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Metode Penyelesaian</flux:label>
                <flux:select wire:model="method" placeholder="Pilih metode">
                    @foreach ($methods as $method)
                        <flux:select.option value="{{ $method->value }}">{{ $method->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="method" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Pengadilan</flux:label>
                    <flux:input wire:model="court_name" placeholder="cth. PN Jakarta Pusat" />
                    <flux:error name="court_name" />
                </flux:field>
                <flux:field>
                    <flux:label>Nomor Perkara</flux:label>
                    <flux:input wire:model="court_case_no" />
                    <flux:error name="court_case_no" />
                </flux:field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showStrategyModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveStrategy">Simpan Jalur</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Ajukan Penyelesaian --}}
    <flux:modal wire:model="showSettlementModal" class="w-full max-w-lg">
        <form wire:submit="saveSettlement" class="space-y-4">
            <div>
                <flux:heading size="lg">Ajukan Penyelesaian Kasus</flux:heading>
                <flux:subheading>Perhitungan cut-loss dilakukan otomatis (pokok dipenuhi lebih dahulu).</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nilai Recovery</flux:label>
                    <flux:input type="number" step="0.01" wire:model.live.debounce.500ms="recovered_amount" placeholder="0" />
                    <flux:error name="recovered_amount" />
                </flux:field>
                <flux:field>
                    <flux:label>Tanggal Penyelesaian</flux:label>
                    <flux:input type="date" wire:model="settlement_date" />
                    <flux:error name="settlement_date" />
                </flux:field>
            </div>

            @if ($calculation)
                <div class="rounded-lg border border-neutral-200 p-3 text-sm dark:border-neutral-700">
                    <div class="flex justify-between"><span class="text-neutral-600 dark:text-neutral-400">Total Kewajiban</span><span>{{ $rupiah($calculation['total_obligation']) }}</span></div>
                    <div class="flex justify-between"><span class="text-neutral-600 dark:text-neutral-400">Recovery</span><span>{{ $rupiah($calculation['recovered_amount']) }}</span></div>
                    <div class="flex justify-between font-semibold text-rose-700 dark:text-rose-400"><span>Sisa Cut-Loss</span><span>{{ $rupiah($calculation['cutloss_amount']) }}</span></div>
                    <div class="mt-1 flex justify-between text-xs text-neutral-600 dark:text-neutral-400"><span>Pokok terpulihkan</span><span>{{ $rupiah($calculation['recovered_pokok']) }}</span></div>
                    <div class="flex justify-between text-xs text-neutral-600 dark:text-neutral-400"><span>Margin terpulihkan</span><span>{{ $rupiah($calculation['recovered_margin']) }}</span></div>
                    <div class="mt-2">
                        <flux:badge size="sm" :color="$calculation['outcome_type']->value === 'LUNAS_PENUH' ? 'green' : 'amber'">
                            {{ $calculation['outcome_type']->label() }}
                        </flux:badge>
                    </div>
                </div>
            @endif

            <flux:field>
                <flux:label>Catatan</flux:label>
                <flux:textarea wire:model="settlement_notes" rows="3" />
                <flux:error name="settlement_notes" />
            </flux:field>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showSettlementModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="saveSettlement">Kirim Pengajuan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Ubah Kasus --}}
    <flux:modal wire:model="showCaseModal" class="w-full max-w-2xl">
        <form wire:submit="saveCase" class="space-y-4">
            <div>
                <flux:heading size="lg">Ubah Data Kasus</flux:heading>
                <flux:subheading>Perbarui informasi pembiayaan. Outstanding berjalan dihitung otomatis dari plafond dikurangi pembayaran bertahap.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nomor Rekening</flux:label>
                    <flux:input wire:model="account_number" />
                    <flux:error name="account_number" />
                </flux:field>
                <flux:field>
                    <flux:label>CIF</flux:label>
                    <flux:input wire:model="cif_number" />
                    <flux:error name="cif_number" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Nama Debitur</flux:label>
                <flux:input wire:model="debtor_name" />
                <flux:error name="debtor_name" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Cabang</flux:label>
                    <flux:select wire:model="form_branch_id" placeholder="Pilih cabang">
                        @foreach ($branches as $branch)
                            <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form_branch_id" />
                </flux:field>
                <flux:field>
                    <flux:label>PIC Legal</flux:label>
                    <flux:select wire:model="pic_legal_id" placeholder="Belum ditugaskan">
                        @foreach ($pics as $pic)
                            <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="pic_legal_id" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Jenis Akad</flux:label>
                    <flux:input wire:model="akad_type" placeholder="cth. Murabahah" />
                    <flux:error name="akad_type" />
                </flux:field>
                <flux:field>
                    <flux:label>Kategori Awal</flux:label>
                    <flux:select wire:model="form_initial_category">
                        @foreach ($categories as $category)
                            <flux:select.option value="{{ $category->value }}">{{ $category->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form_initial_category" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:field>
                    <flux:label>Plafond Pokok</flux:label>
                    <flux:input type="number" step="0.01" wire:model="form_plafond_pokok" />
                    <flux:error name="form_plafond_pokok" />
                </flux:field>
                <flux:field>
                    <flux:label>Plafond Margin</flux:label>
                    <flux:input type="number" step="0.01" wire:model="form_plafond_margin" />
                    <flux:error name="form_plafond_margin" />
                </flux:field>
                <flux:field>
                    <flux:label>Target Selesai</flux:label>
                    <flux:input type="date" wire:model="form_target_completion_date" />
                    <flux:error name="form_target_completion_date" />
                </flux:field>
            </div>
            <flux:text class="text-xs text-neutral-500 dark:text-neutral-400">
                Outstanding berjalan dihitung otomatis dari plafond dikurangi seluruh pembayaran bertahap.
            </flux:text>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showCaseModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveCase">Simpan Perubahan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Tambah / Ubah Agunan --}}
    <flux:modal wire:model="showCollateralModal" class="w-full max-w-lg">
        <form wire:submit="saveCollateral" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $collateralId ? 'Ubah Agunan' : 'Tambah Agunan' }}</flux:heading>
                <flux:subheading>Lengkapi data jaminan beserta nilai pasar dan likuidasinya.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Jenis Agunan</flux:label>
                    <flux:input wire:model="collateral_type" placeholder="cth. SHM / BPKB" />
                    <flux:error name="collateral_type" />
                </flux:field>
                <flux:field>
                    <flux:label>Nomor Sertifikat</flux:label>
                    <flux:input wire:model="certificate_no" />
                    <flux:error name="certificate_no" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nilai Pasar</flux:label>
                    <flux:input type="number" step="0.01" wire:model="market_value" />
                    <flux:error name="market_value" />
                </flux:field>
                <flux:field>
                    <flux:label>Nilai Likuidasi</flux:label>
                    <flux:input type="number" step="0.01" wire:model="liquidation_value" />
                    <flux:error name="liquidation_value" />
                </flux:field>
            </div>

            <flux:checkbox wire:model="is_ayda" label="Agunan sudah AYDA" />

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showCollateralModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveCollateral">Simpan Agunan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Catat / Ubah Pembayaran --}}
    <flux:modal wire:model="showPaymentModal" class="w-full max-w-lg">
        <form wire:submit="savePayment" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingPaymentId ? 'Ubah Pembayaran' : 'Catat Pembayaran' }}</flux:heading>
                <flux:subheading>Sisa outstanding akan langsung berkurang sesuai nominal pokok dan margin yang dibayarkan.</flux:subheading>
            </div>

            <div class="rounded-lg bg-neutral-50 p-3 text-xs dark:bg-neutral-800">
                <div class="flex justify-between"><span class="text-neutral-600 dark:text-neutral-400">Sisa Pokok</span><span class="font-medium tabular-nums">{{ $rupiah($outstanding['pokok']) }}</span></div>
                <div class="flex justify-between"><span class="text-neutral-600 dark:text-neutral-400">Sisa Margin</span><span class="font-medium tabular-nums">{{ $rupiah($outstanding['margin']) }}</span></div>
            </div>

            <flux:field>
                <flux:label>Tanggal Pembayaran</flux:label>
                <flux:input type="date" wire:model="payment_date" />
                <flux:error name="payment_date" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nominal Pokok</flux:label>
                    <flux:input type="number" step="0.01" min="0" wire:model="payment_principal" placeholder="0" />
                    <flux:error name="payment_principal" />
                </flux:field>
                <flux:field>
                    <flux:label>Nominal Margin</flux:label>
                    <flux:input type="number" step="0.01" min="0" wire:model="payment_margin" placeholder="0" />
                    <flux:error name="payment_margin" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Nomor Referensi</flux:label>
                <flux:input wire:model="payment_reference" placeholder="cth. No. Bukti Bayar / Transaksi" />
                <flux:error name="payment_reference" />
            </flux:field>

            <flux:field>
                <flux:label>Catatan</flux:label>
                <flux:textarea wire:model="payment_notes" rows="2" />
                <flux:error name="payment_notes" />
            </flux:field>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showPaymentModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="savePayment">Simpan Pembayaran</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
