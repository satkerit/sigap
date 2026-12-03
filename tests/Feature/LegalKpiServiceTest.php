<?php

namespace Tests\Feature;

use App\Enums\CaseStatusEnum;
use App\Enums\ResolutionCategoryEnum;
use App\Enums\ResolutionMethodEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Models\Branch;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use App\Services\LegalKpiService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalKpiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_ringkasan_kpi_menghitung_portofolio_dan_recovery(): void
    {
        $branch = Branch::factory()->create();
        $officer = User::factory()->create(['branch_id' => $branch->id]);
        $officer->assignRole('Legal Officer');

        $case = FinancingCase::factory()->create([
            'branch_id' => $branch->id,
            'pic_legal_id' => $officer->id,
            'total_obligation' => 100_000_000,
            'status' => CaseStatusEnum::OPEN,
        ]);

        CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
            'recovered_amount' => 40_000_000,
            'cutloss_amount' => 60_000_000,
            'settlement_date' => now(),
        ]);

        $summary = app(LegalKpiService::class)->summary();

        $this->assertSame(1, $summary['total_cases']);
        $this->assertSame(0, $summary['closed_cases']);
        $this->assertSame(100_000_000.0, $summary['total_portfolio']);
        $this->assertSame(40_000_000.0, $summary['recovery_this_month']);
        $this->assertSame(60_000_000.0, $summary['total_cutloss']);
        $this->assertSame(0.0, $summary['completion_ratio']);
    }

    public function test_ringkasan_kpi_terfilter_per_cabang(): void
    {
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        FinancingCase::factory()->create(['branch_id' => $branchA->id, 'total_obligation' => 10_000_000]);
        FinancingCase::factory()->create(['branch_id' => $branchB->id, 'total_obligation' => 30_000_000]);

        $summary = app(LegalKpiService::class)->summary(['branch_id' => $branchB->id]);

        $this->assertSame(1, $summary['total_cases']);
        $this->assertSame(30_000_000.0, $summary['total_portfolio']);
    }

    public function test_kinerja_per_pic_mengurutkan_berdasarkan_recovery(): void
    {
        $branch = Branch::factory()->create();
        $low = User::factory()->create(['branch_id' => $branch->id]);
        $high = User::factory()->create(['branch_id' => $branch->id]);
        $low->assignRole('Legal Officer');
        $high->assignRole('Legal Officer');

        $lowCase = FinancingCase::factory()->create(['branch_id' => $branch->id, 'pic_legal_id' => $low->id]);
        $highCase = FinancingCase::factory()->create(['branch_id' => $branch->id, 'pic_legal_id' => $high->id]);

        CaseSettlement::factory()->create([
            'financing_case_id' => $lowCase->id,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
            'recovered_amount' => 10_000_000,
        ]);
        CaseSettlement::factory()->create([
            'financing_case_id' => $highCase->id,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
            'recovered_amount' => 90_000_000,
        ]);

        $leaderboard = app(LegalKpiService::class)->perPic();

        $this->assertSame($high->id, $leaderboard->first()['user']->id);
        $this->assertSame(90_000_000.0, $leaderboard->first()['recovery']);
        $this->assertSame(1, $leaderboard->first()['total_cases']);
    }

    public function test_kinerja_per_cabang_menghitung_total_dan_recovery(): void
    {
        $branch = Branch::factory()->create();
        $case = FinancingCase::factory()->create([
            'branch_id' => $branch->id,
            'status' => CaseStatusEnum::CLOSED,
        ]);

        CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
            'recovered_amount' => 25_000_000,
        ]);

        $row = app(LegalKpiService::class)->perBranch()->firstWhere('branch.id', $branch->id);

        $this->assertSame(1, $row['total_cases']);
        $this->assertSame(1, $row['closed_cases']);
        $this->assertSame(25_000_000.0, $row['recovery']);
    }

    public function test_distribusi_kasus_per_kategori_jalur(): void
    {
        $case = FinancingCase::factory()->create();

        ResolutionStrategy::factory()->create([
            'financing_case_id' => $case->id,
            'category' => ResolutionCategoryEnum::LITIGASI,
            'method' => ResolutionMethodEnum::GUGATAN_UMUM,
        ]);

        $distribution = app(LegalKpiService::class)->perStrategyCategory();

        $this->assertCount(3, $distribution);
        $litigasi = $distribution->firstWhere('label', 'Gugatan (Litigasi)');

        $this->assertSame(1, $litigasi['total']);
    }

    public function test_kepatuhan_sla_penuh_bila_tidak_ada_agenda_terlambat(): void
    {
        $officer = User::factory()->create();

        $this->assertSame(100.0, app(LegalKpiService::class)->slaCompliance($officer->id));
    }
}
