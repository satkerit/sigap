<?php

namespace App\Livewire\Reports;

use App\Models\Branch;
use App\Models\User;
use App\Services\LegalKpiService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Pusat laporan: filter periode & cabang, ringkasan KPI, dan unduh ekspor
 * Excel/PDF (Blueprint §5.4, T5.1–T5.3).
 */
#[Layout('components.layouts.app')]
class ReportCenter extends Component
{
    public string $startDate = '';

    public string $endDate = '';

    public string $branchId = '';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
    }

    public function render(LegalKpiService $kpi): View
    {
        $user = auth()->user();
        $isOverseer = $user->hasAnyRole(User::OVERSEER_ROLES);

        $branches = $isOverseer
            ? Branch::query()->orderBy('name')->get()
            : Branch::query()->whereKey($user->branch_id)->get();

        $effectiveBranchId = $isOverseer
            ? ($this->branchId !== '' ? (int) $this->branchId : null)
            : $user->branch_id;

        return view('livewire.reports.report-center', [
            'branches' => $branches,
            'isOverseer' => $isOverseer,
            'summary' => $kpi->summary(['branch_id' => $effectiveBranchId]),
            'perBranch' => $kpi->perBranch(),
        ]);
    }
}
