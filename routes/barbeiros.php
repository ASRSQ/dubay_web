<?php

use App\Http\Controllers\Barbeiros\DashboardController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::view('/login', 'barbeiros.login')->name('login');

Route::middleware('auth')->get('/barbeiros', DashboardController::class)
    ->name('barbeiros.dashboard');

Route::get('/barbeiros/preview', [DashboardController::class, 'preview'])
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        VerifyCsrfToken::class,
    ])
    ->name('barbeiros.preview');
