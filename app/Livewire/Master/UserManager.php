<?php

namespace App\Livewire\Master;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/**
 * Pengelolaan data master pengguna beserta role & cabangnya (khusus Super Admin).
 */
#[Layout('components.layouts.app')]
class UserManager extends Component
{
    /**
     * Otorisasi dijalankan pada setiap request Livewire, bukan hanya saat halaman dimuat.
     */
    public function boot(): void
    {
        Gate::authorize('manage-master');
    }

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = '';

    public string $branch_id = '';

    /**
     * @var array<int, int>
     */
    public array $selectedIds = [];

    public bool $showBatchModal = false;

    public string $batch_role = '';

    public string $batch_branch_id = '';

    public function create(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'email', 'password', 'role', 'branch_id']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->role = $user->getRoleNames()->first() ?? '';
        $this->branch_id = (string) ($user->branch_id ?? '');
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', Password::default()],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'branch_id' => $validated['branch_id'] ?: null,
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $user = User::query()->updateOrCreate(['id' => $this->editingId], $attributes);
        $user->syncRoles([$validated['role']]);

        $wasEditing = $this->editingId !== null;

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'email', 'password', 'role', 'branch_id']);
        session()->flash('status', $wasEditing ? 'Pengguna diperbarui.' : 'Pengguna ditambahkan.');
    }

    public function delete(int $id): void
    {
        if ($id === Auth::id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');

            return;
        }

        $user = User::query()->withCount('financingCases')->findOrFail($id);

        if ($user->financing_cases_count > 0) {
            session()->flash('error', 'Pengguna tidak dapat dihapus karena masih menjadi PIC kasus aktif.');

            return;
        }

        $user->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));
        session()->flash('status', 'Pengguna dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | Batch edit & batch hapus
    |--------------------------------------------------------------------------
    */

    public function toggleSelectPage(): void
    {
        $pageIds = User::query()->orderBy('name')->pluck('id')->all();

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
            session()->flash('error', 'Pilih minimal satu pengguna terlebih dahulu.');

            return;
        }

        $this->resetValidation();
        $this->batch_role = '';
        $this->batch_branch_id = '';
        $this->showBatchModal = true;
    }

    public function saveBatch(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Tidak ada pengguna terpilih.');

            return;
        }

        $validated = $this->validate([
            'batch_role' => ['nullable', 'string', 'exists:roles,name'],
            'batch_branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $users = User::query()->whereIn('id', $this->selectedIds)->get();
        $updated = 0;

        foreach ($users as $user) {
            if (! empty($validated['batch_branch_id'])) {
                $user->update(['branch_id' => (int) $validated['batch_branch_id']]);
            }

            if (! empty($validated['batch_role'])) {
                $user->syncRoles([$validated['batch_role']]);
            }

            $updated++;
        }

        $this->showBatchModal = false;
        $this->selectedIds = [];
        $this->batch_role = '';
        $this->batch_branch_id = '';

        session()->flash('status', "{$updated} pengguna diperbarui.");
    }

    public function deleteSelected(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu pengguna terlebih dahulu.');

            return;
        }

        $users = User::query()
            ->whereIn('id', $this->selectedIds)
            ->withCount('financingCases')
            ->get();

        $deleted = 0;
        $blocked = 0;

        foreach ($users as $user) {
            $isSelf = $user->id === Auth::id();
            $hasCases = $user->financing_cases_count > 0;

            if ($isSelf || $hasCases) {
                $blocked++;

                continue;
            }

            $user->delete();
            $deleted++;
        }

        $this->selectedIds = [];

        if ($deleted === 0) {
            session()->flash('error', 'Tidak ada pengguna yang dapat dihapus. Akun sendiri atau PIC kasus aktif dilewati.');

            return;
        }

        $message = "{$deleted} pengguna dihapus.";

        if ($blocked > 0) {
            $message .= " {$blocked} pengguna dilewati karena akun sendiri atau masih menjadi PIC kasus aktif.";
        }

        session()->flash('status', $message);
    }

    public function render(): View
    {
        return view('livewire.master.user-manager', [
            'users' => User::query()->with(['branch', 'roles'])->orderBy('name')->get(),
            'branches' => Branch::query()->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ]);
    }
}
