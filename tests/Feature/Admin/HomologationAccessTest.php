<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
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

        $this->get('/admin/dashboard')->assertRedirectToRoute('login')->assertHeaderMissing('WWW-Authenticate');
        $this->withBasicAuth('admin@dubay.test', 'wrong')->get('/admin/dashboard')->assertRedirectToRoute('login');
        $this->actingAs(User::whereEmail('other@dubay.test')->firstOrFail())->get('/admin/dashboard')->assertForbidden();
        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->get('/admin/dashboard?month=2025-11&unit_id=mock-unit-so')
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

        $this->get('/admin/dashboard')->assertRedirectToRoute('login')->assertDontSee('R$ 8,91');
        $this->withBasicAuth('admin@dubay.test', 'wrong')->get('/admin/dashboard')->assertRedirectToRoute('login')->assertDontSee('R$ 8,91');
        $this->actingAs(User::whereEmail('other@dubay.test')->firstOrFail())->get('/admin/dashboard')->assertForbidden()->assertDontSee('R$ 8,91');
        $this->actingAs(User::whereEmail('admin@dubay.test')->firstOrFail())->get('/admin/dashboard')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee('R$ 8,91')->assertDontSee('Dados simulados');

        $this->get('/admin/dashboard?month=2026-12&unit_id=sobral')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-rubrics-unit="sobral"', false)->assertDontSee('data-rubrics-unit="santa_quiteria"', false)
            ->assertSee('Desatualizado')->assertSee('R$ 12,34')->assertDontSee('R$ 8,91');
        $this->get('/admin/dashboard?month=2026-10&unit_id=sobral')->assertUnprocessable()
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('data-rubrics-unit', false);
    }

    public function test_session_and_csrf(): void
    {
        $password = bin2hex(random_bytes(16));
        $user = User::factory()->create(['email' => 'admin@dubay.test', 'password' => $password]);
        $this->post('/login')->assertStatus(419);
        $token = bin2hex(random_bytes(20));
        $this->withSession(['_token' => $token])->post('/login', [
            '_token' => $token, 'email' => $user->email, 'password' => $password, 'remember' => 1,
        ])->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/login')->assertRedirectToRoute('admin.dashboard');
        $this->post('/logout')->assertStatus(419);
        $this->post('/logout', ['_token' => session()->token()])->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->get('/admin/dashboard')->assertRedirectToRoute('login');
        $this->get('/register')->assertNotFound();
    }

    public function test_throttle_and_wrong_password(): void
    {
        $token = bin2hex(random_bytes(20));
        $this->withSession(['_token' => $token]);
        $payload = ['_token' => $token, 'email' => 'admin@dubay.test', 'password' => bin2hex(random_bytes(16))];
        User::factory()->create(['email' => $payload['email']]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $payload)->assertSessionHasErrors('email');
        }
        $this->post('/login', $payload)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_assignment_and_scope(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $admin = User::factory()->create(['email' => 'admin@dubay.test']);
        $user = User::factory()->create();
        $file = tempnam(sys_get_temp_dir(), 'ranking');
        $reports = [];
        foreach (['sobral', 'santa_quiteria'] as $unit) {
            $reports[$unit]['clientes_atendidos'] = [
                'coletado_em' => '2026-12-01', 'omitidas' => 0, 'escala' => 'quantidade',
                'linhas' => [['id' => 1, 'nome' => $unit.'-Ana', 'valor' => 10], ['id' => 2, 'nome' => $unit.'-Bia', 'valor' => 12]],
            ];
        }
        file_put_contents($file, json_encode(['versao' => 1, 'periodos' => ['2026-12-01_2026-12-01' => $reports]]));
        config(['dubay.rankings_export_path' => $file]);
        $this->actingAs($admin)->get('/admin/usuarios')->assertOk();
        $this->post('/admin/usuarios', ['id' => $user->id, 'role' => 'manager', 'units' => ['sobral']])->assertRedirectToRoute('users');
        $this->actingAs($user->refresh())->get('/painel')->assertOk()->assertSee('sobral-Ana')->assertSee('sobral-Bia')->assertDontSee('santa_quiteria-Ana');
        $this->get('/painel?unit_id=santa_quiteria')->assertForbidden();
        $this->get('/admin/dashboard?unit_id=sobral')->assertForbidden();
        $this->post('/admin/usuarios')->assertForbidden();
        $this->actingAs($admin)->post('/admin/usuarios', ['id' => $user->id, 'role' => 'barber', 'professional' => 'sobral:1'])->assertRedirectToRoute('users');
        $this->actingAs($user->refresh())->get('/painel')->assertOk()->assertSee('sobral-Ana')->assertDontSee('sobral-Bia')->assertDontSee('santa_quiteria-Ana');
        $this->get('/painel?professional_id=sobral:2')->assertForbidden();
        $this->post('/admin/metas')->assertForbidden();
        $this->actingAs($admin)->post('/admin/usuarios', ['id' => $user->id, 'role' => 'disabled'])->assertRedirectToRoute('users');
        $this->actingAs($user->refresh())->get('/painel')->assertForbidden();
        unlink($file);
    }

    public function test_admin_command_preserves_existing_account(): void
    {
        $password = bin2hex(random_bytes(16));
        foreach ([0, 1] as $expected) {
            $this->artisan('dubay:admin:create')
                ->expectsQuestion('Nome', 'Administrador')
                ->expectsQuestion('E-mail', 'admin@dubay.test')
                ->expectsQuestion('Senha (mínimo 12 caracteres)', $password)
                ->expectsQuestion('Confirme a senha', $password)
                ->assertExitCode($expected);
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(auth()->validate(['email' => 'admin@dubay.test', 'password' => $password]));
    }

    public function test_secondary_admin_is_server_managed(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $primary = User::factory()->create(['email' => 'admin@dubay.test']);
        $secondary = User::factory()->create(['dashboard_access' => ['role' => 'admin']]);
        $this->actingAs($secondary)->get('/admin/dashboard')->assertOk();
        $this->get('/admin/usuarios')->assertOk();
        $this->post('/admin/usuarios', ['id' => $primary->id, 'role' => 'disabled'])->assertForbidden();
        $this->actingAs($primary)->get('/admin/dashboard')->assertOk();
        $this->post('/admin/usuarios', ['id' => $secondary->id, 'role' => 'disabled'])->assertForbidden();
        $other = User::factory()->create();
        $this->post('/admin/usuarios', ['id' => $other->id, 'role' => 'admin'])->assertSessionHasErrors('role');
        $this->actingAs($other->refresh())->get('/admin/dashboard')->assertForbidden();
    }
}
