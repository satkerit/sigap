<?php

namespace Tests\Feature;

use App\Enums\SettlementApprovalStatusEnum;
use App\Models\Branch;
use App\Models\CaseSettlement;
use App\Models\FinancingCase;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_legal_officer_tidak_dapat_melihat_kasus_cabang_lain(): void
    {
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        $officer = User::factory()->create(['branch_id' => $branchA->id]);
        $officer->assignRole('Legal Officer');

        $caseLain = FinancingCase::factory()->create(['branch_id' => $branchB->id]);

        $this->assertFalse($officer->can('view', $caseLain));
    }

    public function test_legal_officer_dapat_melihat_kasus_cabangnya_sendiri(): void
    {
        $branch = Branch::factory()->create();
        $officer = User::factory()->create(['branch_id' => $branch->id]);
        $officer->assignRole('Legal Officer');

        $case = FinancingCase::factory()->create(['branch_id' => $branch->id]);

        $this->assertTrue($officer->can('view', $case));
    }

    public function test_pengawas_dapat_melihat_kasus_lintas_cabang(): void
    {
        $caseLain = FinancingCase::factory()->create();

        $head = User::factory()->create(['branch_id' => null]);
        $head->assignRole('Head of Legal');

        $this->assertTrue($head->can('view', $caseLain));
    }

    public function test_scope_visible_to_membatasi_query_per_cabang(): void
    {
        $branchA = Branch::factory()->create();
        $branchB = Branch::factory()->create();

        $officer = User::factory()->create(['branch_id' => $branchA->id]);
        $officer->assignRole('Legal Officer');

        FinancingCase::factory()->create(['branch_id' => $branchA->id]);
        FinancingCase::factory()->create(['branch_id' => $branchB->id]);

        $this->assertSame(1, FinancingCase::query()->visibleTo($officer)->count());
    }

    public function test_rute_laporan_menolak_pengguna_tanpa_permission(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('Legal Officer');

        $this->actingAs($officer)->get('/reports')->assertForbidden();
    }

    public function test_rute_laporan_dapat_diakses_pemegang_permission(): void
    {
        $head = User::factory()->create();
        $head->assignRole('Head of Legal');

        $this->actingAs($head)->get('/reports')->assertOk();
        $this->actingAs($head)->get('/reports/cases.xlsx')->assertOk();
    }

    public function test_rute_master_hanya_untuk_super_admin(): void
    {
        $routes = ['/master/branches', '/master/users', '/master/roles', '/master/settings'];

        $officer = User::factory()->create();
        $officer->assignRole('Legal Officer');

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        foreach ($routes as $route) {
            $this->actingAs($officer)->get($route)->assertForbidden();
            $this->actingAs($admin)->get($route)->assertOk();
        }
    }

    public function test_rute_probation_mengikuti_permission(): void
    {
        $officer = User::factory()->create();
        $officer->assignRole('Legal Officer');
        $this->actingAs($officer)->get('/probation')->assertOk();

        $pincab = User::factory()->create();
        $pincab->assignRole('Pincab');
        $this->actingAs($pincab)->get('/probation')->assertForbidden();
    }

    public function test_pengaju_tidak_dapat_menyetujui_penyelesaian_sendiri(): void
    {
        $maker = User::factory()->create();
        $case = FinancingCase::factory()->create(['pic_legal_id' => $maker->id]);
        $settlement = CaseSettlement::factory()->create([
            'financing_case_id' => $case->id,
            'approval_status' => SettlementApprovalStatusEnum::PENDING,
        ]);

        $this->assertFalse($maker->can('approve', $settlement));

        $approver = User::factory()->create();
        $approver->assignRole('Head of Legal');

        $this->assertTrue($approver->can('approve', $settlement));
    }
}
