<?php

namespace App\Enums;

enum ResolutionMethodEnum: string
{
    case SOMASI = 'SOMASI';
    case PENJUALAN_JAMINAN = 'PENJUALAN_JAMINAN';
    case LELANG_HT = 'LELANG_HT';
    case PENJUALAN_AYDA = 'PENJUALAN_AYDA';
    case GUGATAN_SEDERHANA = 'GUGATAN_SEDERHANA';
    case GUGATAN_UMUM = 'GUGATAN_UMUM';
    case RESTRUKTURISASI = 'RESTRUKTURISASI';

    public function label(): string
    {
        return match ($this) {
            self::SOMASI => 'Somasi',
            self::PENJUALAN_JAMINAN => 'Penjualan Jaminan Sukarela',
            self::LELANG_HT => 'Lelang Hak Tanggungan (KPKNL)',
            self::PENJUALAN_AYDA => 'Pengelolaan & Penjualan AYDA',
            self::GUGATAN_SEDERHANA => 'Gugatan Sederhana',
            self::GUGATAN_UMUM => 'Gugatan Umum (Wanprestasi)',
            self::RESTRUKTURISASI => 'Restrukturisasi (3R)',
        };
    }

    public function category(): ResolutionCategoryEnum
    {
        return match ($this) {
            self::SOMASI,
            self::PENJUALAN_JAMINAN,
            self::LELANG_HT,
            self::PENJUALAN_AYDA => ResolutionCategoryEnum::INTERNAL,
            self::GUGATAN_SEDERHANA,
            self::GUGATAN_UMUM => ResolutionCategoryEnum::LITIGASI,
            self::RESTRUKTURISASI => ResolutionCategoryEnum::PENYEHATAN,
        };
    }
}
