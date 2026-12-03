<?php

namespace App\Enums;

enum ResolutionCategoryEnum: string
{
    case INTERNAL = 'INTERNAL';
    case LITIGASI = 'LITIGASI';
    case PENYEHATAN = 'PENYEHATAN';

    public function label(): string
    {
        return match ($this) {
            self::INTERNAL => 'Internal (Non-Litigasi)',
            self::LITIGASI => 'Gugatan (Litigasi)',
            self::PENYEHATAN => 'Penyehatan (Restrukturisasi)',
        };
    }
}
