<?php

namespace App\Livewire\Cases;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use App\Enums\ResolutionMethodEnum;
use App\Models\ActionDocument;
use App\Models\ActionLog;
use App\Models\Branch;
use App\Models\CasePayment;
use App\Models\CaseSettlement;
use App\Models\Collateral;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use App\Services\ActionTimelineService;
use App\Services\ApprovalService;
use App\Services\CaseManagementService;
use App\Services\PaymentService;
use App\Services\PrivateDocumentService;
use App\Services\ResolutionStrategyService;
use App\Services\SettlementCalculatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Workspace detail kasus: informasi pembiayaan & agunan, timeline gerak aksi,
 * ganti/eskalasi jalur, serta pengajuan penyelesaian cut-loss (Blueprint §5.2).
 */
#[Layout('components.layouts.app')]
class CaseWorkspace extends Component
{
    use WithFileUploads;

    public FinancingCase $financingCase;

    public bool $showActionModal = false;

    public bool $showStrategyModal = false;

    public bool $showSettlementModal = false;

    // Form: tambah tahapan.
    public ?int $strategyId = null;

    public string $stage_title = '';

    public string $stage_code = '';

    public string $description = '';

    public string $action_date = '';

    public string $next_action_date = '';

    public $legal_cost = '';

    public string $doc_type = 'BERITA_ACARA';

    public $document = null;

    // Form: ganti/eskalasi jalur.
    public string $method = '';

    public string $court_name = '';

    public string $court_case_no = '';

    // Form: pengajuan penyelesaian.
    public $recovered_amount = '';

    public string $settlement_date = '';

    public string $settlement_notes = '';

    // Form: ubah data kasus.
    public bool $showCaseModal = false;

    public string $account_number = '';

    public string $cif_number = '';

    public string $debtor_name = '';

    public ?int $form_branch_id = null;

    public ?int $pic_legal_id = null;

    public string $akad_type = '';

    public string $form_initial_category = '';

    public $form_plafond_pokok = '';

    public $form_plafond_margin = '';

    public string $form_target_completion_date = '';

    // Form: agunan.
    public bool $showCollateralModal = false;

    public ?int $collateralId = null;

    public string $collateral_type = '';

    public string $certificate_no = '';

    public $market_value = '';

    public $liquidation_value = '';

    public bool $is_ayda = false;

    // Form: ubah tahapan gerak aksi.
    public ?int $editingActionId = null;

    // Form: pembayaran bertahap (angsuran).
    public bool $showPaymentModal = false;

    public ?int $editingPaymentId = null;

    public string $payment_date = '';

    public $payment_principal = '';

    public $payment_margin = '';

    public string $payment_reference = '';

    public string $payment_notes = '';

    public function mount(FinancingCase $financingCase): void
    {
        Gate::authorize('view', $financingCase);

        $this->financingCase = $financingCase;
        $this->action_date = today()->toDateString();
        $this->settlement_date = today()->toDateString();

        $active = app(ResolutionStrategyService::class)->active($financingCase);
        $this->strategyId = $active?->id;
    }

    public function startProgress(CaseManagementService $cases): void
    {
        Gate::authorize('update', $this->financingCase);
        $cases->startProgress($this->financingCase);
        $this->financingCase->refresh();
        session()->flash('status', 'Kasus kini berstatus Dalam Proses.');
    }

    public function openActionModal(?int $strategyId = null): void
    {
        Gate::authorize('create', ActionLog::class);

        $this->resetValidation();
        $this->reset(['editingActionId', 'stage_title', 'stage_code', 'description', 'next_action_date', 'legal_cost', 'document']);
        $this->action_date = today()->toDateString();
        $this->strategyId = $strategyId ?? $this->strategyId;
        $this->showActionModal = true;
    }

    public function openActionEdit(int $id): void
    {
        $action = $this->findCaseAction($id);

        Gate::authorize('update', $action);

        $this->resetValidation();
        $this->reset(['document']);

        $this->editingActionId = $action->id;
        $this->strategyId = $action->resolution_strategy_id;
        $this->stage_title = $action->stage_title;
        $this->stage_code = (string) $action->stage_code;
        $this->description = (string) $action->description;
        $this->action_date = $action->action_date->toDateString();
        $this->next_action_date = $action->next_action_date?->toDateString() ?? '';
        $this->legal_cost = (string) $action->legal_cost;
        $this->showActionModal = true;
    }

