<?php

namespace App\Enums;

enum PortfolioCategoryEnum: string
{
    case KOL_5 = 'KOL_5';
    case WRITE_OFF = 'WRITE_OFF';
    case AYDA = 'AYDA';

    public function label(): string
    {
        return match ($this) {
            self::KOL_5 => 'Kolektibilitas 5 (Macet)',
            self::WRITE_OFF => 'Write-Off (Hapus Buku)',
            self::AYDA => 'Agunan Yang Diambil Alih',
        };
    }
}
