<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Kantor Cabang</flux:heading>
            <flux:subheading>Kelola daftar kantor cabang BPRS.</flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (count($selectedIds) > 0)
                <flux:button variant="primary" icon="pencil-square" wire:click="openBatchModal">
                    Ubah {{ count($selectedIds) }} terpilih
                </flux:button>
                <flux:button variant="danger" icon="trash" wire:click="deleteSelected"
                    wire:confirm="Hapus {{ count($selectedIds) }} cabang terpilih?">
                    Hapus terpilih
                </flux:button>
            @endif
            <flux:button variant="primary" icon="plus" wire:click="create">Tambah Cabang</flux:button>
        </div>
    </div>

    @if (session('status'))
        <flux:callout color="green" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    @if (session('error'))
        <flux:callout color="red" icon="exclamation-triangle">{{ session('error') }}</flux:callout>
    @endif

    <flux:card class="p-0">
        <flux:table container:class="px-4 sm:px-6" pagination:class="px-4 sm:px-6">
            <flux:table.columns>
                <flux:table.column class="w-8">
                    <button type="button" class="flex items-center" wire:click="toggleSelectPage"
                        title="Pilih / kosongkan semua cabang" aria-label="Pilih semua cabang">
                        <flux:icon name="check-circle" variant="micro" class="text-neutral-400" />
                    </button>
                </flux:table.column>
                <flux:table.column>Kode</flux:table.column>
                <flux:table.column>Nama Cabang</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">Jumlah Kasus</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">Jumlah Pengguna</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($branches as $branch)
                    <flux:table.row :key="$branch->id">
                        <flux:table.cell>
                            <flux:checkbox wire:model.live="selectedIds" value="{{ $branch->id }}" aria-label="Pilih cabang {{ $branch->name }}" />
                        </flux:table.cell>
                        <flux:table.cell class="font-mono text-xs">{{ $branch->code }}</flux:table.cell>
                        <flux:table.cell class="font-medium">{{ $branch->name }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $branch->financing_cases_count }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">{{ $branch->users_count }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex gap-2">
                                <flux:button size="sm" variant="subtle" icon="pencil" wire:click="edit({{ $branch->id }})"><span class="hidden sm:inline">Ubah</span></flux:button>
                                <flux:button size="sm" variant="danger" icon="trash"
                                    wire:click="delete({{ $branch->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="delete"
                                    wire:confirm="Hapus cabang {{ $branch->name }}?"><span class="hidden sm:inline">Hapus</span></flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="py-8 text-center text-sm text-neutral-600 dark:text-neutral-400">
                            Belum ada cabang. Tambahkan cabang pertama lewat tombol Tambah Cabang.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showModal" class="w-full max-w-md">
        <form wire:submit="{{ ! $editingId && count($selectedIds) > 0 ? 'saveBatch' : 'save' }}" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Ubah Cabang' : (count($selectedIds) > 0 ? 'Ubah Nama '.count($selectedIds).' Cabang' : 'Tambah Cabang') }}</flux:heading>
                <flux:subheading>{{ $editingId ? 'Isi kode unik dan nama cabang.' : (count($selectedIds) > 0 ? 'Batch ubah nama untuk '.count($selectedIds).' cabang terpilih.' : 'Isi kode unik dan nama cabang.') }}</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Kode Cabang</flux:label>
                <flux:input wire:model="code" placeholder="cth. KC-JKT" :disabled="! $editingId && count($selectedIds) > 0" />
                <flux:error name="code" />
            </flux:field>

            <flux:field>
                <flux:label>Nama Cabang</flux:label>
                <flux:input wire:model="name" placeholder="cth. Kantor Cabang Jakarta" />
                <flux:error name="name" />
            </flux:field>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save,saveBatch">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
