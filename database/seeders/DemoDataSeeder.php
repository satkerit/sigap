<?php

namespace Database\Seeders;

use App\Enums\CaseStatusEnum;
use App\Enums\ResolutionCategoryEnum;
use App\Enums\ResolutionMethodEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\ActionDocument;
use App\Models\ActionLog;
use App\Models\Branch;
use App\Models\CaseSettlement;
use App\Models\Collateral;
use App\Models\FinancingCase;
use App\Models\ProbationMonitoring;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $branchIds = Branch::pluck('id')->all();
        $officerIds = User::role('Legal Officer')->pluck('id')->all();

        FinancingCase::factory()
            ->count(12)
            ->create([
                'branch_id' => fn () => fake()->randomElement($branchIds),
                'pic_legal_id' => fn () => fake()->randomElement($officerIds),
            ])
            ->each(function (FinancingCase $case) use ($officerIds) {
                Collateral::factory()
                    ->count(fake()->numberBetween(1, 2))
                    ->create(['financing_case_id' => $case->id]);

                $strategy = ResolutionStrategy::factory()->create([
                    'financing_case_id' => $case->id,
                ]);

                ActionLog::factory()
                    ->count(fake()->numberBetween(2, 4))
                    ->create([
                        'resolution_strategy_id' => $strategy->id,
                        'created_by' => fn () => fake()->randomElement($officerIds),
                    ])
                    ->each(function (ActionLog $actionLog) {
                        ActionDocument::factory()
                            ->count(fake()->numberBetween(1, 2))
                            ->create(['action_log_id' => $actionLog->id]);
                    });
            });

        $this->seedProbationCase($branchIds, $officerIds);
        $this->seedClosedCase($branchIds, $officerIds);
    }

    /**
     * @param  list<int>  $branchIds
     * @param  list<int>  $officerIds
     */
    private function seedProbationCase(array $branchIds, array $officerIds): void
    {
        $case = FinancingCase::factory()->create([
            'branch_id' => fake()->randomElement($branchIds),
            'pic_legal_id' => fake()->randomElement($officerIds),
            'status' => CaseStatusEnum::PROBATION,
        ]);

        ResolutionStrategy::factory()->create([
            'financing_case_id' => $case->id,
            'category' => ResolutionCategoryEnum::PENYEHATAN->value,
            'method' => ResolutionMethodEnum::RESTRUKTURISASI->value,
        ]);

        foreach (range(1, 3) as $month) {
            $paid = $month <= 2;

            ProbationMonitoring::factory()->create([
                'financing_case_id' => $case->id,
                'month_no' => $month,
                'is_paid' => $paid,
                'paid_at' => $paid ? now()->subMonths(3 - $month) : null,
                'verified_by' => $paid ? fake()->randomElement($officerIds) : null,
            ]);
        }
    }

    /**
     * @param  list<int>  $branchIds
     * @param  list<int>  $officerIds
     */
    private function seedClosedCase(array $branchIds, array $officerIds): void
    {
        $case = FinancingCase::factory()->create([
            'branch_id' => fake()->randomElement($branchIds),
            'pic_legal_id' => fake()->randomElement($officerIds),
            'status' => CaseStatusEnum::CLOSED,
        ]);

        CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'outcome_type' => SettlementOutcomeEnum::PELUNASAN_CUTLOSS,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
            'approved_by' => User::role('Direksi')->value('id'),
            'settlement_date' => now()->subDays(10),
        ]);
    }
}
