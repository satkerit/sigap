<?php

namespace Tests\Feature;

use App\Enums\CaseStatusEnum;
use App\Enums\PortfolioCategoryEnum;
use App\Enums\ResolutionMethodEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\Branch;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\ActionTimelineService;
use App\Services\ApprovalService;
use App\Services\CaseManagementService;
use App\Services\ResolutionStrategyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CaseLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function makeCase(array $attributes = []): FinancingCase
    {
        return FinancingCase::factory()->create($attributes);
    }

    public function test_registrasi_kasus_baru_berstatus_terbuka(): void
    {
        $branch = Branch::factory()->create();

        $case = app(CaseManagementService::class)->register([
            'account_number' => 'PMB0000001',
            'cif_number' => 'CIF0000001',
            'debtor_name' => 'Debitur Uji',
            'branch_id' => $branch->id,
            'akad_type' => 'Murabahah',
            'initial_category' => PortfolioCategoryEnum::KOL_5->value,
            'os_pokok' => 100_000_000,
            'os_margin' => 10_000_000,
            'total_obligation' => 110_000_000,
        ]);

        $this->assertSame(CaseStatusEnum::OPEN, $case->status);
        $this->assertDatabaseHas('financing_cases', ['account_number' => 'PMB0000001']);
    }

    public function test_transisi_status_mengikuti_peta_yang_diizinkan(): void
    {
        $case = $this->makeCase(['status' => CaseStatusEnum::OPEN]);
        $service = app(CaseManagementService::class);

        $this->assertSame(CaseStatusEnum::IN_PROGRESS, $service->startProgress($case)->status);
        $this->assertSame(CaseStatusEnum::CLOSED, $service->close($case)->status);
    }

    public function test_transisi_status_terlarang_ditolak(): void
    {
        $case = $this->makeCase(['status' => CaseStatusEnum::OPEN]);

        $this->expectException(InvalidArgumentException::class);

        app(CaseManagementService::class)->transitionStatus($case, CaseStatusEnum::PROBATION);
    }

    public function test_penugasan_pic_legal(): void
    {
        $case = $this->makeCase();
        $pic = User::factory()->create();

        $updated = app(CaseManagementService::class)->assignPic($case, $pic);

        $this->assertSame($pic->id, $updated->pic_legal_id);
    }

    public function test_eskalasi_jalur_menonaktifkan_jalur_lama(): void
    {
        $case = $this->makeCase();
        $service = app(ResolutionStrategyService::class);

        $first = $service->create($case, [
            'method' => ResolutionMethodEnum::SOMASI->value,
            'started_at' => now()->subMonth()->toDateString(),
        ]);

        $second = $service->escalate($case, [
            'method' => ResolutionMethodEnum::GUGATAN_SEDERHANA->value,
            'started_at' => now()->toDateString(),
        ]);

        $this->assertSame('ESCALATED', $first->refresh()->status);
        $this->assertSame('ACTIVE', $second->status);
        $this->assertSame($second->id, $service->active($case)->id);
        $this->assertCount(2, $service->history($case));
    }

    public function test_gerak_aksi_tercatat_pada_timeline_kasus(): void
    {
        $case = $this->makeCase();
        $creator = User::factory()->create();
        $strategy = app(ResolutionStrategyService::class)->create($case, [
            'method' => ResolutionMethodEnum::SOMASI->value,
        ]);

        $log = app(ActionTimelineService::class)->addAction($strategy, [
            'stage_code' => 'STG-001',
            'stage_title' => 'Surat Somasi 1',
            'description' => 'Somasi dikirim.',
            'action_date' => now()->toDateString(),
            'next_action_date' => now()->addDays(14)->toDateString(),
        ], $creator);

        $timeline = app(ActionTimelineService::class)->timelineForCase($case);

        $this->assertSame($creator->id, $log->created_by);
        $this->assertCount(1, $timeline);
        $this->assertSame('STG-001', $timeline->first()->stage_code);
    }

    public function test_pengajuan_dan_persetujuan_penyelesaian_menutup_kasus(): void
    {
        $branch = Branch::factory()->create();
        $maker = User::factory()->create(['branch_id' => $branch->id]);
        $approver = User::factory()->create(['branch_id' => $branch->id]);
        $case = $this->makeCase(['branch_id' => $branch->id, 'pic_legal_id' => $maker->id]);
        $service = app(ApprovalService::class);

        $settlement = $service->submit($case, [
            'outcome_type' => SettlementOutcomeEnum::PELUNASAN_CUTLOSS->value,
            'recovered_amount' => 90_000_000,
            'cutloss_amount' => 20_000_000,
            'settlement_date' => now()->toDateString(),
        ], $maker);

        $this->assertSame(SettlementApprovalStatusEnum::PENDING, $settlement->approval_status);

        $service->approve($settlement, $approver);

        $this->assertSame(SettlementApprovalStatusEnum::APPROVED, $settlement->refresh()->approval_status);
        $this->assertSame(CaseStatusEnum::CLOSED, $case->refresh()->status);
    }

    public function test_pengaju_tidak_boleh_menyetujui_pengajuannya_sendiri(): void
    {
        $maker = User::factory()->create();
        $case = $this->makeCase(['pic_legal_id' => $maker->id]);
        $service = app(ApprovalService::class);

        $settlement = $service->submit($case, ['recovered_amount' => 1_000], $maker);

        $this->expectException(InvalidArgumentException::class);

        $service->approve($settlement, $maker);
    }

    public function test_alur_lengkap_dari_registrasi_sampai_selesai(): void
    {
        $branch = Branch::factory()->create();
        $maker = User::factory()->create(['branch_id' => $branch->id]);
        $approver = User::factory()->create(['branch_id' => $branch->id]);

        $case = app(CaseManagementService::class)->register([
            'account_number' => 'PMB9999999',
            'cif_number' => 'CIF9999999',
            'debtor_name' => 'Debitur Siklus Penuh',
            'branch_id' => $branch->id,
            'pic_legal_id' => $maker->id,
            'akad_type' => 'Musyarakah',
            'initial_category' => PortfolioCategoryEnum::WRITE_OFF->value,
            'os_pokok' => 200_000_000,
            'os_margin' => 20_000_000,
            'total_obligation' => 220_000_000,
        ]);

        app(CaseManagementService::class)->startProgress($case);

        $strategy = app(ResolutionStrategyService::class)->create($case, [
            'method' => ResolutionMethodEnum::RESTRUKTURISASI->value,
        ]);

        app(ActionTimelineService::class)->addAction($strategy, [
            'stage_code' => 'STG-100',
            'stage_title' => 'Akad Restrukturisasi',
            'action_date' => now()->toDateString(),
        ], $maker);

        $settlement = app(ApprovalService::class)->submit($case, [
            'outcome_type' => SettlementOutcomeEnum::PELUNASAN_CUTLOSS->value,
            'recovered_amount' => 200_000_000,
            'cutloss_amount' => 20_000_000,
            'settlement_date' => now()->toDateString(),
        ], $maker);

        app(ApprovalService::class)->approve($settlement, $approver);

        $this->assertSame(CaseStatusEnum::CLOSED, $case->refresh()->status);
        $this->assertSame(SettlementApprovalStatusEnum::APPROVED, $settlement->refresh()->approval_status);
        $this->assertCount(1, app(ActionTimelineService::class)->timelineForCase($case));
    }
}
