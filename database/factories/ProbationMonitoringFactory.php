<?php

namespace Database\Factories;

use App\Models\FinancingCase;
use App\Models\ProbationMonitoring;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProbationMonitoring>
 */
class ProbationMonitoringFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isPaid = fake()->boolean(70);

        return [
            'financing_case_id' => FinancingCase::factory(),
            'month_no' => fake()->numberBetween(1, 3),
            'is_paid' => $isPaid,
            'paid_at' => $isPaid ? fake()->dateTimeBetween('-3 months', 'now') : null,
            'verified_by' => null,
        ];
    }
}
