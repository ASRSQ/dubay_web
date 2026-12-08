<?php

namespace Tests\Feature\Barbeiros;

use App\Http\Controllers\Barbeiros\DashboardController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_guest_cannot_access_the_dashboard(): void
    {
        if (PHP_VERSION_ID >= 80600) {
            $this->markTestSkipped('A versão Laravel instalada instancia um handler de sessão incompatível com PHP 8.6 ao gerar a resposta de visitante.');
        }

        $this->getJson('/barbeiros')->assertUnauthorized();
    }

    public function test_dashboard_route_uses_the_existing_auth_middleware(): void
    {
        $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/barbeiros', 'GET'));

        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertSame('barbeiros', $route->uri());
        $this->assertSame([], $route->parameterNames());
    }

    public function test_controller_returns_empty_indicators_until_a_data_source_exists(): void
    {
        $response = (new DashboardController)();

        $this->assertSame('barbeiros.dashboard', $response->name());
        $this->assertSame([], $response->getData()['indicadores']);
    }

    public function test_local_preview_uses_only_example_data_and_preserves_missing_metrics(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');

        $data = (new DashboardController)->preview()->getData();

        $this->assertTrue($data['demo']);
        $this->assertSame('Aécio', $data['profissional']);
        $this->assertSame('R$ 11.555,90', $data['indicadores'][0]['value']);
        $this->assertSame('R$ 80,25', $data['indicadores'][1]['value']);
        $this->assertNull($data['indicadores'][2]['value']);
        $this->assertSame('277', $data['indicadores'][3]['value']);
        $this->assertNull($data['indicadores'][4]['value']);
        $this->assertNull($data['indicadores'][5]['value']);
        $this->assertSame(71.3, $data['meta']['percentual']);
        $this->assertSame('R$ 4.644,10', $data['meta']['restante']);
        $this->assertCount(4, $data['receitas']);
        $this->assertCount(7, $data['extras']);
        $this->assertNull($data['historico_desempenho']);
        $this->assertNull($data['atendimentos_periodo']);
        $this->assertNull($data['ocupacao']);
    }

    public function test_preview_is_not_available_outside_local_environment(): void
    {
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        (new DashboardController)->preview();
    }

    public function test_local_preview_route_renders_the_simulated_dashboard(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');

        $this->get('/barbeiros/preview')
            ->assertOk()
            ->assertSee('Dados simulados')
            ->assertSee('R$ 11.555,90')
            ->assertSee('R$ 80,25')
            ->assertSee('Composição da receita por categoria')
            ->assertSee('Serviços extras por tipo');
    }

    public function test_view_renders_only_test_supplied_indicators_and_handles_null_values(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');
        $data = (new DashboardController)->preview()->getData();
        $data['indicadores'] = [
            ['label' => 'Faturamento individual', 'value' => 'R$ 123,45'],
            ['label' => 'Ticket médio individual', 'value' => null],
            ['label' => 'Quantidade de atendimentos', 'value' => '7'],
            ['label' => 'Quantidade de serviços realizados', 'value' => '9'],
            ['label' => 'Comissões individuais', 'value' => null],
            ['label' => 'Evolução do desempenho', 'value' => null],
        ];

        $response = $this->view('barbeiros.dashboard', $data);

        $response->assertSee('Faturamento individual')
            ->assertSee('R$ 123,45')
            ->assertSee('Ticket médio individual')
            ->assertSee('Quantidade de atendimentos')
            ->assertSee('Quantidade de serviços realizados')
            ->assertSee('Comissões individuais')
            ->assertSee('Evolução do desempenho')
            ->assertSee('Não informado');
    }
}