    public function updateAction(PrivateDocumentService $documents): void
    {
        $action = $this->findCaseAction((int) $this->editingActionId);

        Gate::authorize('update', $action);

        $validated = $this->validate([
            'stage_title' => ['required', 'string', 'max:255'],
            'stage_code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'action_date' => ['required', 'date'],
            'next_action_date' => ['nullable', 'date', 'after_or_equal:action_date'],
            'legal_cost' => ['nullable', 'numeric', 'min:0'],
            'document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'doc_type' => ['required', 'string', 'max:50'],
        ]);

        $action->update([
            'stage_code' => $validated['stage_code'] ?: null,
            'stage_title' => $validated['stage_title'],
            'description' => $validated['description'] ?: null,
            'action_date' => $validated['action_date'],
            'next_action_date' => $validated['next_action_date'] ?: null,
            'legal_cost' => $validated['legal_cost'] ?: 0,
        ]);

        if ($this->document) {
            $documents->store($this->document, $action, $validated['doc_type']);
        }

        $this->showActionModal = false;
        $this->reset(['editingActionId', 'document']);
        session()->flash('status', 'Tahapan berhasil diperbarui.');
    }

    public function deleteAction(int $id): void
    {
        $action = $this->findCaseAction($id);

        Gate::authorize('delete', $action);

        $action->delete();

        $this->reset('editingActionId');
        session()->flash('status', 'Tahapan berhasil dihapus.');
    }

    private function findCaseAction(int $id): ActionLog
    {
        return ActionLog::query()
            ->whereIn('resolution_strategy_id', $this->financingCase->resolutionStrategies()->select('id'))
            ->findOrFail($id);
    }

    public function openCaseEdit(): void
    {
        Gate::authorize('update', $this->financingCase);

        $this->resetValidation();

        $case = $this->financingCase;
        $this->account_number = $case->account_number;
        $this->cif_number = (string) $case->cif_number;
        $this->debtor_name = $case->debtor_name;
        $this->form_branch_id = $case->branch_id;
        $this->pic_legal_id = $case->pic_legal_id;
        $this->akad_type = (string) $case->akad_type;
        $this->form_initial_category = $case->initial_category->value;
        $this->form_plafond_pokok = (string) ($case->plafond_pokok ?? $case->os_pokok);
        $this->form_plafond_margin = (string) ($case->plafond_margin ?? $case->os_margin);
        $this->form_target_completion_date = $case->target_completion_date?->toDateString() ?? '';

        $this->showCaseModal = true;
    }

    public function saveCase(PaymentService $payments): void
    {
        Gate::authorize('update', $this->financingCase);

        $validated = $this->validate([
            'account_number' => [
                'required', 'string', 'max:50',
                Rule::unique('financing_cases', 'account_number')->ignore($this->financingCase->id),
            ],
            'cif_number' => ['nullable', 'string', 'max:50'],
            'debtor_name' => ['required', 'string', 'max:255'],
            'form_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'pic_legal_id' => ['nullable', 'integer', 'exists:users,id'],
            'akad_type' => ['nullable', 'string', 'max:100'],
            'form_initial_category' => ['required', Rule::enum(PortfolioCategoryEnum::class)],
            'form_plafond_pokok' => ['required', 'numeric', 'min:0'],
            'form_plafond_margin' => ['required', 'numeric', 'min:0'],
            'form_target_completion_date' => ['nullable', 'date'],
        ]);

        try {
            $payments->updatePlafond(
                $this->financingCase,
                (float) $validated['form_plafond_pokok'],
                (float) $validated['form_plafond_margin'],
                // Selama kasus belum masuk penanganan, outstanding awal = plafond.
                $this->financingCase->status === CaseStatusEnum::OPEN,
            );
        } catch (InvalidArgumentException $exception) {
            $this->addError('form_plafond_pokok', $exception->getMessage());

            return;
        }

        $this->financingCase->update([
            'account_number' => $validated['account_number'],
            'cif_number' => $validated['cif_number'] ?: null,
            'debtor_name' => $validated['debtor_name'],
            'branch_id' => $validated['form_branch_id'],
            'pic_legal_id' => $validated['pic_legal_id'] ?: null,
            'akad_type' => $validated['akad_type'] ?: null,
            'initial_category' => $validated['form_initial_category'],
            'target_completion_date' => $validated['form_target_completion_date'] ?: null,
        ]);

        $this->financingCase->refresh();
        $this->showCaseModal = false;
        session()->flash('status', 'Data kasus berhasil diperbarui.');
    }

