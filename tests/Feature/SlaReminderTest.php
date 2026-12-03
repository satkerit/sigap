<?php

namespace Tests\Feature;

use App\Enums\CaseStatusEnum;
use App\Models\ActionLog;
use App\Models\FinancingCase;
use App\Models\ResolutionStrategy;
use App\Models\User;
use App\Notifications\SlaReminderNotification;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Verifikasi pipeline pengingat SLA (T6.1 & T8.2): command terjadwal mengirim
 * notifikasi ke PIC Legal untuk agenda yang jatuh dalam rentang H-N, dan
 * mengabaikan kasus yang sudah CLOSED.
 */
class SlaReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_command_sends_reminder_for_upcoming_agenda(): void
    {
        Notification::fake();

        $pic = User::factory()->create();
        $case = FinancingCase::factory()->create([
            'pic_legal_id' => $pic->id,
            'status' => CaseStatusEnum::OPEN,
        ]);

        $strategy = ResolutionStrategy::factory()->create([
            'financing_case_id' => $case->id,
        ]);

        ActionLog::factory()->create([
            'resolution_strategy_id' => $strategy->id,
            'next_action_date' => today()->addDays(2),
        ]);

        $this->artisan('sla:remind')->assertSuccessful();

        Notification::assertSentTo($pic, SlaReminderNotification::class);
    }

    public function test_command_skips_closed_cases(): void
    {
        Notification::fake();

        $pic = User::factory()->create();
        $case = FinancingCase::factory()->create([
            'pic_legal_id' => $pic->id,
            'status' => CaseStatusEnum::CLOSED,
        ]);

        $strategy = ResolutionStrategy::factory()->create([
            'financing_case_id' => $case->id,
        ]);

        ActionLog::factory()->create([
            'resolution_strategy_id' => $strategy->id,
            'next_action_date' => today()->addDays(2),
        ]);

        $this->artisan('sla:remind')->assertSuccessful();

        Notification::assertNotSentTo($pic, SlaReminderNotification::class);
    }
}
