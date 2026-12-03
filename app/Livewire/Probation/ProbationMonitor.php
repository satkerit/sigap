<?php

namespace App\Livewire\Probation;

use App\Enums\CaseStatusEnum;
use App\Models\FinancingCase;
use App\Models\ProbationMonitoring;
use App\Services\ProbationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pemantauan masa probation: checklist angsuran bulan 1–3 dan penutupan kasus
 * menjadi KEMBALI_LANCAR setelah seluruh syarat terpenuhi (Blueprint §5.3).
 */
#[Layout('components.layouts.app')]
class ProbationMonitor extends Component
{
    use WithPagination;
    public function togglePaid(int $monitoringId, ProbationService $probation): void
    {
        $monitoring = ProbationMonitoring::query()->findOrFail($monitoringId);

        Gate::authorize('manageProbation', $monitoring->financingCase);

        $probation->markPaid($monitoring, auth()->user(), ! $monitoring->is_paid);

        session()->flash('status', 'Status angsuran diperbarui.');
    }

    public function close(int $caseId, ProbationService $probation): void
    {
        $case = FinancingCase::query()->findOrFail($caseId);

        Gate::authorize('manageProbation', $case);

        try {
            $probation->closeAsRecovered($case, auth()->user());
            session()->flash('status', 'Kasus ditutup sebagai Kembali Lancar.');
        } catch (InvalidArgumentException $exception) {
            session()->flash('error', $exception->getMessage());
        }
    }

    public function render(): View
    {
        $cases = FinancingCase::query()
            ->where('status', CaseStatusEnum::PROBATION->value)
            ->visibleTo(auth()->user())
            ->with(['branch', 'picLegal', 'probationMonitorings.verifier'])
            ->orderBy('target_completion_date')
            ->paginate(12);

        return view('livewire.probation.probation-monitor', [
            'cases' => $cases,
            'months' => ProbationService::MONTHS,
        ]);
    }
}
