<?php

namespace Tests\Feature\Admin;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Tests\TestCase;

abstract class DashboardTestCase extends TestCase
{
    protected string $environment = 'local';

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, fn ($app) => $app->detectEnvironment(fn () => $this->environment));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
