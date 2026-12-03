<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ActionTimelineService;
use App\Services\LegalKpiService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Executive & Legal KPI Dashboard (Blueprint §5.1).
 */
#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    public function render(LegalKpiService $kpi, ActionTimelineService $timeline): View
    {
        $user = auth()->user();
        $branchId = $user->hasAnyRole(User::OVERSEER_ROLES)
            ? null
            : $user->branch_id;

        return view('livewire.dashboard', [
            'summary' => $kpi->summary(['branch_id' => $branchId]),
            'perBranch' => $kpi->perBranch(),
            'perPic' => $kpi->perPic($branchId),
            'perCategory' => $kpi->perStrategyCategory(),
            'agenda' => $timeline->upcomingAgenda(7, $branchId),
        ]);
    }
}
