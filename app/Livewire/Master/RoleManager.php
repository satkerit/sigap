<?php

namespace App\Livewire\Master;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pengelolaan role & permission (khusus Super Admin).
 */
#[Layout('components.layouts.app')]
class RoleManager extends Component
{
    /**
     * Otorisasi dijalankan pada setiap request Livewire, bukan hanya saat halaman dimuat.
     */
    public function boot(): void
    {
        Gate::authorize('manage-master');
    }

    /**
     * Role bawaan sistem: tidak boleh dihapus atau diganti namanya, tetapi izinnya dapat diubah oleh Super Admin.
     */
    private const SYSTEM_ROLES = ['Super Admin'];

    private const GROUP_LABELS = [
        'cases' => 'Kasus',
        'strategies' => 'Strategi Penyelesaian',
        'settlements' => 'Penyelesaian & Persetujuan',
        'probation' => 'Probation',
        'reports' => 'Laporan',
        'master' => 'Master Data',
    ];

    private const PERMISSION_LABELS = [
        'cases.view' => 'Melihat kasus',
        'cases.create' => 'Membuat kasus',
        'cases.update' => 'Memperbarui kasus',
        'cases.assign' => 'Menugaskan PIC',
        'cases.close' => 'Menutup kasus',
        'cases.delete' => 'Menghapus kasus',
        'strategies.manage' => 'Mengelola strategi & tindakan',
        'settlements.create' => 'Mengajukan penyelesaian',
        'settlements.approve' => 'Menyetujui cut-loss',
        'probation.manage' => 'Mengelola probation',
        'reports.export' => 'Mengekspor laporan',
        'master.manage' => 'Mengelola master data',
    ];

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    /**
     * @var list<string>
     */
    public array $permissions = [];

    /**
     * @var array<int, int>
     */
    public array $selectedIds = [];

    public bool $showBatchModal = false;

    /**
     * @var list<string>
     */
    public array $batch_permissions = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'permissions']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $role = Role::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $role->id;
        $this->name = $role->name;
        $this->permissions = $role->permissions()->pluck('name')->all();
        $this->showModal = true;
    }

    public function save(): void
    {
        $role = $this->editingId !== null
            ? Role::query()->findOrFail($this->editingId)
            : new Role(['guard_name' => 'web']);

        $isSystemRole = $this->editingId !== null && in_array($role->name, self::SYSTEM_ROLES, true);

        $nameRules = [
            'required', 'string', 'max:125',
            Rule::unique('roles', 'name')->ignore($this->editingId),
        ];

        if ($isSystemRole) {
            $nameRules[] = Rule::in([$role->name]);
        } else {
            $nameRules[] = Rule::notIn(self::SYSTEM_ROLES);
        }

        $validated = $this->validate([
            'name' => $nameRules,
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $permissions = $validated['permissions'] ?? [];

        // Cegah Super Admin mengunci diri sendiri dari halaman master.
        if ($isSystemRole && $role->name === 'Super Admin' && ! in_array('master.manage', $permissions, true)) {
            $permissions[] = 'master.manage';
        }

        $role->name = $validated['name'];
        $role->save();
        $role->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $wasEditing = $this->editingId !== null;

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'permissions']);
        session()->flash('status', $wasEditing ? 'Role diperbarui.' : 'Role ditambahkan.');
    }

    public function delete(int $id): void
    {
        $role = Role::query()->withCount('users')->findOrFail($id);

        if (in_array($role->name, self::SYSTEM_ROLES, true)) {
            session()->flash('error', 'Role sistem tidak dapat dihapus.');

            return;
        }

        if ($role->users_count > 0) {
            session()->flash('error', 'Role tidak dapat dihapus karena masih digunakan pengguna.');

            return;
        }

        $role->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        session()->flash('status', 'Role dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | Batch edit & batch hapus
    |--------------------------------------------------------------------------
    */

    public function toggleSelectPage(): void
    {
        $pageIds = Role::query()
            ->pluck('id')
            ->all();

        if ($pageIds === []) {
            return;
        }

        $allSelected = array_diff($pageIds, $this->selectedIds) === [];

        $this->selectedIds = $allSelected
            ? array_values(array_diff($this->selectedIds, $pageIds))
            : array_values(array_unique([...$this->selectedIds, ...$pageIds]));
    }

    public function openBatchModal(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu role terlebih dahulu.');

            return;
        }

        $this->resetValidation();
        $this->batch_permissions = [];
        $this->showBatchModal = true;
    }

    /**
     * Batch edit menyamakan daftar permission; nama role tidak diubah agar tetap unik.
     */
    public function saveBatch(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Tidak ada role terpilih.');

            return;
        }

        $validated = $this->validate([
            'batch_permissions' => ['array'],
            'batch_permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $roles = Role::query()
            ->whereIn('id', $this->selectedIds)
            ->get();

        $permissions = $validated['batch_permissions'] ?? [];
        $updated = 0;

        foreach ($roles as $role) {
            $rolePermissions = $permissions;

            // Cegah Super Admin mengunci diri sendiri dari halaman master.
            if ($role->name === 'Super Admin' && ! in_array('master.manage', $rolePermissions, true)) {
                $rolePermissions[] = 'master.manage';
            }

            $role->syncPermissions($rolePermissions);
            $updated++;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->showBatchModal = false;
        $this->selectedIds = [];
        $this->batch_permissions = [];

        session()->flash('status', "{$updated} role diperbarui.");
    }

    public function deleteSelected(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu role terlebih dahulu.');

            return;
        }

        $roles = Role::query()
            ->whereIn('id', $this->selectedIds)
            ->withCount('users')
            ->get();

        $deleted = 0;
        $blocked = 0;

        foreach ($roles as $role) {
            if (in_array($role->name, self::SYSTEM_ROLES, true) || $role->users_count > 0) {
                $blocked++;

                continue;
            }

            $role->delete();
            $deleted++;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->selectedIds = [];

        if ($deleted === 0) {
            session()->flash('error', 'Tidak ada role yang dapat dihapus. Role sistem atau role yang masih dipakai dilewati.');

            return;
        }

        $message = "{$deleted} role dihapus.";

        if ($blocked > 0) {
            $message .= " {$blocked} role dilewati karena role sistem atau masih digunakan pengguna.";
        }

        session()->flash('status', $message);
    }

    public function render(): View
    {
        return view('livewire.master.role-manager', [
            'roles' => Role::query()
                ->withCount(['permissions', 'users'])
                ->orderBy('name')
                ->get(),
            'permissionGroups' => $this->permissionGroups(),
            'systemRoles' => self::SYSTEM_ROLES,
        ]);
    }

    /**
     * Permission dikelompokkan berdasarkan prefiks sebelum titik.
     *
     * @return array<string, array{label: string, permissions: list<array{name: string, label: string}>}>
     */
    private function permissionGroups(): array
    {
        return Permission::query()
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => explode('.', $permission->name)[0])
            ->map(fn ($group, string $prefix) => [
                'label' => self::GROUP_LABELS[$prefix] ?? ucfirst($prefix),
                'permissions' => $group->map(fn (Permission $permission) => [
                    'name' => $permission->name,
                    'label' => self::PERMISSION_LABELS[$permission->name] ?? $permission->name,
                ])->values()->all(),
            ])
            ->all();
    }
}
