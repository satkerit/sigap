<?php

namespace Tests\Feature;

use App\Enums\CaseStatusEnum;
use App\Enums\SettlementApprovalStatusEnum;
use App\Enums\SettlementOutcomeEnum;
use App\Models\FinancingCase;
use App\Models\User;
use App\Services\ProbationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProbationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_memulai_probation_membuat_checklist_tiga_bulan(): void
    {
        $case = FinancingCase::factory()->create(['status' => CaseStatusEnum::IN_PROGRESS]);

        $case = app(ProbationService::class)->start($case);

        $this->assertSame(CaseStatusEnum::PROBATION, $case->status);
        $this->assertSame(3, $case->probationMonitorings()->count());
        $this->assertDatabaseHas('probation_monitorings', [
            'financing_case_id' => $case->id,
            'month_no' => 1,
            'is_paid' => false,
        ]);
    }

    public function test_kasus_belum_layak_bila_angsuran_belum_lunas_semua(): void
    {
        $case = FinancingCase::factory()->create(['status' => CaseStatusEnum::IN_PROGRESS]);
        $verifier = User::factory()->create();
        $service = app(ProbationService::class);

        $service->start($case);

        $months = $case->probationMonitorings()->orderBy('month_no')->get();
        $service->markPaid($months[0], $verifier);
        $service->markPaid($months[1], $verifier);

        $this->assertFalse($service->isEligible($case->refresh()));
    }

    public function test_penutupan_kembali_lancar_setelah_seluruh_angsuran_lunas(): void
    {
        $case = FinancingCase::factory()->create([
            'status' => CaseStatusEnum::IN_PROGRESS,
            'total_obligation' => 50_000_000,
        ]);
        $verifier = User::factory()->create();
        $approver = User::factory()->create();
        $service = app(ProbationService::class);

        $service->start($case);

        $case->probationMonitorings()->get()->each(
            fn ($month) => $service->markPaid($month, $verifier),
        );

        $case->refresh();
        $this->assertTrue($service->isEligible($case));

        $settlement = $service->closeAsRecovered($case, $approver, 'Lancar kembali.');

        $this->assertSame(SettlementOutcomeEnum::KEMBALI_LANCAR, $settlement->outcome_type);
        $this->assertSame(SettlementApprovalStatusEnum::APPROVED, $settlement->approval_status);
        $this->assertSame(CaseStatusEnum::CLOSED, $case->refresh()->status);
    }

    public function test_penutupan_ditolak_bila_syarat_belum_terpenuhi(): void
    {
        $case = FinancingCase::factory()->create(['status' => CaseStatusEnum::IN_PROGRESS]);
        $approver = User::factory()->create();
        $service = app(ProbationService::class);

        $service->start($case);

        $this->expectException(InvalidArgumentException::class);

        $service->closeAsRecovered($case->refresh(), $approver);
    }
}