    public function deleteCase()
    {
        Gate::authorize('delete', $this->financingCase);

        $label = $this->financingCase->account_number;

        $this->financingCase->delete();

        session()->flash('status', "Kasus {$label} berhasil dihapus.");

        return redirect()->route('cases.index');
    }

    public function openCollateralModal(?int $id = null): void
    {
        Gate::authorize('update', $this->financingCase);

        $this->resetValidation();

        $collateral = $id === null ? null : $this->findCaseCollateral($id);

        $this->collateralId = $collateral?->id;
        $this->collateral_type = $collateral?->type ?? '';
        $this->certificate_no = (string) ($collateral?->certificate_no ?? '');
        $this->market_value = (string) ($collateral?->market_value ?? '');
        $this->liquidation_value = (string) ($collateral?->liquidation_value ?? '');
        $this->is_ayda = (bool) ($collateral?->is_ayda ?? false);

        $this->showCollateralModal = true;
    }

    public function saveCollateral(): void
    {
        Gate::authorize('update', $this->financingCase);

        $validated = $this->validate([
            'collateral_type' => ['required', 'string', 'max:50'],
            'certificate_no' => ['nullable', 'string', 'max:100'],
            'market_value' => ['required', 'numeric', 'min:0'],
            'liquidation_value' => ['required', 'numeric', 'min:0'],
            'is_ayda' => ['boolean'],
        ]);

        $attributes = [
            'type' => $validated['collateral_type'],
            'certificate_no' => $validated['certificate_no'] ?: null,
            'market_value' => $validated['market_value'],
            'liquidation_value' => $validated['liquidation_value'],
            'is_ayda' => $validated['is_ayda'],
        ];

        $editing = $this->collateralId !== null;

        if ($editing) {
            $this->findCaseCollateral((int) $this->collateralId)->update($attributes);
        } else {
            $this->financingCase->collaterals()->create($attributes);
        }

        $this->financingCase->load('collaterals');
        $this->showCollateralModal = false;
        $this->reset(['collateralId', 'collateral_type', 'certificate_no', 'market_value', 'liquidation_value', 'is_ayda']);
        session()->flash('status', $editing ? 'Agunan berhasil diperbarui.' : 'Agunan berhasil ditambahkan.');
    }

    public function deleteCollateral(int $id): void
    {
        Gate::authorize('update', $this->financingCase);

        $this->findCaseCollateral($id)->delete();

        $this->financingCase->load('collaterals');
        session()->flash('status', 'Agunan berhasil dihapus.');
    }

    private function findCaseCollateral(int $id): Collateral
    {
        return $this->financingCase->collaterals()->findOrFail($id);
    }

    public function deleteStrategy(int $id): void
    {
        Gate::authorize('update', $this->financingCase);

        $strategy = $this->financingCase->resolutionStrategies()->findOrFail($id);

        if ($strategy->actionLogs()->exists()) {
            session()->flash('error', 'Jalur tidak dapat dihapus karena sudah memiliki catatan gerak aksi.');

            return;
        }

        $strategy->delete();

        $this->financingCase->refresh();
        $this->strategyId = app(ResolutionStrategyService::class)->active($this->financingCase)?->id;

        session()->flash('status', 'Jalur penyelesaian berhasil dihapus.');
    }

    public function activateStrategy(int $id): void
    {
        Gate::authorize('update', $this->financingCase);

        if ($this->financingCase->actionLogs()->exists() && app(ResolutionStrategyService::class)->active($this->financingCase)?->id !== $id) {
            session()->flash('error', 'Gunakan Ganti / Eskalasi Jalur agar riwayat tetap tercatat.');

            return;
        }

        $this->financingCase->resolutionStrategies()->update(['status' => 'ESCALATED']);
        $this->financingCase->resolutionStrategies()->whereKey($id)->update(['status' => 'ACTIVE']);

        $this->financingCase->refresh();
        $this->strategyId = $id;

        session()->flash('status', 'Jalur penyelesaian diaktifkan.');
    }

