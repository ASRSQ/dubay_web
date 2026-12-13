<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionDashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    private const DASHBOARD = 'https://localhost/admin/dashboard';

    private const DIAGNOSTICS = 'https://localhost/admin/diagnostico-financeiro';

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app->detectEnvironment(fn () => 'production');
            $app['config']->set([
                'dubay.production_enabled' => true,
                'dubay.production_admin_email' => 'admin@dubay.test',
                'dubay.data_driver' => 'real',
                'dubay.real_export_path' => $app->basePath('tests/Fixtures/Dubay/real-full.synthetic.json'),
                'dubay.diagnostics_financial_path' => $app->basePath('tests/Fixtures/Dubay/diagnostics-finance.synthetic.json'),
                'dubay.diagnostics_operation_path' => null,
            ]);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_production_routes_require_https_basic_auth_and_the_configured_admin(): void
    {
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        User::factory()->create(['email' => 'other@dubay.test', 'password' => 'test-password']);

        foreach ([self::DASHBOARD, self::DIAGNOSTICS] as $route) {
            $this->get(str_replace('https:', 'http:', $route))->assertNotFound();
            $this->get($route)->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Basic');
            $this->withBasicAuth('admin@dubay.test', 'incorrect')->get($route)->assertUnauthorized();
            $this->withBasicAuth('other@dubay.test', 'test-password')->get($route)->assertForbidden();
            $this->withBasicAuth('admin@dubay.test', 'test-password')->get($route)->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-RateLimit-Limit', '60')
                ->assertDontSee('Dados simulados');
            $this->flushHeaders();
        }
    }

    public function test_runtime_gate_rechecks_configuration_after_routes_are_registered(): void
    {
        config(['dubay.data_driver' => 'mock']);
        $this->get(self::DASHBOARD)->assertNotFound();
        $this->get(self::DIAGNOSTICS)->assertNotFound();

        config(['dubay.data_driver' => 'real', 'dubay.production_enabled' => false]);
        $this->get(self::DASHBOARD)->assertNotFound();
        $this->get(self::DIAGNOSTICS)->assertNotFound();
    }

    public function test_diagnostics_uses_the_most_recent_valid_value_and_keeps_operation_optional(): void
    {
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        $this->travelTo(CarbonImmutable::parse('2026-12-03T14:00:00-03:00'));

        $this->withBasicAuth('admin@dubay.test', 'test-password')->get(self::DIAGNOSTICS)->assertOk()
            ->assertViewHas('latest', '2026-12-03T09:00:00-03:00')
            ->assertViewHas('delayed', true)->assertSee('R$ 0,00')->assertSee('R$ 92.233.720.368.547.758,07')
            ->assertSee('sem novo valor confirmado nas últimas quatro horas')
            ->assertDontSee('Monitor de coleta')->assertDontSee('R$ 1,73');

        config(['dubay.diagnostics_financial_path' => base_path('tests/Fixtures/Dubay/missing.synthetic.json')]);
        $this->get(self::DIAGNOSTICS)->assertStatus(503);
    }

    public function test_rate_limit_applies_to_the_production_routes(): void
    {
        foreach (range(1, 60) as $attempt) {
            $this->get(self::DASHBOARD)->assertUnauthorized();
        }

        $this->get(self::DIAGNOSTICS)->assertTooManyRequests();
    }
}
