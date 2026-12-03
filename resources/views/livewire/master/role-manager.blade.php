<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <flux:heading size="xl">Role &amp; Permission</flux:heading>
            <flux:subheading>Atur peran pengguna beserta hak akses yang melekat.</flux:subheading>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (count($selectedIds) > 0)
                <flux:button variant="primary" icon="pencil-square" wire:click="openBatchModal">
                    Ubah izin {{ count($selectedIds) }} terpilih
                </flux:button>
                <flux:button variant="danger" icon="trash" wire:click="deleteSelected"
                    wire:confirm="Hapus {{ count($selectedIds) }} role terpilih?">
                    Hapus terpilih
                </flux:button>
            @endif
            <flux:button variant="primary" icon="plus" wire:click="create">Tambah Role</flux:button>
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
                        title="Pilih / kosongkan semua role" aria-label="Pilih semua role">
                        <flux:icon name="check-circle" variant="micro" class="text-neutral-400" />
                    </button>
                </flux:table.column>
                <flux:table.column>Role</flux:table.column>
                <flux:table.column>Jumlah Izin</flux:table.column>
                <flux:table.column>Pengguna</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($roles as $role)
                    <flux:table.row :key="$role->id">
                        <flux:table.cell>
                            <flux:checkbox wire:model.live="selectedIds" value="{{ $role->id }}" aria-label="Pilih role {{ $role->name }}" />
                        </flux:table.cell>
                        <flux:table.cell class="font-medium">
                            {{ $role->name }}
                            @if (in_array($role->name, $systemRoles, true))
                                <flux:badge size="sm" color="amber" class="ml-2">Sistem</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $role->permissions_count }} izin</flux:table.cell>
                        <flux:table.cell>{{ $role->users_count }} pengguna</flux:table.cell>
                        <flux:table.cell>
                            <div class="flex gap-2">
                                <flux:button size="sm" variant="subtle" icon="pencil" wire:click="edit({{ $role->id }})"><span class="hidden sm:inline">Ubah</span></flux:button>
                                @if (! in_array($role->name, $systemRoles, true))
                                    <flux:button size="sm" variant="danger" icon="trash"
                                        wire:click="delete({{ $role->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="delete"
                                        wire:confirm="Hapus role {{ $role->name }}?"><span class="hidden sm:inline">Hapus</span></flux:button>
                                @endif
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="5" class="py-8 text-center text-sm text-neutral-600 dark:text-neutral-400">
                            Belum ada role. Tambahkan role pertama lewat tombol Tambah Role.
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </flux:card>

    <flux:modal wire:model="showModal" class="w-full max-w-2xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Ubah Role' : 'Tambah Role' }}</flux:heading>
                <flux:subheading>Pilih hak akses yang diberikan kepada role ini.</flux:subheading>
            </div>

            @php
                $editingRole = $editingId ? $roles->firstWhere('id', $editingId) : null;
                $isSystem = $editingRole && in_array($editingRole->name, $systemRoles, true);
            @endphp

            <flux:field>
                <flux:label>Nama Role</flux:label>
                <flux:input wire:model="name" placeholder="Contoh: Legal Officer" :disabled="$isSystem" />
                @if ($isSystem)
                    <flux:description>Nama role sistem tidak dapat diubah.</flux:description>
                @endif
                <flux:error name="name" />
            </flux:field>

            <div class="space-y-4">
                @foreach ($permissionGroups as $group)
                    <div class="rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                        <flux:heading size="sm" class="mb-2">{{ $group['label'] }}</flux:heading>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($group['permissions'] as $permission)
                                <flux:checkbox
                                    wire:model="permissions"
                                    value="{{ $permission['name'] }}"
                                    label="{{ $permission['label'] }}" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <flux:error name="permissions.*" />
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showBatchModal" class="w-full max-w-2xl">
        <form wire:submit="saveBatch" class="space-y-4">
            <div>
                <flux:heading size="lg">Ubah Izin {{ count($selectedIds) }} Role Terpilih</flux:heading>
                <flux:subheading>Daftar izin pada role terpilih akan diganti dengan pilihan di bawah.</flux:subheading>
            </div>

            <div class="space-y-4">
                @foreach ($permissionGroups as $group)
                    <div class="rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                        <flux:heading size="sm" class="mb-2">{{ $group['label'] }}</flux:heading>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($group['permissions'] as $permission)
                                <flux:checkbox
                                    wire:model="batch_permissions"
                                    value="{{ $permission['name'] }}"
                                    label="{{ $permission['label'] }}" />
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <flux:error name="batch_permissions.*" />
            </div>

            <div class="flex flex-wrap justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showBatchModal', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="saveBatch">Terapkan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
