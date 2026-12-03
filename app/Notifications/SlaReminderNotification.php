<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pengingat tindak lanjut gerak aksi (reminder H-3 jadwal sidang / jatuh tempo somasi)
 * yang dikirim ke PIC Legal via email dan basis data.
 */
class SlaReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $debtorName,
        public readonly string $accountNumber,
        public readonly string $stageTitle,
        public readonly string $dueDate,
        public readonly ?string $branchName = null,
        public readonly ?int $caseId = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject("Reminder Tindak Lanjut: {$this->stageTitle}")
            ->greeting('Assalamualaikum, '.($notifiable->name ?? 'Bapak/Ibu'))
            ->line("Tindak lanjut gerak aksi untuk debitur **{$this->debtorName}** ({$this->accountNumber}) dijadwalkan pada {$this->dueDate}.")
            ->line("Tahapan: {$this->stageTitle}");

        if ($this->branchName !== null) {
            $message->line("Kantor Cabang: {$this->branchName}");
        }

        if ($this->caseId !== null) {
            $message->action('Buka Workspace Kasus', route('cases.show', $this->caseId));
        }

        return $message->line('Mohon segera ditindaklanjuti agar target penyelesaian tetap terjaga.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'debtor_name' => $this->debtorName,
            'account_number' => $this->accountNumber,
            'stage_title' => $this->stageTitle,
            'due_date' => $this->dueDate,
            'branch_name' => $this->branchName,
            'case_id' => $this->caseId,
            'message' => "Tindak lanjut {$this->stageTitle} untuk {$this->debtorName} jatuh pada {$this->dueDate}.",
        ];
    }
}
