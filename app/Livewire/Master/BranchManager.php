<?php

namespace App\Livewire\Master;

use App\Models\Branch;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pengelolaan data master kantor cabang (khusus Super Admin).
 */
#[Layout('components.layouts.app')]
class BranchManager extends Component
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

    public string $code = '';

    public string $name = '';

    /**
     * @var array<int, int>
     */
    public array $selectedIds = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'code', 'name']);
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $branch = Branch::query()->findOrFail($id);

        $this->resetValidation();
        $this->editingId = $branch->id;
        $this->code = $branch->code;
        $this->name = $branch->name;
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
        ]);

        Branch::query()->updateOrCreate(
            ['id' => $this->editingId],
            $validated,
        );

        $wasEditing = $this->editingId !== null;

        $this->showModal = false;
        $this->reset(['editingId', 'code', 'name']);
        session()->flash('status', $wasEditing ? 'Cabang diperbarui.' : 'Cabang ditambahkan.');
    }

    public function delete(int $id): void
    {
        $branch = Branch::query()->withCount(['financingCases', 'users'])->findOrFail($id);

        if ($branch->financing_cases_count > 0 || $branch->users_count > 0) {
            session()->flash('error', 'Cabang tidak dapat dihapus karena masih memiliki kasus atau pengguna.');

            return;
        }

        $branch->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));
        session()->flash('status', 'Cabang dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | Batch edit & batch hapus
    |--------------------------------------------------------------------------
    */

    public function toggleSelectPage(): void
    {
        $pageIds = Branch::query()->orderBy('name')->pluck('id')->all();

        if ($pageIds === []) {
            return;
        }

        $allSelected = array_diff($pageIds, $this->selectedIds) === [];

        $this->selectedIds = $allSelected
            ? array_values(array_diff($this->selectedIds, $pageIds))
            : array_values(array_unique([...$this->selectedIds, ...$pageIds]));
    }

    /**
     * Kode cabang unik, sehingga batch edit hanya berlaku untuk perubahan nama.
     */
    public function openBatchModal(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu cabang terlebih dahulu.');

            return;
        }

        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveBatch(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Tidak ada cabang terpilih.');

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $updated = Branch::query()
            ->whereIn('id', $this->selectedIds)
            ->update(['name' => $validated['name']]);

        $this->showModal = false;
        $this->selectedIds = [];
        $this->reset(['editingId', 'code', 'name']);

        session()->flash('status', "{$updated} cabang diperbarui.");
    }

    public function deleteSelected(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu cabang terlebih dahulu.');

            return;
        }

        $branches = Branch::query()
            ->whereIn('id', $this->selectedIds)
            ->withCount(['financingCases', 'users'])
            ->get();

        $deleted = 0;
        $blocked = 0;

        foreach ($branches as $branch) {
            if ($branch->financing_cases_count > 0 || $branch->users_count > 0) {
                $blocked++;

                continue;
            }

            $branch->delete();
            $deleted++;
        }

        $this->selectedIds = [];

        if ($deleted === 0) {
            session()->flash('error', 'Tidak ada cabang yang dapat dihapus karena masih memiliki kasus atau pengguna.');

            return;
        }

        $message = "{$deleted} cabang dihapus.";

        if ($blocked > 0) {
            $message .= " {$blocked} cabang dilewati karena masih memiliki kasus atau pengguna.";
        }

        session()->flash('status', $message);
    }

    public function render(): View
    {
        return view('livewire.master.branch-manager', [
            'branches' => Branch::query()
                ->withCount(['financingCases', 'users'])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
