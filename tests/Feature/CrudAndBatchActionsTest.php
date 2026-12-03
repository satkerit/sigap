<?php

namespace Tests\Feature;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use App\Livewire\Cases\CaseTable;
use App\Livewire\Cases\CaseWorkspace;
use App\Livewire\Master\BranchManager;
use App\Models\ActionLog;
use App\Models\Branch;
use App\Models\Collateral;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CrudAndBatchActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function headUser(): User
    {
        $user = User::factory()->create(['branch_id' => null]);
        $user->assignRole('Head of Legal');

        return $user;
    }

    public function test_kasus_baru_dapat_dibuat_dari_tabel(): void
    {
        $branch = Branch::factory()->create();
        $this->actingAs($this->headUser());

        Livewire::test(CaseTable::class)
            ->call('create')
            ->set('account_number', 'PMB-NEW-001')
            ->set('cif_number', 'CIF-NEW-001')
            ->set('debtor_name', 'Debitur Baru')
            ->set('form_branch_id', (string) $branch->id)
            ->set('akad_type', 'Murabahah')
            ->set('form_initial_category', PortfolioCategoryEnum::KOL_5->value)
            ->set('os_pokok', '1000000')
            ->set('os_margin', '50000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $case = FinancingCase::query()->where('account_number', 'PMB-NEW-001')->firstOrFail();

        $this->assertSame(CaseStatusEnum::OPEN, $case->status);
        $this->assertEquals(1_050_000, (float) $case->total_obligation);
    }

    public function test_batch_edit_dan_batch_delete_pada_kasus_terpilih(): void
    {
        $branch = Branch::factory()->create();
        $otherBranch = Branch::factory()->create();
        $this->actingAs($this->headUser());

        $ids = FinancingCase::factory()->count(2)->create([
            'branch_id' => $branch->id,
            'status' => CaseStatusEnum::IN_PROGRESS,
        ])->pluck('id')->all();

        $remaining = FinancingCase::factory()->create(['branch_id' => $branch->id]);

        Livewire::test(CaseTable::class)
            ->set('selectedIds', $ids)
            ->set('batch_branch_id', (string) $otherBranch->id)
            ->set('batch_target_completion_date', '2027-01-31')
            ->call('saveBatch')
            ->assertHasNoErrors();

        foreach ($ids as $id) {
            $case = FinancingCase::query()->findOrFail($id);
            $this->assertSame($otherBranch->id, $case->branch_id);
            $this->assertSame('2027-01-31', $case->target_completion_date->toDateString());
        }

        Livewire::test(CaseTable::class)
            ->set('selectedIds', $ids)
            ->call('deleteSelected');

        $this->assertDatabaseMissing('financing_cases', ['id' => $ids[0]]);
        $this->assertDatabaseMissing('financing_cases', ['id' => $ids[1]]);
        $this->assertDatabaseHas('financing_cases', ['id' => $remaining->id]);
    }

    public function test_legal_officer_tidak_dapat_batch_delete(): void
    {
        $branch = Branch::factory()->create();
        $officer = User::factory()->create(['branch_id' => $branch->id]);
        $officer->assignRole('Legal Officer');
        $this->actingAs($officer);

        $cases = FinancingCase::factory()->count(2)->create(['branch_id' => $branch->id]);

        Livewire::test(CaseTable::class)
            ->set('selectedIds', $cases->pluck('id')->all())
            ->call('deleteSelected');

        $this->assertDatabaseCount('financing_cases', 2);
    }

    public function test_agunan_dapat_ditambah_diubah_dan_dihapus(): void
    {
        $branch = Branch::factory()->create();
        $case = FinancingCase::factory()->create(['branch_id' => $branch->id]);
        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openCollateralModal')
            ->set('collateral_type', 'SHM')
            ->set('certificate_no', 'SHM-001')
            ->set('market_value', '500000000')
            ->set('liquidation_value', '400000000')
            ->call('saveCollateral')
            ->assertHasNoErrors();

        $collateral = Collateral::query()->where('certificate_no', 'SHM-001')->firstOrFail();

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openCollateralModal', $collateral->id)
            ->set('collateral_type', 'SHM (diubah)')
            ->call('saveCollateral')
            ->assertHasNoErrors();

        $this->assertSame('SHM (diubah)', $collateral->refresh()->type);

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('deleteCollateral', $collateral->id);

        $this->assertDatabaseMissing('collaterals', ['id' => $collateral->id]);
    }

    public function test_tahapan_gerak_aksi_dapat_diubah_dan_dihapus(): void
    {
        $branch = Branch::factory()->create();
        $case = FinancingCase::factory()->create(['branch_id' => $branch->id]);
        $strategy = ResolutionStrategy::factory()->create(['financing_case_id' => $case->id]);
        $action = ActionLog::factory()->create([
            'resolution_strategy_id' => $strategy->id,
            'stage_title' => 'Somasi Pertama',
        ]);

        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('openActionEdit', $action->id)
            ->assertSet('editingActionId', $action->id)
            ->set('stage_title', 'Somasi Kedua')
            ->call('updateAction')
            ->assertHasNoErrors();

        $this->assertSame('Somasi Kedua', $action->refresh()->stage_title);

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('deleteAction', $action->id);

        $this->assertDatabaseMissing('action_logs', ['id' => $action->id]);
    }

    public function test_jalur_yang_memiliki_gerak_aksi_tidak_dapat_dihapus(): void
    {
        $branch = Branch::factory()->create();
        $case = FinancingCase::factory()->create(['branch_id' => $branch->id]);
        $strategy = ResolutionStrategy::factory()->create(['financing_case_id' => $case->id]);
        ActionLog::factory()->create(['resolution_strategy_id' => $strategy->id]);

        $this->actingAs($this->headUser());

        Livewire::test(CaseWorkspace::class, ['financingCase' => $case])
            ->call('deleteStrategy', $strategy->id);

        $this->assertDatabaseHas('resolution_strategies', ['id' => $strategy->id]);
    }

    public function test_batch_rename_cabang_dan_penghapusan_massal(): void
    {
        $admin = User::factory()->create(['branch_id' => null]);
        $admin->assignRole('Super Admin');
        $this->actingAs($admin);

        $targets = Branch::factory()->count(2)->create();
        $kept = Branch::factory()->create(['name' => 'Cabang Tetap']);

        Livewire::test(BranchManager::class)
            ->set('selectedIds', $targets->pluck('id')->all())
            ->call('openBatchModal')
            ->set('name', 'Cabang Hasil Batch')
            ->call('saveBatch')
            ->assertHasNoErrors();

        foreach ($targets as $branch) {
            $this->assertSame('Cabang Hasil Batch', $branch->refresh()->name);
        }

        Livewire::test(BranchManager::class)
            ->set('selectedIds', $targets->pluck('id')->all())
            ->call('deleteSelected');

        $this->assertDatabaseCount('branches', 1);
        $this->assertDatabaseHas('branches', ['id' => $kept->id]);
    }
}
