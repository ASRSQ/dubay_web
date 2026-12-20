<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Tests\TestCase;

class ProductionDashboardAccessTest extends TestCase
{
    private const DASHBOARD = 'https://localhost/admin/dashboard';

    private const DIAGNOSTICS = 'https://localhost/admin/diagnostico-financeiro';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true]);
    }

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

    public function test_production_routes_require_https_session_and_the_configured_admin(): void
    {
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        User::factory()->create(['email' => 'other@dubay.test', 'password' => 'test-password']);

        foreach ([self::DASHBOARD, self::DIAGNOSTICS] as $route) {
            $this->get(str_replace('https:', 'http:', $route))->assertNotFound();
            $this->get($route)->assertRedirectToRoute('login')->assertHeaderMissing('WWW-Authenticate');
            $this->withBasicAuth('admin@dubay.test', 'incorrect')->get($route)->assertRedirectToRoute('login');
            $this->actingAs(User::whereEmail('other@dubay.test')->firstOrFail())->get($route)->assertForbidden();
            $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->get($route)->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-RateLimit-Limit', '60')
                ->assertDontSee('Dados simulados');
            $this->flushHeaders();
            auth()->logout();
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

        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->get(self::DIAGNOSTICS)->assertOk()
            ->assertViewHas('latest', '2026-12-03T09:00:00-03:00')
            ->assertViewHas('delayed', true)->assertSee('R$ 0,00')->assertSee('R$ 92.233.720.368.547.758,07')
            ->assertSee('sem novo valor confirmado nas últimas quatro horas')
            ->assertDontSee('Monitor de coleta')->assertDontSee('R$ 1,73');

        config(['dubay.diagnostics_financial_path' => base_path('tests/Fixtures/Dubay/missing.synthetic.json')]);
        $this->get(self::DIAGNOSTICS)->assertStatus(503);
    }

    public function test_admin_can_create_update_and_remove_a_monthly_goal(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);
        $payload = [
            'goal_unit' => 'santa_quiteria',
            'professional_key' => 'todos',
            'goal_period' => '2026-12',
            'metric_key' => 'recorrencia_participacao',
            'target_value' => '50',
        ];

        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())
            ->from(self::DASHBOARD.'?goal_period=2026-12&goal_unit=santa_quiteria')
            ->post('https://localhost/admin/metas', array_replace($payload, ['target_value' => '120']))
            ->assertSessionHasErrors('target_value');
        $this->assertDatabaseCount('admin_goals', 0);

        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->post('https://localhost/admin/metas', $payload)
            ->assertRedirectContains('goal_period=2026-12');
        $this->assertDatabaseHas('admin_goals', ['unit_id' => 'santa_quiteria', 'period' => '2026-12', 'metric_key' => 'recorrencia_participacao', 'target_value' => '50.00']);

        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())
            ->from(self::DASHBOARD.'?goal_period=2026-12&goal_unit=santa_quiteria')
            ->post('https://localhost/admin/metas', array_replace($payload, ['metric_key' => 'extras_participacao', 'target_value' => '60']))
            ->assertSessionHasErrors('target_value');
        $this->assertDatabaseCount('admin_goals', 1);

        $this->post('https://localhost/admin/metas', array_replace($payload, ['target_value' => '55']))
            ->assertRedirectContains('goal_period=2026-12');
        $this->assertDatabaseCount('admin_goals', 1);
        $this->assertDatabaseHas('admin_goals', ['metric_key' => 'recorrencia_participacao', 'target_value' => '55.00']);

        $goal = \App\Models\AdminGoal::firstOrFail();
        $this->delete('https://localhost/admin/metas/'.$goal->id)->assertRedirectContains('goal_period=2026-12');
        $this->assertDatabaseCount('admin_goals', 0);
    }

    public function test_goals_are_protected_and_their_section_is_available_to_the_admin(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->post('https://localhost/admin/metas', [])->assertRedirectToRoute('login');
        User::factory()->create(['email' => 'admin@dubay.test', 'password' => 'test-password']);

        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->get(self::DASHBOARD)
            ->assertOk()->assertSee('id="metas"', false)->assertSee('Metas da Dubay')
            ->assertSee('Salvar meta')->assertSee('Todas as unidades');
    }

    public function test_rate_limit_applies_to_the_production_routes(): void
    {
        foreach (range(1, 60) as $attempt) {
            $this->get(self::DASHBOARD)->assertRedirectToRoute('login');
        }

        $this->get(self::DIAGNOSTICS)->assertTooManyRequests();
    }
}
