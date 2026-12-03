<?php

namespace App\Livewire\Cases;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use App\Models\Branch;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\CaseManagementService;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar kasus pembiayaan bermasalah dengan filter, pencarian, pengurutan, dan paginasi
 * (Blueprint §5.2). Batasan cabang/role diterapkan lewat scope `visibleTo`.
 * Menyediakan aksi tambah, ubah, hapus, serta batch edit/hapus pada baris terpilih.
 */
#[Layout('components.layouts.app')]
class CaseTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $branchFilter = '';

    public string $statusFilter = '';

    public string $categoryFilter = '';

    public string $picFilter = '';

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public int $perPage = 10;

    // Seleksi baris untuk batch edit / batch hapus.
    /**
     * @var array<int, int>
     */
    public array $selectedIds = [];

    // Modal: tambah / ubah kasus.
    public bool $showFormModal = false;

    public ?int $editingId = null;

    public string $account_number = '';

    public string $cif_number = '';

    public string $debtor_name = '';

    public string $form_branch_id = '';

    public string $pic_legal_id = '';

    public string $akad_type = '';

    public string $form_initial_category = '';

    public string $os_pokok = '';

    public string $os_margin = '';

    public string $form_target_completion_date = '';

    // Modal: batch ubah massal.
    public bool $showBatchModal = false;

    public string $batch_branch_id = '';

    public string $batch_pic_legal_id = '';

    public string $batch_status = '';

    public string $batch_target_completion_date = '';

    /**
     * @var array<int, string>
     */
    private const SORTABLE = [
        'account_number',
        'debtor_name',
        'total_obligation',
        'target_completion_date',
        'created_at',
    ];

    /**
     * @var array<int, int>
     */
    private const PER_PAGE_OPTIONS = [10, 25, 50, 100];

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'branchFilter', 'statusFilter', 'categoryFilter', 'picFilter', 'perPage'], true)) {
            $this->selectedIds = [];
            $this->resetPage();
        }
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = 10;
        }
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';

            return;
        }

        $this->sortField = $field;
        $this->sortDirection = 'asc';
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'branchFilter', 'statusFilter', 'categoryFilter', 'picFilter', 'selectedIds']);
        $this->resetPage();
    }

    /*
    |--------------------------------------------------------------------------
    | Tambah / ubah satu kasus
    |--------------------------------------------------------------------------
    */

    public function create(): void
    {
        Gate::authorize('create', FinancingCase::class);

        $this->resetForm();
        $this->showFormModal = true;
    }

    public function edit(int $id): void
    {
        $case = $this->findEditableCase($id);

        Gate::authorize('update', $case);

        $this->resetForm();
        $this->editingId = $case->id;
        $this->account_number = $case->account_number;
        $this->cif_number = $case->cif_number;
        $this->debtor_name = $case->debtor_name;
        $this->form_branch_id = (string) $case->branch_id;
        $this->pic_legal_id = (string) ($case->pic_legal_id ?? '');
        $this->akad_type = $case->akad_type;
        $this->form_initial_category = $case->initial_category->value;
        $this->os_pokok = (string) $case->os_pokok;
        $this->os_margin = (string) $case->os_margin;
        $this->form_target_completion_date = $case->target_completion_date?->toDateString() ?? '';
        $this->showFormModal = true;
    }

    public function save(CaseManagementService $cases, PaymentService $payments): void
    {
        $validated = $this->validate([
            'account_number' => [
                'required', 'string', 'max:30',
                Rule::unique('financing_cases', 'account_number')->ignore($this->editingId),
            ],
            'cif_number' => ['required', 'string', 'max:20'],
            'debtor_name' => ['required', 'string', 'max:150'],
            'form_branch_id' => ['required', 'exists:branches,id'],
            'pic_legal_id' => ['nullable', 'exists:users,id'],
            'akad_type' => ['required', 'string', 'max:50'],
            'form_initial_category' => ['required', Rule::enum(PortfolioCategoryEnum::class)],
            'os_pokok' => ['required', 'numeric', 'min:0'],
            'os_margin' => ['required', 'numeric', 'min:0'],
            'form_target_completion_date' => ['nullable', 'date'],
        ]);

        $attributes = [
            'account_number' => $validated['account_number'],
            'cif_number' => $validated['cif_number'],
            'debtor_name' => $validated['debtor_name'],
            'branch_id' => (int) $validated['form_branch_id'],
            'pic_legal_id' => $validated['pic_legal_id'] ?: null,
            'akad_type' => $validated['akad_type'],
            'initial_category' => $validated['form_initial_category'],
            'os_pokok' => $validated['os_pokok'],
            'os_margin' => $validated['os_margin'],
            // Total kewajiban = pokok + margin (dihitung ulang otomatis).
            'total_obligation' => (float) $validated['os_pokok'] + (float) $validated['os_margin'],
            'target_completion_date' => $validated['form_target_completion_date'] ?: null,
        ];

        $wasEditing = $this->editingId !== null;

        if ($wasEditing) {
            $case = $this->findEditableCase($this->editingId);
            Gate::authorize('update', $case);

            // Plafond diubah lewat service agar outstanding berjalan & snapshot tetap konsisten.
            $payments->updatePlafond(
                $case,
                (float) $validated['os_pokok'],
                (float) $validated['os_margin'],
                $case->status === CaseStatusEnum::OPEN,
            );

            $case->update(collect($attributes)->except(['os_pokok', 'os_margin', 'total_obligation'])->all());
        } else {
            Gate::authorize('create', FinancingCase::class);

            // Kasus baru masuk penanganan: plafond = outstanding awal = outstanding berjalan.
            $cases->register($attributes + [
                'plafond_pokok' => $validated['os_pokok'],
                'plafond_margin' => $validated['os_margin'],
                'outstanding_awal_pokok' => $validated['os_pokok'],
                'outstanding_awal_margin' => $validated['os_margin'],
            ]);
        }

        $this->showFormModal = false;
        $this->resetForm();
        session()->flash('status', $wasEditing ? 'Kasus diperbarui.' : 'Kasus baru ditambahkan.');
    }

    public function delete(int $id): void
    {
        $case = $this->findEditableCase($id);

        Gate::authorize('delete', $case);

        $case->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [$id]));
        session()->flash('status', 'Kasus dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | Batch edit & batch hapus
    |--------------------------------------------------------------------------
    */

    public function openBatchModal(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu kasus terlebih dahulu.');

            return;
        }

        $this->resetValidation();
        $this->batch_branch_id = '';
        $this->batch_pic_legal_id = '';
        $this->batch_status = '';
        $this->batch_target_completion_date = '';
        $this->showBatchModal = true;
    }

    public function saveBatch(CaseManagementService $cases): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Tidak ada kasus terpilih.');

            return;
        }

        $validated = $this->validate([
            'batch_branch_id' => ['nullable', 'exists:branches,id'],
            'batch_pic_legal_id' => ['nullable', 'exists:users,id'],
            'batch_status' => ['nullable', Rule::enum(CaseStatusEnum::class)],
            'batch_target_completion_date' => ['nullable', 'date'],
        ]);

        $attributes = array_filter([
            'branch_id' => $validated['batch_branch_id'] ?: null,
            'pic_legal_id' => $validated['batch_pic_legal_id'] ?: null,
            'target_completion_date' => $validated['batch_target_completion_date'] ?: null,
        ], fn ($value) => $value !== null);

        $casesToUpdate = $this->selectedCases();

        foreach ($casesToUpdate as $case) {
            Gate::authorize('update', $case);
        }

        $updated = 0;
        $skipped = 0;

        foreach ($casesToUpdate as $case) {
            if ($attributes !== []) {
                $case->update($attributes);
                $updated++;
            }

            if ($validated['batch_status'] !== '' && $validated['batch_status'] !== null) {
                $target = CaseStatusEnum::from($validated['batch_status']);

                if ($case->status === $target) {
                    $updated += $attributes === [] ? 1 : 0;

                    continue;
                }

                try {
                    $cases->transitionStatus($case, $target);
                    $updated += $attributes === [] ? 1 : 0;
                } catch (\InvalidArgumentException) {
                    $skipped++;
                }
            }
        }

        $this->showBatchModal = false;
        $this->selectedIds = [];
        $this->batch_branch_id = '';
        $this->batch_pic_legal_id = '';
        $this->batch_status = '';
        $this->batch_target_completion_date = '';

        session()->flash('status', $skipped > 0
            ? "{$updated} kasus diperbarui, {$skipped} dilewati karena transisi status tidak diizinkan."
            : "{$updated} kasus diperbarui.");
    }

    public function deleteSelected(): void
    {
        if ($this->selectedIds === []) {
            session()->flash('error', 'Pilih minimal satu kasus terlebih dahulu.');

            return;
        }

        $deletable = $this->selectedCases()->filter(function (FinancingCase $case) {
            return Gate::allows('delete', $case);
        });

        $blocked = count($this->selectedIds) - $deletable->count();
        $deleted = 0;

        foreach ($deletable as $case) {
            $case->delete();
            $deleted++;
        }

        $this->selectedIds = [];

        if ($deleted === 0) {
            session()->flash('error', 'Tidak ada kasus yang dapat dihapus. Anda tidak berhak menghapus kasus terpilih.');

            return;
        }

        $message = "{$deleted} kasus dihapus.";

        if ($blocked > 0) {
            $message .= " {$blocked} kasus dilewati karena Anda tidak berhak menghapusnya.";
        }

        session()->flash('status', $message);
    }

    /**
     * Pilih / kosongkan seluruh baris pada halaman yang sedang tampil.
     */
    public function toggleSelectPage(): void
    {
        $pageIds = $this->pageCaseIds();

        if ($pageIds === []) {
            return;
        }

        $allSelected = array_diff($pageIds, $this->selectedIds) === [];

        $this->selectedIds = $allSelected
            ? array_values(array_diff($this->selectedIds, $pageIds))
            : array_values(array_unique([...$this->selectedIds, ...$pageIds]));
    }

    /**
     * @return array<int, int>
     */
    private function pageCaseIds(): array
    {
        $sortField = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return $this->filteredQuery()
            ->orderBy($sortField, $sortDirection)
            ->forPage($this->getPage(), $this->perPage)
            ->pluck('id')
            ->all();
    }

    /**
     * @return \Illuminate\Support\Collection<int, FinancingCase>
     */
    private function selectedCases()
    {
        return FinancingCase::query()
            ->whereIn('id', $this->selectedIds)
            ->visibleTo(auth()->user())
            ->get();
    }

    /**
     * Ambil kasus yang terlihat oleh pengguna; 404 bila di luar kewenangan.
     */
    private function findEditableCase(int $id): FinancingCase
    {
        return FinancingCase::query()->visibleTo(auth()->user())->findOrFail($id);
    }

    /**
     * Query dasar yang sudah menerapkan seluruh filter aktif.
     */
    private function filteredQuery(): Builder
    {
        return FinancingCase::query()
            ->visibleTo(auth()->user())
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('debtor_name', 'ilike', $term)
                        ->orWhere('account_number', 'ilike', $term)
                        ->orWhere('cif_number', 'ilike', $term);
                });
            })
            ->when($this->branchFilter !== '', fn ($query) => $query->where('branch_id', $this->branchFilter))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->categoryFilter !== '', fn ($query) => $query->where('initial_category', $this->categoryFilter))
            ->when($this->picFilter !== '', fn ($query) => $query->where('pic_legal_id', $this->picFilter));
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset([
            'editingId', 'account_number', 'cif_number', 'debtor_name', 'form_branch_id',
            'pic_legal_id', 'akad_type', 'form_initial_category', 'os_pokok', 'os_margin',
            'form_target_completion_date',
        ]);
    }

    public function render(): View
    {
        $user = auth()->user();
        $sortField = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $cases = $this->filteredQuery()
            ->with(['branch', 'picLegal'])
            ->orderBy($sortField, $sortDirection)
            ->paginate($this->perPage);

        return view('livewire.cases.case-table', [
            'cases' => $cases,
            'branches' => Branch::query()->orderBy('name')->get(),
            'pics' => User::query()->role('Legal Officer')->orderBy('name')->get(),
            'statuses' => CaseStatusEnum::cases(),
            'categories' => PortfolioCategoryEnum::cases(),
            'canCreate' => Gate::allows('create', FinancingCase::class),
            'canUpdateAny' => $user->hasAnyRole(['Super Admin', 'Head of Legal']),
            'canDeleteAny' => $user->hasAnyRole(['Super Admin', 'Head of Legal']),
        ]);
    }
}
