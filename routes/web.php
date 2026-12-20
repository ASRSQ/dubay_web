<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\LoginController;
use App\Http\Middleware\AuthorizeDashboard;
use Illuminate\Support\Facades\Route;

if (AuthorizeDashboard::enabled()) {
    Route::redirect('/', '/login');
    Route::middleware(AuthorizeDashboard::class)->group(function () {
        Route::get('/login', [LoginController::class, 'show'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/painel', [AccessController::class, 'panel'])->middleware('throttle:dubay-admin')->name('panel');
        Route::get('/admin/usuarios', [AccessController::class, 'index'])->name('users');
        Route::post('/admin/usuarios', [AccessController::class, 'save'])->middleware('throttle:dubay-admin')->name('users.save');
    });
} else {
    Route::view('/', 'welcome');
}

require __DIR__.'/admin.php';
