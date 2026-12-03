<?php

namespace Database\Factories;

use App\Models\ActionLog;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActionLog>
 */
class ActionLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $actionDate = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'resolution_strategy_id' => ResolutionStrategy::factory(),
            'created_by' => User::factory(),
            'stage_code' => strtoupper(fake()->bothify('STG-###')),
            'stage_title' => fake()->randomElement([
                'Surat Somasi 1',
                'Kunjungan Lapangan',
                'Berita Acara Negosiasi',
                'Pendaftaran Gugatan',
                'Sidang Pertama',
                'Mediasi',
                'Penjualan Jaminan',
                'Akad Restrukturisasi',
            ]),
            'description' => fake()->paragraph(),
            'action_date' => $actionDate,
            'next_action_date' => fake()->dateTimeBetween($actionDate, '+1 month'),
            'legal_cost' => fake()->numberBetween(0, 5_000_000),
        ];
    }
}