    public function saveAction(ActionTimelineService $timeline, PrivateDocumentService $documents): void
    {
        Gate::authorize('create', ActionLog::class);

        $validated = $this->validate([
            'strategyId' => [
                'required',
                Rule::exists('resolution_strategies', 'id')
                    ->where('financing_case_id', $this->financingCase->id),
            ],
            'stage_title' => ['required', 'string', 'max:255'],
            'stage_code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'action_date' => ['required', 'date'],
            'next_action_date' => ['nullable', 'date', 'after_or_equal:action_date'],
            'legal_cost' => ['nullable', 'numeric', 'min:0'],
            'document' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'doc_type' => ['required', 'string', 'max:50'],
        ]);

        $strategy = ResolutionStrategy::query()->findOrFail($validated['strategyId']);

        $action = $timeline->addAction($strategy, [
            'stage_code' => $validated['stage_code'] ?: null,
            'stage_title' => $validated['stage_title'],
            'description' => $validated['description'] ?: null,
            'action_date' => $validated['action_date'],
            'next_action_date' => $validated['next_action_date'] ?: null,
            'legal_cost' => $validated['legal_cost'] ?: 0,
        ], auth()->user());

        if ($this->document !== null) {
            $documents->store($this->document, $action, $validated['doc_type']);
        }

        $this->showActionModal = false;
        $this->reset(['stage_title', 'stage_code', 'description', 'next_action_date', 'legal_cost', 'document']);
        session()->flash('status', 'Tahapan gerak aksi berhasil dicatat.');
    }

    public function openStrategyModal(): void
    {
        $this->resetValidation();
        $this->reset(['method', 'court_name', 'court_case_no']);
        $this->showStrategyModal = true;
    }

    public function saveStrategy(ResolutionStrategyService $strategies): void
    {
        Gate::authorize('update', $this->financingCase);

        $validated = $this->validate([
            'method' => ['required', 'string'],
            'court_name' => ['nullable', 'string', 'max:255'],
            'court_case_no' => ['nullable', 'string', 'max:255'],
        ]);

        ResolutionMethodEnum::from($validated['method']);

        $data = [
            'method' => $validated['method'],
            'court_name' => $validated['court_name'] ?: null,
            'court_case_no' => $validated['court_case_no'] ?: null,
        ];

        $hasActive = $strategies->active($this->financingCase) !== null;

        $hasActive
            ? $strategies->escalate($this->financingCase, $data)
            : $strategies->create($this->financingCase, $data);

        $this->showStrategyModal = false;
        $this->financingCase->refresh();

        $active = app(ResolutionStrategyService::class)->active($this->financingCase);
        $this->strategyId = $active?->id;

        session()->flash('status', $hasActive
            ? 'Jalur diekskalasi; jalur lama ditandai ESCALATED.'
            : 'Jalur penyelesaian baru dibuat.');
    }

    public function openSettlementModal(): void
    {
        $this->resetValidation();
        $this->reset(['recovered_amount', 'settlement_notes']);
        $this->settlement_date = today()->toDateString();
        $this->showSettlementModal = true;
    }

    public function saveSettlement(ApprovalService $approval): void
    {
        Gate::authorize('create', CaseSettlement::class);

        $validated = $this->validate([
            'recovered_amount' => ['required', 'numeric', 'min:0'],
            'settlement_date' => ['required', 'date'],
            'settlement_notes' => ['nullable', 'string'],
        ]);

        $calculation = app(SettlementCalculatorService::class)
            ->calculate($this->financingCase, (float) $validated['recovered_amount']);

        $approval->submit($this->financingCase, [
            'outcome_type' => $calculation['outcome_type']->value,
            'recovered_amount' => $calculation['recovered_amount'],
            'cutloss_amount' => $calculation['cutloss_amount'],
            'settlement_date' => $validated['settlement_date'],
            'notes' => $validated['settlement_notes'] ?: null,
        ], auth()->user());

        $this->showSettlementModal = false;
        $this->reset(['recovered_amount', 'settlement_notes']);
        session()->flash('status', 'Pengajuan penyelesaian dikirim untuk persetujuan.');
    }

