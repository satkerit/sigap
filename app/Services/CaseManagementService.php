<?php

namespace App\Services;

use App\Enums\CaseStatusEnum;
use App\Models\FinancingCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengelola daur hidup kasus pembiayaan: registrasi, penugasan PIC, dan transisi status.
 */
class CaseManagementService
{
    /**
     * Peta transisi status yang diizinkan (OPEN → IN_PROGRESS → PROBATION → CLOSED).
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        'OPEN' => ['IN_PROGRESS', 'CLOSED'],
        'IN_PROGRESS' => ['PROBATION', 'CLOSED'],
        'PROBATION' => ['IN_PROGRESS', 'CLOSED'],
        'CLOSED' => [],
    ];

    /**
     * Registrasi kasus baru dari sumber CBS atau input manual.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): FinancingCase
    {
        return DB::transaction(function () use ($data) {
            $data['status'] ??= CaseStatusEnum::OPEN->value;

            return FinancingCase::create($data);
        });
    }

    /**
     * Menugaskan atau mengganti PIC Legal pada sebuah kasus.
     */
    public function assignPic(FinancingCase $case, ?User $pic): FinancingCase
    {
        $case->update(['pic_legal_id' => $pic?->id]);

        return $case->refresh();
    }

    /**
     * Mengubah status kasus dengan validasi peta transisi.
     */
    public function transitionStatus(FinancingCase $case, CaseStatusEnum $status): FinancingCase
    {
        $current = $case->status;

        if ($current === $status) {
            return $case;
        }

        $allowed = self::TRANSITIONS[$current->value] ?? [];

        if (! in_array($status->value, $allowed, true)) {
            throw new InvalidArgumentException(
                "Transisi status {$current->value} → {$status->value} tidak diizinkan."
            );
        }

        $case->update(['status' => $status]);

        return $case->refresh();
    }

    public function startProgress(FinancingCase $case): FinancingCase
    {
        return $this->transitionStatus($case, CaseStatusEnum::IN_PROGRESS);
    }

    public function close(FinancingCase $case): FinancingCase
    {
        return $this->transitionStatus($case, CaseStatusEnum::CLOSED);
    }
}
