<?php

namespace App\Services;

use App\Enums\SettlementOutcomeEnum;
use App\Models\FinancingCase;

/**
 * Menghitung recovery, sisa cut-loss, serta proporsi pokok vs margin sesuai prinsip
 * muqassah (potongan pelunasan dipercepat atas margin/bagi hasil yang belum jatuh tempo).
 */
class SettlementCalculatorService
{
    /**
     * @return array{
     *     pokok: float,
     *     margin: float,
     *     total_obligation: float,
     *     recovered_amount: float,
     *     cutloss_amount: float,
     *     recovered_pokok: float,
     *     recovered_margin: float,
     *     outcome_type: SettlementOutcomeEnum
     * }
     */
    public function calculate(FinancingCase $case, float $recoveredAmount): array
    {
        $pokok = (float) $case->os_pokok;
        $margin = (float) $case->os_margin;
        $total = (float) $case->total_obligation;

        if ($total <= 0.0) {
            $total = $pokok + $margin;
        }

        $recovered = max(0.0, min($recoveredAmount, $total));
        $cutloss = round($total - $recovered, 2);

        $outcome = $cutloss <= 0.0
            ? SettlementOutcomeEnum::LUNAS_PENUH
            : SettlementOutcomeEnum::PELUNASAN_CUTLOSS;

        [$recoveredPokok, $recoveredMargin] = $this->splitRecovery($pokok, $margin, $recovered);

        return [
            'pokok' => round($pokok, 2),
            'margin' => round($margin, 2),
            'total_obligation' => round($total, 2),
            'recovered_amount' => round($recovered, 2),
            'cutloss_amount' => $cutloss,
            'recovered_pokok' => $recoveredPokok,
            'recovered_margin' => $recoveredMargin,
            'outcome_type' => $outcome,
        ];
    }

    /**
     * Alokasi recovery: pokok dipenuhi lebih dahulu (kewajiban utama), sisanya ke margin.
     *
     * @return array{0: float, 1: float}
     */
    private function splitRecovery(float $pokok, float $margin, float $recovered): array
    {
        if ($recovered >= $pokok) {
            return [round($pokok, 2), round(min($recovered - $pokok, $margin), 2)];
        }

        return [round($recovered, 2), 0.0];
    }
}
