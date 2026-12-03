<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\ProbationMonitoring;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengelola masa pemantauan (probation) pembiayaan hasil restrukturisasi: checklist
 * angsuran bulan 1–3 dan penutupan menjadi KEMBALI_LANCAR.
 */
class ProbationService
{
    public const MONTHS = 3;

    /**
     * Memulai masa pemantauan: membuat checklist 3 bulan dan mengubah status kasus.
     */
    public function start(FinancingCase $case): FinancingCase
    {
        return DB::transaction(function () use ($case) {
            foreach (range(1, self::MONTHS) as $month) {
                ProbationMonitoring::firstOrCreate(
                    ['financing_case_id' => $case->id, 'month_no' => $month],
                    ['is_paid' => false],
                );
            }

            $case->update(['status' => CaseStatusEnum::PROBATION]);

            return $case->refresh();
        });
    }

    /**
     * Menandai pembayaran angsuran suatu bulan sebagai lunas / batal.
     */
    public function markPaid(ProbationMonitoring $monitoring, User $verifier, bool $paid = true): ProbationMonitoring
    {
        $monitoring->update([
            'is_paid' => $paid,
            'paid_at' => $paid ? now() : null,
            'verified_by' => $paid ? $verifier->id : null,
        ]);

        return $monitoring->refresh();
    }

    /**
     * Kasus layak naik menjadi KEMBALI_LANCAR bila seluruh angsuran terbayar penuh.
     */
    public function isEligible(FinancingCase $case): bool
    {
        $months = $case->probationMonitorings;

        if ($months->count() < self::MONTHS) {
            return false;
        }

        return $months->every(fn (ProbationMonitoring $month) => $month->is_paid);
    }

    /**
     * Menutup kasus probation sebagai KEMBALI_LANCAR setelah syarat terpenuhi.
     */
    public function closeAsRecovered(FinancingCase $case, User $approver, ?string $notes = null): CaseSettlement
    {
        if (! $this->isEligible($case)) {
            throw new InvalidArgumentException('Masa pemantauan belum terpenuhi seluruhnya.');
        }

        return DB::transaction(function () use ($case, $approver, $notes) {
            $settlement = CaseSettlement::updateOrCreate(
                ['financing_case_id' => $case->id],
                [
                    'outcome_type' => SettlementOutcomeEnum::KEMBALI_LANCAR->value,
                    'recovered_amount' => $case->total_obligation,
                    'cutloss_amount' => 0,
                    'settlement_date' => now()->toDateString(),
                    'approval_status' => SettlementApprovalStatusEnum::APPROVED->value,
                    'approved_by' => $approver->id,
                    'notes' => $notes,
                ],
            );

            $case->update(['status' => CaseStatusEnum::CLOSED]);

            return $settlement;
        });
    }
}
