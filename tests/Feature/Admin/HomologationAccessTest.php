<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomologationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app->detectEnvironment(fn () => 'staging');
            $app['config']->set('dubay.homologation_enabled', true);
            $app['config']->set('dubay.homologation_admin_email', 'admin@dubay.test');
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_dashboard_requests_require_the_configured_admin(): void
    {
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        User::factory()->create(['email' => 'other@dubay.test', 'password' => 'other-password']);

        $this->get('/admin/dashboard')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Basic');
        $this->withBasicAuth('admin@dubay.test', 'wrong')->get('/admin/dashboard')->assertUnauthorized();
        $this->withBasicAuth('other@dubay.test', 'other-password')->get('/admin/dashboard')->assertForbidden();
        $this->withBasicAuth('admin@dubay.test', 'test-password')->get('/admin/dashboard?month=2025-11&unit_id=mock-unit-so')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Dados simulados')->assertSee('R$ 1.570,00');
    }

    public function test_disabled_homologation_rejects_a_previously_loaded_route(): void
    {
        config(['dubay.homologation_enabled' => false]);

        $this->get('/admin/dashboard')->assertNotFound();
    }

    public function test_real_financial_rubrics_are_only_rendered_for_the_configured_admin(): void
    {
        config([
            'dubay.data_driver' => 'real',
            'dubay.real_export_path' => base_path('tests/Fixtures/Dubay/real-full.synthetic.json'),
        ]);
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        User::factory()->create(['email' => 'other@dubay.test', 'password' => 'other-password']);

        $this->get('/admin/dashboard')->assertUnauthorized()->assertDontSee('R$ 8,91');
        $this->withBasicAuth('admin@dubay.test', 'wrong')->get('/admin/dashboard')->assertUnauthorized()->assertDontSee('R$ 8,91');
        $this->withBasicAuth('other@dubay.test', 'other-password')->get('/admin/dashboard')->assertForbidden()->assertDontSee('R$ 8,91');
        $this->withBasicAuth('admin@dubay.test', 'test-password')->get('/admin/dashboard')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee('R$ 8,91')->assertDontSee('Dados simulados');

        $this->get('/admin/dashboard?month=2026-12&unit_id=sobral')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-rubrics-unit="sobral"', false)->assertDontSee('data-rubrics-unit="santa_quiteria"', false)
            ->assertSee('Desatualizado')->assertSee('R$ 12,34')->assertDontSee('R$ 8,91');
        $this->get('/admin/dashboard?month=2026-10&unit_id=sobral')->assertUnprocessable()
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('data-rubrics-unit', false);
    }
}