    /**
     * URL sementara bertanda tangan untuk meninjau dokumen privat.
     */
    public function signedUrl(ActionDocument $document): string
    {
        $document->loadMissing('actionLog.resolutionStrategy.financingCase');

        $case = $document->actionLog?->resolutionStrategy?->financingCase;

        abort_if($case === null || $case->id !== $this->financingCase->id, 404);

        Gate::authorize('view', $case);

        return app(PrivateDocumentService::class)->temporaryUrl($document);
    }

    public function openPaymentModal(?int $id = null): void
    {
        Gate::authorize('update', $this->financingCase);

        $this->resetValidation();

        $payment = $id === null ? null : $this->findCasePayment($id);

        $this->editingPaymentId = $payment?->id;
        $this->payment_date = $payment?->payment_date->toDateString() ?? today()->toDateString();
        $this->payment_principal = $payment ? (string) $payment->principal_amount : '';
        $this->payment_margin = $payment ? (string) $payment->margin_amount : '';
        $this->payment_reference = (string) ($payment?->reference_no ?? '');
        $this->payment_notes = (string) ($payment?->notes ?? '');

        $this->showPaymentModal = true;
    }

    public function savePayment(PaymentService $payments): void
    {
        Gate::authorize('update', $this->financingCase);

        $validated = $this->validate([
            'payment_date' => ['required', 'date'],
            'payment_principal' => ['nullable', 'numeric', 'min:0'],
            'payment_margin' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data = [
            'payment_date' => $validated['payment_date'],
            'principal_amount' => $validated['payment_principal'] ?: 0,
            'margin_amount' => $validated['payment_margin'] ?: 0,
            'reference_no' => $validated['payment_reference'] ?? null,
            'notes' => $validated['payment_notes'] ?? null,
        ];

        $editing = $this->editingPaymentId !== null;

        try {
            if ($editing) {
                $payments->update($this->financingCase, $this->findCasePayment($this->editingPaymentId), $data);
            } else {
                $payments->record($this->financingCase, $data, auth()->user());
            }
        } catch (InvalidArgumentException $exception) {
            $this->addError('payment_principal', $exception->getMessage());

            return;
        }

        $this->financingCase->refresh();
        $this->showPaymentModal = false;
        $this->reset(['editingPaymentId', 'payment_principal', 'payment_margin', 'payment_reference', 'payment_notes']);
        session()->flash('status', $editing
            ? 'Pembayaran diperbarui dan outstanding disesuaikan.'
            : 'Pembayaran tercatat dan outstanding diperbarui.');
    }

    public function deletePayment(int $id, PaymentService $payments): void
    {
        Gate::authorize('update', $this->financingCase);

        $payments->delete($this->financingCase, $this->findCasePayment($id));

        $this->financingCase->refresh();
        session()->flash('status', 'Pembayaran dihapus dan outstanding dikembalikan.');
    }

    private function findCasePayment(int $id): CasePayment
    {
        return $this->financingCase->payments()->findOrFail($id);
    }

    public function render(ActionTimelineService $timeline, ResolutionStrategyService $strategies, PaymentService $payments): View
    {
        $this->financingCase->loadMissing(['branch', 'picLegal', 'collaterals', 'settlement']);

        $calculation = null;

        if ($this->recovered_amount !== '' && is_numeric($this->recovered_amount)) {
            $calculation = app(SettlementCalculatorService::class)
                ->calculate($this->financingCase, (float) $this->recovered_amount);
        }

        return view('livewire.cases.case-workspace', [
            'timelineItems' => $timeline->timelineForCase($this->financingCase),
            'strategyHistory' => $strategies->history($this->financingCase),
            'activeStrategy' => $strategies->active($this->financingCase),
            'collaterals' => $this->financingCase->collaterals,
            'settlement' => $this->financingCase->settlement,
            'methods' => ResolutionMethodEnum::cases(),
            'calculation' => $calculation,
            'canUpdate' => Gate::allows('update', $this->financingCase),
            'canDelete' => Gate::allows('delete', $this->financingCase),
            'canCreateAction' => Gate::allows('create', ActionLog::class),
            'canSubmitSettlement' => Gate::allows('create', CaseSettlement::class),
            'branches' => Branch::query()->orderBy('name')->get(),
            'pics' => User::query()->role('Legal Officer')->orderBy('name')->get(),
            'categories' => PortfolioCategoryEnum::cases(),
            'payments' => $this->financingCase->payments()->with('recorder')->get(),
            'outstanding' => $payments->summary($this->financingCase),
        ]);
    }
}
