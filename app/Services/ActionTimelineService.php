<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Models\ActionLog;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Mencatat gerak aksi harian (log tahapan) dan membangun kronologi timeline per kasus.
 */
class ActionTimelineService
{
    /**
     * Menambah satu catatan tahapan pada sebuah jalur penyelesaian.
     *
     * @param  array<string, mixed>  $data
     */
    public function addAction(ResolutionStrategy $strategy, array $data, User $creator): ActionLog
    {
        $data['resolution_strategy_id'] = $strategy->id;
        $data['created_by'] = $creator->id;

        return ActionLog::create($data);
    }

    /**
     * Kronologi gerak aksi pada satu kasus (terbaru lebih dahulu), dibatasi 200 entri terakhir.
     *
     * @return Collection<int, ActionLog>
     */
    public function timelineForCase(FinancingCase $case, int $limit = 200): Collection
    {
        return ActionLog::query()
            ->whereHas('resolutionStrategy', fn ($query) => $query->where('financing_case_id', $case->id))
            ->with(['creator', 'documents.actionLog.resolutionStrategy.financingCase', 'resolutionStrategy'])
            ->orderByDesc('action_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Agenda tindak lanjut dalam N hari ke depan pada kasus yang belum selesai.
     *
     * @return Collection<int, ActionLog>
     */
    public function upcomingAgenda(int $days = 7, ?int $branchId = null): Collection
    {
        return ActionLog::query()
            ->whereNotNull('next_action_date')
            ->whereBetween('next_action_date', [today(), today()->addDays($days)])
            ->whereHas('resolutionStrategy.financingCase', function ($query) use ($branchId) {
                $query->where('status', '!=', CaseStatusEnum::CLOSED->value);

                if ($branchId !== null) {
                    $query->where('branch_id', $branchId);
                }
            })
            ->with(['resolutionStrategy.financingCase.branch', 'creator'])
            ->orderBy('next_action_date')
            ->get();
    }

    /**
     * Memperbarui jadwal tindak lanjut berikutnya.
     */
    public function updateNextActionDate(ActionLog $actionLog, ?string $date): ActionLog
    {
        $actionLog->update(['next_action_date' => $date]);

        return $actionLog->refresh();
    }
}
