<?php

namespace App\Enums;

enum SettlementOutcomeEnum: string
{
    case LUNAS_PENUH = 'LUNAS_PENUH';
    case PELUNASAN_CUTLOSS = 'PELUNASAN_CUTLOSS';
    case KEMBALI_LANCAR = 'KEMBALI_LANCAR';

    public function label(): string
    {
        return match ($this) {
            self::LUNAS_PENUH => 'Lunas Penuh (Full Recovery)',
            self::PELUNASAN_CUTLOSS => 'Pelunasan dengan Sisa Cut-Loss',
            self::KEMBALI_LANCAR => 'Kembali Lancar (Kol 1)',
        };
    }
}
