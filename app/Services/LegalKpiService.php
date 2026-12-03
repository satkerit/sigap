<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Enums\ResolutionCategoryEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Models\ActionLog;
use App\Models\Branch;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung indikator kinerja (KPI) Legal Corporate per PIC, per cabang, dan per jalur.
 */
class LegalKpiService
{
    /**
     * Ringkasan KPI untuk kartu dashboard eksekutif.
     *
     * @param  array{branch_id?: int|null}  $filters
     * @return array<string, float|int>
     */
    public function summary(array $filters = []): array
    {
        $branchId = $filters['branch_id'] ?? null;

        $caseQuery = fn () => FinancingCase::query()
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId));

        $settlementQuery = fn () => CaseSettlement::query()
            ->where('approval_status', SettlementApprovalStatusEnum::APPROVED->value)
            ->when($branchId, fn ($query) => $query->whereHas(
                'financingCase',
                fn ($inner) => $inner->where('branch_id', $branchId)
            ));

        $total = $caseQuery()->count();
        $closed = $caseQuery()->where('status', CaseStatusEnum::CLOSED->value)->count();

        return [
            'total_portfolio' => (float) $caseQuery()->sum('total_obligation'),
            'recovery_this_month' => (float) $settlementQuery()
                ->whereBetween('settlement_date', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('recovered_amount'),
            'completion_ratio' => $total > 0 ? round($closed / $total * 100, 1) : 0.0,
            'total_cutloss' => (float) $settlementQuery()->sum('cutloss_amount'),
            'total_cases' => $total,
            'closed_cases' => $closed,
            'active_cases' => $total - $closed,
        ];
    }

    /**
     * Peringkat kinerja PIC Legal (leaderboard).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function perPic(?int $branchId = null, int $limit = 10): Collection
    {
        $users = User::query()
            ->role('Legal Officer')
            ->with('branch')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->get();

        if ($users->isEmpty()) {
            return collect();
        }

        $userIds = $users->pluck('id')->all();

        $caseStats = FinancingCase::query()
            ->whereIn('pic_legal_id', $userIds)
            ->selectRaw(
                'pic_legal_id, COUNT(*) as total_cases, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_cases',
                [CaseStatusEnum::CLOSED->value]
            )
            ->groupBy('pic_legal_id')
            ->get()
            ->keyBy('pic_legal_id');

        $recoveryStats = CaseSettlement::query()
            ->join('financing_cases', 'financing_cases.id', '=', 'case_settlements.financing_case_id')
            ->whereIn('financing_cases.pic_legal_id', $userIds)
            ->where('case_settlements.approval_status', SettlementApprovalStatusEnum::APPROVED->value)
            ->selectRaw('financing_cases.pic_legal_id as pic_legal_id, SUM(case_settlements.recovered_amount) as recovery')
            ->groupBy('financing_cases.pic_legal_id')
            ->pluck('recovery', 'pic_legal_id');

        $slaStats = $this->slaComplianceByUser($userIds);

        return $users
            ->map(function (User $user) use ($caseStats, $recoveryStats, $slaStats) {
                $stats = $caseStats->get($user->id);

                return [
                    'user' => $user,
                    'total_cases' => (int) ($stats->total_cases ?? 0),
                    'completed_cases' => (int) ($stats->completed_cases ?? 0),
                    'recovery' => (float) ($recoveryStats[$user->id] ?? 0),
                    'sla_compliance' => $slaStats[$user->id] ?? 100.0,
                ];
            })
            ->sortByDesc('recovery')
            ->values()
            ->take($limit);
    }

    /**
     * Kepatuhan SLA: proporsi catatan gerak aksi yang tidak melewati jadwal tindak lanjut.
     */
    public function slaCompliance(int $userId): float
    {
        $total = ActionLog::query()->where('created_by', $userId)->count();

        if ($total === 0) {
            return 100.0;
        }

        $overdue = ActionLog::query()
            ->where('created_by', $userId)
            ->whereNotNull('next_action_date')
            ->where('next_action_date', '<', today())
            ->whereHas('resolutionStrategy.financingCase', fn ($query) => $query
                ->where('status', '!=', CaseStatusEnum::CLOSED->value))
            ->count();

        return round((1 - $overdue / $total) * 100, 1);
    }

    /**
     * Kepatuhan SLA untuk banyak pengguna sekaligus (menghindari N+1).
     *
     * @param  array<int, int>  $userIds
     * @return Collection<int, float>
     */
    private function slaComplianceByUser(array $userIds): Collection
    {
        $totals = ActionLog::query()
            ->whereIn('created_by', $userIds)
            ->selectRaw('created_by, COUNT(*) as total')
            ->groupBy('created_by')
            ->pluck('total', 'created_by');

        $overdue = ActionLog::query()
            ->whereIn('created_by', $userIds)
            ->whereNotNull('next_action_date')
            ->where('next_action_date', '<', today())
            ->whereHas('resolutionStrategy.financingCase', fn ($query) => $query
                ->where('status', '!=', CaseStatusEnum::CLOSED->value))
            ->selectRaw('created_by, COUNT(*) as overdue')
            ->groupBy('created_by')
            ->pluck('overdue', 'created_by');

        return collect($userIds)->mapWithKeys(function (int $id) use ($totals, $overdue) {
            $total = (int) ($totals[$id] ?? 0);

            if ($total === 0) {
                return [$id => 100.0];
            }

            return [$id => round((1 - (int) ($overdue[$id] ?? 0) / $total) * 100, 1)];
        });
    }

    /**
     * Kinerja per cabang.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function perBranch(): Collection
    {
        $closedByBranch = FinancingCase::query()
            ->where('status', CaseStatusEnum::CLOSED->value)
            ->selectRaw('branch_id, COUNT(*) as closed_cases')
            ->groupBy('branch_id')
            ->pluck('closed_cases', 'branch_id');

        $recoveryByBranch = CaseSettlement::query()
            ->join('financing_cases', 'financing_cases.id', '=', 'case_settlements.financing_case_id')
            ->where('case_settlements.approval_status', SettlementApprovalStatusEnum::APPROVED->value)
            ->selectRaw('financing_cases.branch_id as branch_id, SUM(case_settlements.recovered_amount) as recovery')
            ->groupBy('financing_cases.branch_id')
            ->pluck('recovery', 'branch_id');

        return Branch::query()
            ->withCount('financingCases')
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch) => [
                'branch' => $branch,
                'total_cases' => $branch->financing_cases_count,
                'closed_cases' => (int) ($closedByBranch[$branch->id] ?? 0),
                'recovery' => (float) ($recoveryByBranch[$branch->id] ?? 0),
            ]);
    }

    /**
     * Distribusi kasus per jalur penyelesaian (untuk grafik).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function perStrategyCategory(): Collection
    {
        $counts = ResolutionStrategy::query()
            ->select('category', DB::raw('COUNT(DISTINCT financing_case_id) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');

        return collect(ResolutionCategoryEnum::cases())
            ->map(fn (ResolutionCategoryEnum $category) => [
                'category' => $category,
                'label' => $category->label(),
                'total' => (int) ($counts[$category->value] ?? 0),
            ]);
    }
}
