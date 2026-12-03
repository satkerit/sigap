<?php

namespace Tests\Feature;

use App\Enums\ResolutionMethodEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Models\Branch;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function overseer(): User
    {
        $head = User::factory()->create();
        $head->assignRole('Head of Legal');

        return $head;
    }

    public function test_rekap_kinerja_legal_dapat_diunduh_sebagai_excel(): void
    {
        $this->actingAs($this->overseer())
            ->get('/reports/performance.xlsx')
            ->assertOk();
    }

    public function test_lembar_persetujuan_cutloss_terunduh_sebagai_pdf(): void
    {
        $case = FinancingCase::factory()->create();
        CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'recovered_amount' => 80_000_000,
            'cutloss_amount' => 20_000_000,
        ]);

        $response = $this->actingAs($this->overseer())
            ->get("/cases/{$case->id}/settlement.pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_berita_acara_terunduh_sebagai_pdf(): void
    {
        $case = FinancingCase::factory()->create();
        $strategy = ResolutionStrategy::factory()->create([
            'financing_case_id' => $case->id,
            'method' => ResolutionMethodEnum::RESTRUKTURISASI,
        ]);
        $strategy->actionLogs()->create([
            'created_by' => User::factory()->create()->id,
            'stage_code' => 'STG-001',
            'stage_title' => 'Akad Restrukturisasi',
            'action_date' => now()->toDateString(),
        ]);
        CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'approval_status' => SettlementApprovalStatusEnum::APPROVED,
        ]);

        $response = $this->actingAs($this->overseer())
            ->get("/cases/{$case->id}/berita-acara.pdf");

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_lembar_persetujuan_404_bila_belum_ada_penyelesaian(): void
    {
        $case = FinancingCase::factory()->create();

        $this->actingAs($this->overseer())
            ->get("/cases/{$case->id}/settlement.pdf")
            ->assertNotFound();
    }

    public function test_pdf_kasus_cabang_lain_ditolak(): void
    {
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        $caseLain = FinancingCase::factory()->create(['branch_id' => $branchB->id]);
        CaseSettlement::factory()->create(['financing_case_id' => $caseLain->id]);

        $officer = User::factory()->create(['branch_id' => $branchA->id]);
        $officer->assignRole('Legal Officer');

        $this->actingAs($officer)
            ->get("/cases/{$caseLain->id}/settlement.pdf")
            ->assertForbidden();
    }
}
