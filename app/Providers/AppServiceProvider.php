<?php

namespace App\Providers;

use App\Models\User;
use App\Notifications\SlaReminderNotification;
use App\Services\Contracts\PortfolioSyncInterface;
use App\Services\SyncCbsPortfolioService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PortfolioSyncInterface::class, SyncCbsPortfolioService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cegah lazy loading (N+1) di luar produksi agar terdeteksi lebih awal.
        Model::preventLazyLoading(! app()->isProduction());

        // Otorisasi modul master berbasis permission agar mandiri dari pembatasan route.
        Gate::define('manage-master', fn (User $user) => $user->can('master.manage'));

        // Rutekan notifikasi pengingat SLA ke antrian khusus (T6.4).
        Queue::route(SlaReminderNotification::class, 'notifications');
    }
}
