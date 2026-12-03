<?php

namespace Database\Factories;

use App\Models\Collateral;
use App\Models\FinancingCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Collateral>
 */
class CollateralFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $market = fake()->numberBetween(100_000_000, 1_500_000_000);

        return [
            'financing_case_id' => FinancingCase::factory(),
            'type' => fake()->randomElement(['Tanah & Bangunan', 'Kendaraan', 'Deposito', 'Mesin/Inventaris']),
            'certificate_no' => fake()->bothify('SHM-####/????'),
            'market_value' => $market,
            'liquidation_value' => (int) round($market * 0.8),
            'is_ayda' => fake()->boolean(20),
        ];
    }
}
