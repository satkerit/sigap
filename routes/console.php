<?php

use App\Console\Commands\SendSlaReminderCommand;
use App\Console\Commands\SyncCbsPortfolioCommand;
use Illuminate\Support\Facades\Schedule;

/**
 * Penjadwalan tugas terjadwal (Blueprint §5.5).
 * Jalankan melalui: php artisan schedule:work (lokal) atau cron `schedule:run` (produksi).
 */

// Sinkronisasi portofolio CBS setiap dini hari.
Schedule::command(SyncCbsPortfolioCommand::class)
    ->dailyAt('01:00')
    ->withoutOverlapping();

// Pengingat H-3 jadwal sidang & jatuh tempo somasi setiap pagi.
Schedule::command(SendSlaReminderCommand::class)
    ->dailyAt('07:00')
    ->withoutOverlapping();

// Retensi audit log: hapus catatan aktivitas yang melewati batas simpan (OJK).
Schedule::command('activitylog:clean', ['--force'])
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping();
