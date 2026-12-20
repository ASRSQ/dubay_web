<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Tests\TestCase;

abstract class DashboardTestCase extends TestCase
{
    protected string $environment = 'local';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true]);
        config(['dubay.homologation_admin_email' => 'admin@dubay.test']);
        $this->actingAs(User::factory()->create(['email' => 'admin@dubay.test']));
    }

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app->detectEnvironment(fn () => $this->environment);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
