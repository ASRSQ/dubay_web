<?php

namespace App\Providers;

use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\JsonMockDataProvider;
use App\Services\DubayApi\JsonRealDataProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DubayDataProvider::class, fn () => match (config('dubay.data_driver')) {
            'mock' => new JsonMockDataProvider(storage_path('app/dubay_mock_api')),
            'real' => new JsonRealDataProvider((string) config('dubay.real_export_path')),
            default => throw new InvalidArgumentException('Provedor Dubay não configurado.'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('dubay-admin', fn (Request $request) => app()->environment('local')
            ? Limit::none()
            : Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }
}
