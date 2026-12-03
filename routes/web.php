<?php

use App\Http\Controllers\PrivateDocumentController;
use App\Http\Controllers\ReportController;
use App\Livewire\Cases\CaseTable;
use App\Livewire\Cases\CaseWorkspace;
use App\Livewire\Cases\SettlementApproval;
use App\Livewire\Dashboard;
use App\Livewire\Master\BranchManager;
use App\Livewire\Master\RoleManager;
use App\Livewire\Master\SystemSettingManager;
use App\Livewire\Master\UserManager;
use App\Livewire\Probation\ProbationMonitor;
use App\Livewire\Reports\ReportCenter;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::get('cases', CaseTable::class)
        ->middleware('can:viewAny,App\Models\FinancingCase')
        ->name('cases.index');

    Route::get('cases/{financingCase}', CaseWorkspace::class)
        ->middleware('can:view,financingCase')
        ->name('cases.show');

    Route::get('approvals', SettlementApproval::class)
        ->middleware(['permission:settlements.approve', 'twofactor'])
        ->name('approvals.index');

    Route::get('probation', ProbationMonitor::class)
        ->middleware('permission:probation.manage')
        ->name('probation.index');

    // Laporan & ekspor (Blueprint §5.4).
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('reports', ReportCenter::class)->name('reports.index');
        Route::get('reports/cases.xlsx', [ReportController::class, 'casesExcel'])->name('reports.cases');
        Route::get('reports/performance.xlsx', [ReportController::class, 'performanceExcel'])->name('reports.performance');
    });

    Route::get('cases/{financingCase}/settlement.pdf', [ReportController::class, 'settlementPdf'])
        ->name('reports.settlement');
    Route::get('cases/{financingCase}/berita-acara.pdf', [ReportController::class, 'beritaAcara'])
        ->name('reports.berita-acara');

    Route::middleware('role:Super Admin')->group(function () {
        Route::get('master/branches', BranchManager::class)->name('master.branches');
        Route::get('master/users', UserManager::class)->name('master.users');
        Route::get('master/roles', RoleManager::class)->name('master.roles');
        Route::get('master/settings', SystemSettingManager::class)->name('master.settings');
    });

    // Dokumen legal privat: hanya dapat diakses via signed URL sementara.
    Route::get('documents/{document}', PrivateDocumentController::class)
        ->middleware('signed')
        ->name('documents.show');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/security', 'settings.security')->name('settings.security');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
