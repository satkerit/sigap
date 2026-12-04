@php
    $statusColor = fn (\App\Enums\CaseStatusEnum $status) => match ($status) {
        \App\Enums\CaseStatusEnum::OPEN => 'sky',
        \App\Enums\CaseStatusEnum::IN_PROGRESS => 'amber',
        \App\Enums\CaseStatusEnum::PROBATION => 'violet',
        \App\Enums\CaseStatusEnum::CLOSED => 'green',
    };
    $rupiah = fn (float|int|null $value) => 'Rp '.number_format((float) $value, 0, ',', '.');
    $sortIcon = fn (string $field) => $this->sortField === $field
        ? ($this->sortDirection === 'asc' ? 'chevron-up' : 'chevron-down')
        : 'chevron-up-down';
@endphp

<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Kasus Pembiayaan Bermasalah</flux:heading>
            <flux:subheading>Daftar seluruh kasus yang menjadi kewenangan Anda.</flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (count($selectedIds) > 0)
                <flux:button variant="primary" icon="pencil-square" wire:click="openBatchModal">
                    Ubah {{ count($selectedIds) }} terpilih
                </flux:button>
                <flux:button variant="danger" icon="trash" wire:click="deleteSelected"
                    data-confirm="Hapus {{ count($selectedIds) }} kasus terpilih? Tindakan ini tidak dapat dibatalkan.">
                    Hapus terpilih
                </flux:button>
            @endif
            @if ($canCreate)
                <flux:button variant="primary" icon="plus" wire:click="create">Tambah Kasus</flux:button>
            @endif
            <flux:button variant="subtle" icon="arrow-path" wire:click="resetFilters">Reset Filter</flux:button>
        </div>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    @if (session('error'))
        <flux:callout color="red" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    {{-- Filter --}}
    <flux:card class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <flux:field>
            <flux:label>Pencarian</flux:label>
            <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Nama debitur / no. rekening" />
        </flux:field>

        <flux:field>
            <flux:label>Cabang</flux:label>
            <flux:select wire:model.live="branchFilter" placeholder="Semua cabang">
                <flux:select.option value="">Semua cabang</flux:select.option>
                @foreach ($branches as $branch)
                    <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field>
            <flux:label>Status</flux:label>
            <flux:select wire:model.live="statusFilter" placeholder="Semua status">
                <flux:select.option value="">Semua status</flux:select.option>
                @foreach ($statuses as $status)
                    <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field>
            <flux:label>Kategori Awal</flux:label>
            <flux:select wire:model.live="categoryFilter" placeholder="Semua kategori">
                <flux:select.option value="">Semua kategori</flux:select.option>
                @foreach ($categories as $category)
                    <flux:select.option value="{{ $category->value }}">{{ $category->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>

        <flux:field>
            <flux:label>PIC Legal</flux:label>
            <flux:select wire:model.live="picFilter" placeholder="Semua PIC">
                <flux:select.option value="">Semua PIC</flux:select.option>
                @foreach ($pics as $pic)
                    <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </flux:field>
    </flux:card>

    {{-- Tabel --}}
    <flux:card class="relative p-0">
        <div wire:loading.flex wire:target="search, branchFilter, statusFilter, categoryFilter, picFilter, sortBy, resetFilters, gotoPage, nextPage, previousPage"
            class="absolute inset-0 z-10 items-start justify-center rounded-lg bg-white/60 pt-24 dark:bg-neutral-900/60">
            <flux:text class="text-sm">Memperbarui daftar...</flux:text>
        </div>

        <flux:table :paginate="$cases" container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
            <flux:table.columns>
                <flux:table.column class="w-8">
                    <button type="button" class="flex items-center" wire:click="toggleSelectPage"
                        title="Pilih / kosongkan semua baris di halaman ini" aria-label="Pilih semua baris di halaman ini">
                        <flux:icon name="check-circle" variant="micro" class="text-neutral-400" />
                    </button>
                </flux:table.column>
                <flux:table.column :aria-sort="$this->sortField === 'account_number' ? ($this->sortDirection === 'asc' ? 'ascending' : 'descending') : 'none'">
                    <button type="button" class="flex items-center gap-1" wire:click="sortBy('account_number')">
                        No. Rekening <flux:icon :name="$sortIcon('account_number')" variant="micro" />
                    </button>
                </flux:table.column>
                <flux:table.column :aria-sort="$this->sortField === 'debtor_name' ? ($this->sortDirection === 'asc' ? 'ascending' : 'descending') : 'none'">
                    <button type="button" class="flex items-center gap-1" wire:click="sortBy('debtor_name')">
                        Debitur <flux:icon :name="$sortIcon('debtor_name')" variant="micro" />
                    </button>
                </flux:table.column>
                <flux:table.column class="hidden md:table-cell">Cabang</flux:table.column>
                <flux:table.column class="hidden md:table-cell">PIC Legal</flux:table.column>
                <flux:table.column class="hidden sm:table-cell" :aria-sort="$this->sortField === 'total_obligation' ? ($this->sortDirection === 'asc' ? 'ascending' : 'descending') : 'none'">
                    <button type="button" class="flex items-center gap-1" wire:click="sortBy('total_obligation')">
                        Total Kewajiban <flux:icon :name="$sortIcon('total_obligation')" variant="micro" />
                    </button>
                </flux:table.column>
                <flux:table.column>Status</flux:table.column>
                <flux:table.column class="hidden lg:table-cell">Target Selesai</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($cases as $case)
                    <flux:table.row :key="$case->id">
                        <flux:table.cell>
                            <flux:checkbox wire:model.live="selectedIds" value="{{ $case->id }}" aria-label="Pilih kasus {{ $case->debtor_name }}" />
                        </flux:table.cell>
                        <flux:table.cell class="font-mono text-xs">{{ $case->account_number }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="font-medium">{{ $case->debtor_name }}</div>
                            <div class="text-xs text-neutral-600 dark:text-neutral-400">{{ $case->akad_type }}</div>
                            <div class="mt-1 text-xs text-neutral-600 md:hidden dark:text-neutral-400">{{ $case->branch?->name ?? '-' }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="hidden md:table-cell">{{ $case->branch?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden md:table-cell">{{ $case->picLegal?->name ?? 'Belum ditugaskan' }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $rupiah($case->total_obligation) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge size="sm" :color="$statusColor($case->status)">{{ $case->status->label() }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell class="hidden lg:table-cell">{{ $case->target_completion_date?->translatedFormat('d M Y') ?? '-' }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="subtle" icon="arrow-right" :href="route('cases.show', $case)" wire:navigate aria-label="Buka kasus">
                                    <span class="hidden sm:inline">Buka</span>
                                </flux:button>
                                @if ($canUpdateAny)
                                    <flux:button size="sm" variant="subtle" icon="pencil-square" wire:click="edit({{ $case->id }})" aria-label="Ubah kasus" />
                                @endif
                                @if ($canDeleteAny)
                                    <flux:button size="sm" variant="subtle" icon="trash" wire:click="delete({{ $case->id }})"
                                        data-confirm="Hapus kasus {{ $case->account_number }} ({{ $case->debtor_name }})? Tindakan ini tidak dapat dibatalkan."
                                        aria-label="Hapus kasus" />
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="10" class="text-center text-neutral-600 dark:text-neutral-400">
                            Tidak ada kasus yang cocok dengan filter ini. Ubah kriteria atau tekan Reset Filter.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    {{-- Modal: Tambah / Ubah Kasus --}}
    <flux:modal wire:model="showFormModal" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Ubah Kasus' : 'Tambah Kasus' }}</flux:heading>
                <flux:subheading>Plafond awal pokok dan margin; outstanding berjalan dihitung otomatis dari pembayaran bertahap.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>No. Rekening</flux:label>
                    <flux:input wire:model="account_number" maxlength="30" />
                    <flux:error name="account_number" />
                </flux:field>
                <flux:field>
                    <flux:label>CIF</flux:label>
                    <flux:input wire:model="cif_number" maxlength="20" />
                    <flux:error name="cif_number" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Nama Debitur</flux:label>
                <flux:input wire:model="debtor_name" maxlength="150" />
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
                        <flux:select.option value="">Belum ditugaskan</flux:select.option>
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
                    <flux:input wire:model="akad_type" maxlength="50" placeholder="Murabahah / Ijarah / ..." />
                    <flux:error name="akad_type" />
                </flux:field>
                <flux:field>
                    <flux:label>Kategori Awal</flux:label>
                    <flux:select wire:model="form_initial_category" placeholder="Pilih kategori">
                        @foreach ($categories as $category)
                            <flux:select.option value="{{ $category->value }}">{{ $category->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="form_initial_category" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Plafond Pokok</flux:label>
                    <flux:input type="number" step="0.01" min="0" wire:model="os_pokok" />
                    <flux:error name="os_pokok" />
                </flux:field>
                <flux:field>
                    <flux:label>Plafond Margin</flux:label>
                    <flux:input type="number" step="0.01" min="0" wire:model="os_margin" />
                    <flux:error name="os_margin" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Target Selesai</flux:label>
                <flux:input type="date" wire:model="form_target_completion_date" />
                <flux:error name="form_target_completion_date" />
            </flux:field>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showFormModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal: Batch Ubah --}}
    <flux:modal wire:model="showBatchModal" class="w-full max-w-lg">
        <form wire:submit="saveBatch" class="space-y-4">
            <div>
                <flux:heading size="lg">Ubah {{ count($selectedIds) }} Kasus Terpilih</flux:heading>
                <flux:subheading>Kosongkan kolom yang tidak ingin diubah. Status mengikuti peta transisi yang sah.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Cabang</flux:label>
                    <flux:select wire:model="batch_branch_id" placeholder="Tidak diubah">
                        <flux:select.option value="">Tidak diubah</flux:select.option>
                        @foreach ($branches as $branch)
                            <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="batch_branch_id" />
                </flux:field>
                <flux:field>
                    <flux:label>PIC Legal</flux:label>
                    <flux:select wire:model="batch_pic_legal_id" placeholder="Tidak diubah">
                        <flux:select.option value="">Tidak diubah</flux:select.option>
                        @foreach ($pics as $pic)
                            <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="batch_pic_legal_id" />
                </flux:field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Status</flux:label>
                    <flux:select wire:model="batch_status" placeholder="Tidak diubah">
                        <flux:select.option value="">Tidak diubah</flux:select.option>
                        @foreach ($statuses as $status)
                            <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="batch_status" />
                </flux:field>
                <flux:field>
                    <flux:label>Target Selesai</flux:label>
                    <flux:input type="date" wire:model="batch_target_completion_date" />
                    <flux:error name="batch_target_completion_date" />
                </flux:field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showBatchModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveBatch">Terapkan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
