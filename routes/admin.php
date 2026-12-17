<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AdminGoalController;
use App\Http\Controllers\Admin\FinancialDiagnosticsController;
use App\Http\Middleware\AuthorizeDashboard;
use Illuminate\Support\Facades\Route;

$adminMiddleware = ['throttle:dubay-admin', AuthorizeDashboard::class];

if (app()->environment('local') || AuthorizeDashboard::enabled()) {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])
        ->middleware($adminMiddleware)
        ->name('admin.dashboard');
}

if (AuthorizeDashboard::enabled()) {
    Route::get('/admin/diagnostico-financeiro', FinancialDiagnosticsController::class)
        ->middleware($adminMiddleware)
        ->name('admin.diagnostico-financeiro');
}

if (app()->environment('local') || AuthorizeDashboard::enabled()) {
    Route::get('/admin/metas/profissionais', [AdminGoalController::class, 'professionals'])
        ->middleware($adminMiddleware)
        ->name('admin.goals.professionals');
    Route::post('/admin/metas', [AdminGoalController::class, 'store'])
        ->middleware($adminMiddleware)
        ->name('admin.goals.store');
    Route::post('/admin/configuracao/dias-trabalho', [AdminGoalController::class, 'storeWorkdays'])
        ->middleware($adminMiddleware)
        ->name('admin.workdays.store');
    Route::delete('/admin/metas/{goal}', [AdminGoalController::class, 'destroy'])
        ->whereNumber('goal')
        ->middleware($adminMiddleware)
        ->name('admin.goals.destroy');
}
