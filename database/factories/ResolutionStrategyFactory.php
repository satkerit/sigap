<?php

namespace Database\Factories;

use App\Enums\ResolutionMethodEnum;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResolutionStrategy>
 */
class ResolutionStrategyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $method = fake()->randomElement(ResolutionMethodEnum::cases());
        $litigation = in_array($method, [
            ResolutionMethodEnum::GUGATAN_SEDERHANA,
            ResolutionMethodEnum::GUGATAN_UMUM,
        ], true);

        return [
            'financing_case_id' => FinancingCase::factory(),
            'category' => $method->category()->value,
            'method' => $method->value,
            'court_case_no' => $litigation ? fake()->bothify('####/Pdt.G/####/PA-??') : null,
            'court_name' => $litigation ? 'Pengadilan Agama '.fake()->city() : null,
            'status' => 'ACTIVE',
            'started_at' => fake()->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
