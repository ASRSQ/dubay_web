<?php

namespace Tests\Feature;

use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\DubayResult;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    private string $environment = 'local';

    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, fn ($app) => $app->detectEnvironment(fn () => $this->environment));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_local_dashboard_renders_latest_group_month_and_official_unit_trends(): void
    {
        $provider = $this->app->make(DubayDataProvider::class);
        $history = $provider->fetch('get_dashboard', ['scope_id' => 'mock-group']);
        $latest = collect($history->payload['data'])->sortByDesc('period.month')->first();
        $money = fn ($cents) => 'R$ '.number_format($cents / 100, 2, ',', '.');
        $this->assertNotEquals($latest['ticket_visit_cents'], $latest['ticket_client_cents']);
        $this->assertNotContains($latest['visits'], [$latest['attended_clients'], $latest['appointment_count']]);

        $response = $this->get('/admin/dashboard')->assertOk()->assertViewIs('admin.dashboard')
            ->assertSee('href="#analise-financeira"', false)->assertSee('id="analise-financeira"', false)
            ->assertSee('href="#ranking-profissionais"', false)->assertSee('id="ranking-profissionais"', false)
            ->assertSee('href="#cumprimento-metas"', false)->assertSee('id="cumprimento-metas"', false)
            ->assertSee('href="#indicadores"', false)->assertSee('href="#evolucao"', false)
            ->assertSee('data-kpi-track', false)->assertSee('data-kpi-previous', false)->assertSee('data-kpi-next', false)
            ->assertSee('12/2025')->assertSee('Dados simulados')->assertSee('Dados fictícios do mock oficial.')
            ->assertViewHas('selectedUnit', null)->assertSee('Visão consolidada')
            ->assertSee('<option value="" selected>Todas as unidades</option>', false)
            ->assertSeeInOrder([
                'Faturamento bruto total', $money($latest['gross_cents']),
                'Ticket médio por cliente', $money($latest['ticket_client_cents']),
                'Atendimentos concluídos', (string) $latest['visits'],
                'Despesas', $money($latest['expenses_cents']),
                'Comissões', $money($latest['commissions_cents']),
            ])->assertSee('Fonte AppBarber · NÃO VALIDADO')->assertDontSee('Ticket médio por visita');

        $names = array_column($provider->fetch('get_units')->payload['data'], 'name', 'id');
        foreach (['get_unit_growth', 'get_unit_decline'] as $scenario) {
            $row = $provider->fetch($scenario)->payload['data'][0];
            $percent = ($row['value'] > 0 ? '+' : '').number_format($row['value'], 2, ',', '.').'%';
            $response->assertSeeInOrder([$names[$row['unit_id']], $percent]);
        }
        $response->assertSee('↗')->assertSee('↘')->assertSee('Crescimento')->assertSee('Queda')
            ->assertViewHas('trends', fn ($trends) => array_column($trends, 'direction') === [1, -1]);
    }

    public function test_month_selection_changes_every_card_and_omits_unavailable_comparisons(): void
    {
        $provider = $this->app->make(DubayDataProvider::class);
        foreach (['2025-01', '2025-06'] as $month) {
            $expected = $provider->fetch('get_dashboard', ['scope_id' => 'mock-group', 'month' => $month])->payload['data'][0];
            $values = [];
            foreach (['gross_cents', 'ticket_client_cents', 'visits', 'expenses_cents', 'commissions_cents'] as $field) {
                $values[] = $field === 'visits' ? number_format($expected[$field], 0, ',', '.')
                    : 'R$ '.number_format($expected[$field] / 100, 2, ',', '.');
            }

            $this->get('/admin/dashboard?month='.$month)->assertOk()
                ->assertSee('value="'.$month.'" selected', false)
                ->assertViewHas('cards', fn ($cards) => array_column($cards, 'value') === $values)
                ->assertViewHas('trends', [])->assertSee('Comparação indisponível para esta competência.');
        }
    }

    public function test_simulated_badge_depends_on_source_metadata(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $this->mock(DubayDataProvider::class)->shouldReceive('fetch')
            ->andReturnUsing(function (string $operationId, array $filters = []) use ($official) {
                $result = $official->fetch($operationId, $filters);
                $payload = $result->payload;
                unset($payload['meta']['origin']);

                return new DubayResult($result->status, $payload);
            });

        $this->get('/admin/dashboard')->assertOk()
            ->assertDontSee('Dados simulados')->assertDontSee('Dados fictícios do mock oficial.')
            ->assertSee('data-dashboard-filters', false)->assertSee('data-clear-filters', false)
            ->assertSee('role="status"', false)->assertSee('data-filter-status', false);
    }

    public function test_invalid_month_keeps_recovery_options_and_skips_indicator_queries(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $history = $official->fetch('get_dashboard', ['scope_id' => 'mock-group']);
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->times(4)->with('get_units')->andReturn($official->fetch('get_units'));
        $mock->shouldReceive('fetch')->times(4)
            ->with('get_dashboard', ['scope_id' => 'mock-group'])->andReturn($history);

        foreach (['month=', 'month=2025-13', 'month=2026-01', 'month%5B%5D=2025-12'] as $query) {
            $this->get('/admin/dashboard?'.$query)->assertUnprocessable()
                ->assertSee('Selecione uma competência disponível.')->assertSee('12/2025')->assertDontSee('R$')
                ->assertSee('href="#analise-financeira"', false)->assertSee('Análise financeira indisponível.')
                ->assertDontSee('data-chart-type', false);
        }
    }

    public function test_zero_trend_is_neutral_even_when_the_insight_type_is_decline(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $insight = $official->fetch('get_unit_decline')->payload;
        $insight['data'][0]['value'] = 0;
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->with('get_insights', [])->andReturn(new DubayResult(200, $insight));
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));

        $this->get('/admin/dashboard')->assertOk()->assertSee('0,00%')->assertSee('→')->assertSee('Sem variação')
            ->assertDontSee('↘')->assertDontSee('↗')->assertViewHas('trends', fn ($trends) => $trends[0]['direction'] === 0);
    }

    public function test_zero_estimate_unavailability_and_partial_coverage_have_distinct_presentations(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $partial = $official->fetch('get_partial_data')->payload;
        $month = $partial['data'][0]['period']['month'];
        $history = $official->fetch('get_dashboard', ['scope_id' => 'mock-group', 'month' => $month]);
        $missing = $official->fetch('get_unavailable_indicator')->payload['data'][0];
        // Casos sintéticos de borda para os IDs apresentados pelo painel.
        $partial['data'][0]['indicator_id'] = 'I007';
        $partial['data'][] = array_replace($missing, ['indicator_id' => 'I040']);
        $partial['data'][] = array_replace($missing, [
            'indicator_id' => 'I021', 'value' => 0, 'status' => 'available', 'origin' => 'estimated', 'reason' => null,
        ]);
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->once()->with('get_dashboard', ['scope_id' => 'mock-group'])->andReturn($history);
        $mock->shouldReceive('fetch')->once()->with('get_indicators', ['scope_id' => 'mock-group', 'month' => $month])
            ->andReturn(new DubayResult(200, $partial));
        $mock->shouldReceive('fetch')->once()->with('get_insights', [])->andReturn($official->fetch('get_unit_growth'));
        $mock->shouldReceive('fetch')->once()->with('get_units')->andReturn($official->fetch('get_units'));
        $mock->shouldReceive('fetch')->once()->with('get_professionals', [])->andReturn($official->fetch('get_professionals'));
        $mock->shouldReceive('fetch')->once()->with('get_dashboard', ['month' => $month])->andReturn($official->fetch('get_dashboard', ['month' => $month]));

        $this->get('/admin/dashboard')->assertOk()->assertSee('Cobertura parcial')->assertSee('Estimativa')
            ->assertSee('Faltam dados de unidade')->assertSee('R$ 0,00')
            ->assertSee('data-dashboard-state="partial"', false)->assertSee('data-dashboard-state="estimated"', false)
            ->assertSee('data-dashboard-state="unavailable"', false)
            ->assertViewHas('cards', fn ($cards) => $cards[0]['value'] === null && $cards[1]['value'] === 'R$ 0,00'
                && $cards[0]['state'] === 'Cobertura parcial' && $cards[1]['state'] === 'Disponível'
                && $cards[2]['value'] === null && $cards[2]['state'] === 'Indisponível' && filled($cards[2]['reason']));
    }

    public function test_query_error_preserves_status_and_independent_cards(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $error = $official->fetch('get_query_error');
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->with('get_insights', [])->andReturn($error);
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));
        $this->get('/admin/dashboard')->assertStatus(503)->assertSee($error->payload['errors'][0]['message'])
            ->assertSee('data-dashboard-state="error"', false)
            ->assertSee('Comparação indisponível')->assertViewHas('cards', fn ($cards) => $cards[0]['value'] !== null);
    }

    public function test_missing_history_and_failed_history_render_without_fabricating_a_month(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $empty = $official->fetch('get_dashboard', ['scope_id' => 'mock-no-such-group']);
        $error = $official->fetch('get_query_error');
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->twice()->with('get_units')->andReturn($official->fetch('get_units'));
        $mock->shouldReceive('fetch')->twice()->with('get_dashboard', ['scope_id' => 'mock-group'])->andReturn($empty, $error);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Sem registros')->assertDontSee('R$')
            ->assertSee('data-dashboard-state="empty"', false)->assertSee('data-dashboard-state="unavailable"', false)
            ->assertViewHas('month', fn ($month) => $month === null);
        $this->get('/admin/dashboard')->assertStatus(503)->assertSee($error->payload['errors'][0]['message'])->assertDontSee('R$');
    }

    public function test_unknown_unit_or_array_keeps_filters_available_without_loading_indicators(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->twice()->with('get_units')->andReturn($official->fetch('get_units'));
        $mock->shouldReceive('fetch')->twice()->with('get_dashboard', ['scope_id' => 'mock-group'])
            ->andReturn($official->fetch('get_dashboard', ['scope_id' => 'mock-group']));

        foreach (['unit_id=mock-no-such-unit', 'unit_id%5B%5D=mock-unit-sq'] as $query) {
            $this->get('/admin/dashboard?month=2025-01&'.$query)->assertUnprocessable()
                ->assertSee('Selecione uma unidade disponível.')->assertSee('value="2025-01" selected', false)
                ->assertSee('Limpar filtros')->assertDontSee('R$');
        }
    }

    public function test_unavailable_unit_catalog_preserves_source_error_for_requested_unit(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $error = $official->fetch('get_query_error');
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->once()->with('get_units')->andReturn($error);
        $mock->shouldReceive('fetch')->once()->with('get_dashboard', ['scope_id' => 'mock-group'])
            ->andReturn($official->fetch('get_dashboard', ['scope_id' => 'mock-group']));

        $this->get('/admin/dashboard?unit_id=mock-unit-sq')->assertStatus(503)
            ->assertSee($error->payload['errors'][0]['message'])->assertDontSee('Selecione uma unidade disponível.');
    }

    public function test_failed_indicator_query_keeps_trends_visible_and_preserves_the_error(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $error = $official->fetch('get_query_error');
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));
        $mock->shouldReceive('fetch')->with('get_indicators', ['scope_id' => 'mock-group', 'month' => '2025-12'])->andReturn($error);

        $this->get('/admin/dashboard')->assertStatus(503)->assertSee($error->payload['errors'][0]['message'])
            ->assertViewHas('cards', fn ($cards) => array_column($cards, 'value') === array_fill(0, 5, null))
            ->assertViewHas('trends', fn ($trends) => count($trends) === 2);
    }

    public function test_dashboard_is_local_only_even_with_a_previously_loaded_route(): void
    {
        $this->assertTrue($this->app['router']->has('admin.dashboard'));
        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/admin/dashboard')->assertNotFound();

        $this->environment = 'production';
        $this->refreshApplication();
        $this->assertFalse($this->app['router']->has('admin.dashboard'));
        $this->get('/admin/dashboard')->assertNotFound();
        $this->get('/')->assertOk();
    }
}
