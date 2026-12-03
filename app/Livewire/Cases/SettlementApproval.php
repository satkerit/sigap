<?php

namespace App\Livewire\Cases;

use App\Enums\SettlementApprovalStatusEnum;
use App\Models\CaseSettlement;
use App\Services\ApprovalService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Antarmuka persetujuan bertingkat (checker/approver) untuk penyelesaian cut-loss
 * (Blueprint §5.2). Pengaju tidak dapat menyetujui pengajuannya sendiri.
 */
#[Layout('components.layouts.app')]
class SettlementApproval extends Component
{
    use WithPagination;

    public bool $showRejectModal = false;

    public ?int $rejectingId = null;

    public string $rejectNotes = '';

    public function approve(int $id, ApprovalService $approval): void
    {
        $settlement = CaseSettlement::query()->findOrFail($id);

        Gate::authorize('approve', $settlement);

        $approval->approve($settlement, auth()->user());

        session()->flash('status', 'Pengajuan disetujui; kasus ditutup.');
    }

    public function openRejectModal(int $id): void
    {
        $this->resetValidation();
        $this->rejectingId = $id;
        $this->rejectNotes = '';
        $this->showRejectModal = true;
    }

    public function reject(ApprovalService $approval): void
    {
        $this->validate(['rejectNotes' => ['nullable', 'string', 'max:1000']]);

        $settlement = CaseSettlement::query()->findOrFail($this->rejectingId);

        Gate::authorize('approve', $settlement);

        $approval->reject($settlement, auth()->user(), $this->rejectNotes ?: null);

        $this->reset(['rejectingId', 'rejectNotes', 'showRejectModal']);
        session()->flash('status', 'Pengajuan ditolak.');
    }

    public function render(): View
    {
        $user = auth()->user();

        $pending = CaseSettlement::query()
            ->where('approval_status', SettlementApprovalStatusEnum::PENDING->value)
            ->whereHas('financingCase', fn ($query) => $query->visibleTo($user))
            ->with(['financingCase.branch', 'financingCase.picLegal'])
            ->orderBy('updated_at')
            ->paginate(15);

        $history = CaseSettlement::query()
            ->where('approval_status', '!=', SettlementApprovalStatusEnum::PENDING->value)
            ->whereHas('financingCase', fn ($query) => $query->visibleTo($user))
            ->with(['financingCase.branch', 'financingCase.picLegal', 'approver'])
            ->latest('updated_at')
            ->limit(15)
            ->get();

        return view('livewire.cases.settlement-approval', [
            'pending' => $pending,
            'history' => $history,
        ]);
    }
}
