<?php

namespace App\Enums;

enum CaseStatusEnum: string
{
    case OPEN = 'OPEN';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PROBATION = 'PROBATION';
    case CLOSED = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Terbuka',
            self::IN_PROGRESS => 'Dalam Proses',
            self::PROBATION => 'Masa Pemantauan',
            self::CLOSED => 'Selesai',
        };
    }
}
