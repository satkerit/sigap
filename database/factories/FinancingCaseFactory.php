<?php

namespace Database\Factories;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use App\Models\Branch;
use App\Models\FinancingCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinancingCase>
 */
class FinancingCaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pokok = fake()->numberBetween(50_000_000, 900_000_000);
        $margin = (int) round($pokok * fake()->randomFloat(2, 0.05, 0.25));

        return [
            'account_number' => 'PMB'.fake()->unique()->numerify('##########'),
            'cif_number' => 'CIF'.fake()->numerify('########'),
            'debtor_name' => fake()->name(),
            'branch_id' => Branch::factory(),
            'pic_legal_id' => User::factory(),
            'akad_type' => fake()->randomElement(['Murabahah', 'Musyarakah', 'Mudharabah', 'Ijarah']),
            'initial_category' => fake()->randomElement(PortfolioCategoryEnum::cases()),
            'os_pokok' => $pokok,
            'os_margin' => $margin,
            'total_obligation' => $pokok + $margin,
            'status' => CaseStatusEnum::OPEN,
            'target_completion_date' => fake()->dateTimeBetween('now', '+1 year'),
        ];
    }
}
