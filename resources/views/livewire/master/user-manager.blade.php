<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Pengguna</flux:heading>
            <flux:subheading>Kelola akun, role, dan penempatan cabang.</flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (count($selectedIds) > 0)
                <flux:button variant="primary" icon="pencil-square" wire:click="openBatchModal">
                    Ubah {{ count($selectedIds) }} terpilih
                </flux:button>
                <flux:button variant="danger" icon="trash" wire:click="deleteSelected"
                    data-confirm="Hapus {{ count($selectedIds) }} pengguna terpilih?">
                    Hapus terpilih
                </flux:button>
            @endif
            <flux:button variant="primary" icon="plus" wire:click="create">Tambah Pengguna</flux:button>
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
                        title="Pilih / kosongkan semua pengguna" aria-label="Pilih semua pengguna">
                        <flux:icon name="check-circle" variant="micro" class="text-neutral-400" />
                    </button>
                </flux:table.column>
                <flux:table.column>Nama</flux:table.column>
                <flux:table.column class="hidden md:table-cell">Email</flux:table.column>
                <flux:table.column>Role</flux:table.column>
                <flux:table.column class="hidden lg:table-cell">Cabang</flux:table.column>
                <flux:table.column class="hidden sm:table-cell">2FA</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($users as $user)
                    <flux:table.row :key="$user->id">
                        <flux:table.cell>
                            <flux:checkbox wire:model.live="selectedIds" value="{{ $user->id }}" aria-label="Pilih pengguna {{ $user->name }}" />
                        </flux:table.cell>
                        <flux:table.cell class="font-medium">
                            {{ $user->name }}
                            <div class="font-normal text-xs text-neutral-600 md:hidden dark:text-neutral-400">{{ $user->email }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="hidden md:table-cell text-xs">{{ $user->email }}</flux:table.cell>
                        <flux:table.cell>{{ $user->getRoleNames()->first() ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden lg:table-cell">{{ $user->branch?->name ?? '-' }}</flux:table.cell>
                        <flux:table.cell class="hidden sm:table-cell">
                            <flux:badge size="sm" :color="$user->two_factor_secret ? 'green' : 'zinc'">
                                {{ $user->two_factor_secret ? 'Aktif' : 'Nonaktif' }}
                            </flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex gap-2">
                                <flux:button size="sm" variant="subtle" icon="pencil" wire:click="edit({{ $user->id }})"><span class="hidden sm:inline">Ubah</span></flux:button>
                                <flux:button size="sm" variant="danger" icon="trash"
                                    wire:click="delete({{ $user->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="delete"
                                    data-confirm="Hapus pengguna {{ $user->name }}?"><span class="hidden sm:inline">Hapus</span></flux:button>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center text-sm text-neutral-600 dark:text-neutral-400">
                            Belum ada pengguna. Tambahkan pengguna pertama lewat tombol Tambah Pengguna.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showModal" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</flux:heading>
                <flux:subheading>Biarkan kata sandi kosong bila tidak ingin mengubahnya.</flux:subheading>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Nama</flux:label>
                    <flux:input wire:model="name" />
                    <flux:error name="name" />
                </flux:field>
                <flux:field>
                    <flux:label>Email</flux:label>
                    <flux:input type="email" wire:model="email" />
                    <flux:error name="email" />
                </flux:field>
            </div>

            <flux:field>
                <flux:label>Kata Sandi</flux:label>
                <flux:input type="password" wire:model="password" :placeholder="$editingId ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter'" />
                <flux:error name="password" />
            </flux:field>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:field>
                    <flux:label>Role</flux:label>
                    <flux:select wire:model="role" placeholder="Pilih role">
                        @foreach ($roles as $roleName)
                            <flux:select.option value="{{ $roleName }}">{{ $roleName }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="role" />
                </flux:field>
                <flux:field>
                    <flux:label>Cabang</flux:label>
                    <flux:select wire:model="branch_id" placeholder="Tanpa cabang (pusat)">
                        <flux:select.option value="">Tanpa cabang (pusat)</flux:select.option>
                        @foreach ($branches as $branch)
                            <flux:select.option value="{{ $branch->id }}">{{ $branch->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="branch_id" />
                </flux:field>
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showBatchModal" class="w-full max-w-md">
        <form wire:submit="saveBatch" class="space-y-4">
            <div>
                <flux:heading size="lg">Ubah {{ count($selectedIds) }} Pengguna Terpilih</flux:heading>
                <flux:subheading>Kosongkan kolom yang tidak ingin diubah.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Role</flux:label>
                <flux:select wire:model="batch_role" placeholder="Tidak diubah">
                    <flux:select.option value="">Tidak diubah</flux:select.option>
                    @foreach ($roles as $roleName)
                        <flux:select.option value="{{ $roleName }}">{{ $roleName }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="batch_role" />
            </flux:field>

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

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showBatchModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveBatch">Terapkan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
