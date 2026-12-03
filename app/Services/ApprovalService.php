<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Alur persetujuan bertingkat (maker → checker → approver) untuk penutupan kasus
 * dan penyelesaian cut-loss.
 */
class ApprovalService
{
    /**
     * Maker mengajukan pengajuan penutupan kasus / cut-loss (status PENDING).
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(FinancingCase $case, array $data, User $maker): CaseSettlement
    {
        return DB::transaction(function () use ($case, $data, $maker) {
            return CaseSettlement::updateOrCreate(
                ['financing_case_id' => $case->id],
                [
                    'outcome_type' => $data['outcome_type'] ?? SettlementOutcomeEnum::PELUNASAN_CUTLOSS->value,
                    'recovered_amount' => $data['recovered_amount'] ?? 0,
                    'cutloss_amount' => $data['cutloss_amount'] ?? 0,
                    'settlement_date' => $data['settlement_date'] ?? now()->toDateString(),
                    'approval_status' => SettlementApprovalStatusEnum::PENDING->value,
                    'submitted_by' => $maker->id,
                    'approved_by' => null,
                    'notes' => $data['notes'] ?? null,
                ],
            );
        });
    }

    /**
     * Approver menyetujui pengajuan; kasus otomatis ditutup.
     */
    public function approve(CaseSettlement $settlement, User $approver): CaseSettlement
    {
        $this->guardSelfApproval($settlement, $approver);

        return DB::transaction(function () use ($settlement, $approver) {
            $settlement->update([
                'approval_status' => SettlementApprovalStatusEnum::APPROVED->value,
                'approved_by' => $approver->id,
            ]);

            $settlement->financingCase?->update(['status' => CaseStatusEnum::CLOSED]);

            return $settlement->refresh();
        });
    }

    /**
     * Approver menolak pengajuan; kasus tetap terbuka untuk diperbaiki.
     */
    public function reject(CaseSettlement $settlement, User $approver, ?string $notes = null): CaseSettlement
    {
        $this->guardSelfApproval($settlement, $approver);

        $settlement->update([
            'approval_status' => SettlementApprovalStatusEnum::REJECTED->value,
            'approved_by' => $approver->id,
            'notes' => $notes ?? $settlement->notes,
        ]);

        return $settlement->refresh();
    }

    /**
     * Pengaju tidak boleh menyetujui/menolak pengajuannya sendiri (pemisahan tugas).
     */
    private function guardSelfApproval(CaseSettlement $settlement, User $approver): void
    {
        $makerId = $settlement->submitted_by ?? $settlement->financingCase?->pic_legal_id;

        if ($makerId === $approver->id) {
            throw new InvalidArgumentException('Pengaju tidak boleh menyetujui pengajuannya sendiri.');
        }
    }
}
