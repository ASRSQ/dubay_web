<?php

namespace App\Providers;

use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\JsonMockDataProvider;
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
            default => throw new InvalidArgumentException('Provedor Dubay não configurado.'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
