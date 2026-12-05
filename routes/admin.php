<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

if (app()->environment('local')) {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
}
