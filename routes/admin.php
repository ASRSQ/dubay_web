<?php

use App\Http\Controllers\Admin\DashboardController;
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
