<?php

namespace Database\Factories;

use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaseSettlement>
 */
class CaseSettlementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $recovered = fake()->numberBetween(10_000_000, 500_000_000);

        return [
            'financing_case_id' => FinancingCase::factory(),
            'outcome_type' => fake()->randomElement(SettlementOutcomeEnum::cases()),
            'recovered_amount' => $recovered,
            'cutloss_amount' => fake()->numberBetween(0, 200_000_000),
            'settlement_date' => fake()->dateTimeBetween('-3 months', 'now'),
            'approval_status' => SettlementApprovalStatusEnum::PENDING,
            'approved_by' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
