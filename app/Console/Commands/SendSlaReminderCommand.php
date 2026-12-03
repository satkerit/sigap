<?php

namespace App\Console\Commands;

use App\Notifications\SlaReminderNotification;
use App\Services\ActionTimelineService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sla:remind {--days=3 : Rentang hari ke depan untuk pengingat}')]
#[Description('Mengirim pengingat H-3 jadwal sidang & jatuh tempo somasi ke PIC Legal.')]
class SendSlaReminderCommand extends Command
{
    /**
     * Mengirim notifikasi pengingat tindak lanjut gerak aksi.
     */
    public function handle(ActionTimelineService $timeline): int
    {
        $days = (int) $this->option('days');

        $items = $timeline->upcomingAgenda($days);

        $sent = 0;

        foreach ($items as $actionLog) {
            $case = $actionLog->resolutionStrategy?->financingCase;
            $recipient = $case?->picLegal ?? $actionLog->creator;

            if ($recipient === null) {
                continue;
            }

            $recipient->notify(new SlaReminderNotification(
                debtorName: $case?->debtor_name ?? '-',
                accountNumber: $case?->account_number ?? '-',
                stageTitle: $actionLog->stage_title,
                dueDate: $actionLog->next_action_date?->translatedFormat('d F Y') ?? '-',
                branchName: $case?->branch?->name,
                caseId: $case?->id,
            ));

            $sent++;
        }

        $this->info("Pengingat SLA terkirim: {$sent} notifikasi (rentang {$days} hari).");

        return self::SUCCESS;
    }
}
