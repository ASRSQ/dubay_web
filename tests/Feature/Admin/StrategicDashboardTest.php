<?php

namespace Tests\Feature\Admin;

use App\Models\AdminGoal;
use Carbon\CarbonImmutable;

class StrategicDashboardTest extends DashboardTestCase
{
    private string $snapshot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->snapshot = tempnam(sys_get_temp_dir(), 'dubay-ranking-');
        $report = fn (string $scale, array $rows) => [
            'coletado_em' => '2026-12-16T08:00:00-03:00', 'escala' => $scale, 'omitidas' => 0,
            'linhas' => array_map(fn ($row) => ['id' => '42', 'nome' => $row[0], 'item' => $row[1], 'valor' => $row[2]], $rows),
        ];
        $santa = [
            'clientes_atendidos' => $report('quantidade', [['Colaborador A', null, '2']]),
            'ticket_medio' => $report('centavos', [['Colaborador A', null, 8500]]),
            'profissionais_servicos_quantidade' => $report('quantidade', [['Colaborador A', null, '5']]),
            'servicos_quantidade' => $report('quantidade', [['Colaborador A', 'Corte teste', '5']]),
            'servicos_valor' => $report('centavos', [['Colaborador A', 'Corte teste', 4500]]),
        ];
        $santa['servicos_quantidade'] = $report('quantidade', [
            ['Colaborador A', 'ATIVAÇÃO CABELO 2x', '3'],
            ['Colaborador A', 'Plano ativação cabelo e barba 2x', '2'],
            ['Colaborador A', 'Corte teste', '5'],
        ]);
        $santa['servicos_valor'] = $report('centavos', [
            ['Colaborador A', 'ATIVAÇÃO CABELO 2x', 6400],
            ['Colaborador A', 'Plano ativação cabelo e barba 2x', 3600],
            ['Colaborador A', 'Corte teste', 4500],
        ]);
        $santa['categorias_servicos_valor'] = $report('centavos', [
            ['Colaborador A', 'recorrência', 13000],
            ['Colaborador A', 'AVULSO', 1000],
            ['Colaborador A', 'infantil', 500],
        ]);
        $santa['profissionais_servicos_valor'] = $report('centavos', [['Colaborador A', null, 14500]]);
        $santa['profissionais_produtos_valor'] = $report('centavos', [['Colaborador A', null, 600]]);
        $santa['produtos_valor'] = $report('centavos', [['Colaborador A', 'Produto teste', 600]]);
        $sobral = [
            'clientes_atendidos' => $report('quantidade', [['Colaborador B', null, '0']]),
            'ticket_medio' => $report('centavos', [['Colaborador B', null, 15000]]),
        ];
        file_put_contents($this->snapshot, json_encode(['versao' => 1, 'periodos' => [
            '2026-12-15_2026-12-15' => ['santa_quiteria' => $santa],
            '2026-12-01_2026-12-15' => ['santa_quiteria' => $santa, 'sobral' => $sobral],
            '2026-11-01_2026-11-30' => ['santa_quiteria' => $santa, 'sobral' => $sobral],
        ]]));
        config([
            'dubay.data_driver' => 'real',
            'dubay.real_export_path' => base_path('tests/Fixtures/Dubay/real-full.synthetic.json'),
            'dubay.rankings_export_path' => $this->snapshot,
        ]);
    }

    protected function tearDown(): void
    {
        unlink($this->snapshot);
        parent::tearDown();
    }

    public function test_calendar_uses_the_exact_day_and_combines_service_quantities_and_values(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42')
            ->assertOk()->assertSee('Corte teste')->assertSee('R$ 45,00')->assertSee('2,5')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['from'] === '2026-12-15' && $ranking['to'] === '2026-12-15'
                && count($ranking['services']) === 3 && count($ranking['history']) === 1
                && $ranking['history']['2026-11']['amounts']['servicos_por_cliente'] === '2.50');
    }

    public function test_financial_chart_distributes_the_selected_professional_estimate_over_elapsed_workdays(): void
    {
        $response = $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42&performance_category=total&performance_view=daily')
            ->assertOk()->assertSee('Média diária estimada')->assertSee('Total estimado')
            ->assertSee('não uma série de valores registrados por data')
            ->assertSee('data-chart-type="bar"', false);

        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $chart = json_decode($xpath->evaluate('string(//canvas[@aria-label="Gráfico de barras da evolução financeira diária e meta"]/@data-chart)'), true);

        $this->assertSame('Média estimada por dia útil', $chart['datasets'][0]['label']);
        $this->assertSame(17000, array_sum(array_filter($chart['datasets'][0]['data'], fn ($value) => $value !== null)));
    }

    public function test_pillar_chart_uses_only_the_selected_pillars_aggregate_total(): void
    {
        foreach (['recorrencia' => 13000, 'extras' => 0, 'produtos' => 600, 'avulsos' => 1000] as $category => $expectedCents) {
            $response = $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42&performance_category='.$category.'&performance_view=daily')
                ->assertOk()->assertSee('Total do ranking')->assertSee('O total vem dos rankings AppBarber e não está conciliado.');

            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($document);
            $chart = json_decode($xpath->evaluate('string(//canvas[@aria-label="Gráfico de barras da evolução financeira diária e meta"]/@data-chart)'), true);

            $this->assertSame('Média estimada por dia útil', $chart['datasets'][0]['label']);
            $this->assertSame($expectedCents, array_sum(array_filter($chart['datasets'][0]['data'], fn ($value) => $value !== null)));
        }
    }

    public function test_required_monthly_pace_is_shown_as_gold_bars_in_daily_and_cumulative_modes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-17 12:00:00', 'America/Fortaleza'));
        AdminGoal::query()->create([
            'unit_id' => 'santa_quiteria', 'period' => '2026-12', 'professional_key' => 'santa_quiteria:42',
            'metric_key' => 'receita_meta', 'target_value' => '5000.00',
        ]);

        foreach (['daily' => 1, 'cumulative' => 2] as $mode => $requiredIndex) {
            $response = $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42&performance_category=total&performance_view='.$mode)
                ->assertOk()->assertSee('data-chart-type="bar"', false);

            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($document);
            $chart = json_decode($xpath->evaluate('string(//canvas[@aria-label="Gráfico de barras da evolução financeira diária e meta"]/@data-chart)'), true);
            $required = $chart['datasets'][$requiredIndex];

            $this->assertSame('bar', $required['type']);
            $this->assertSame('#C3A369', $required['color']);
            $this->assertNotEmpty(array_filter($required['data'], fn ($value) => $value !== null));
        }
    }

    public function test_professional_summary_includes_all_activation_service_types_and_keeps_recurrence_label(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42')
            ->assertOk()->assertSee('Recorrência')->assertSee('Ativações por profissional')
            ->assertSee('Ativações por tipo')->assertSee('Serviços mais realizados')
            ->assertSee('data-chart-type="bar"', false)->assertSee('data-chart-scale="quantidade"', false)
            ->assertSee('ATIVAÇÃO CABELO 2x')->assertSee('Plano ativação cabelo e barba 2x')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['summary']['santa_quiteria:42']['values']['ativacoes_quantidade'] === 5
                && $ranking['summary']['santa_quiteria:42']['values']['ativacoes_valor'] === 10000
                && count($ranking['summary']['santa_quiteria:42']['activations']) === 2);
    }

    public function test_receptionist_is_excluded_from_professional_selection_lists(): void
    {
        $snapshot = json_decode(file_get_contents($this->snapshot), true);
        $snapshot['periodos']['2026-12-01_2026-12-15']['santa_quiteria']['clientes_atendidos']['linhas'][] = [
            'id' => 'reception-1', 'nome' => 'Érica Viera', 'item' => null, 'valor' => '8',
        ];
        file_put_contents($this->snapshot, json_encode($snapshot));

        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria')
            ->assertOk()->assertDontSee('Érica Viera')
            ->assertViewHas('professionalRankings', fn ($ranking) => ! isset($ranking['professionals']['santa_quiteria:reception-1']));
    }

    public function test_admin_can_save_monthly_workdays_for_a_professional(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->post('/admin/configuracao/dias-trabalho', [
            'schedule_unit' => 'santa_quiteria',
            'schedule_period' => '2026-12',
            'schedules' => ['santa_quiteria:42' => ['0', '1', '2', '3', '4']],
        ])->assertRedirectContains('schedule_period=2026-12');

        $this->assertDatabaseHas('admin_professional_workdays', [
            'unit_id' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42',
            'period' => '2026-12', 'weekdays' => '[1,2,3,4]',
        ]);
    }

    public function test_overview_composition_uses_category_and_product_rankings_and_keeps_other_services_separate(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria')
            ->assertOk()->assertSee('SOMA NO PERÍODO')->assertSee('Outros serviços')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['composition']['complete'] === true
                && $ranking['composition']['total'] === 15100
                && $ranking['composition']['items'][0]['cents'] === 13000
                && $ranking['composition']['items'][2]['cents'] === 600
                && $ranking['composition']['items'][4]['cents'] === 500);
    }

    public function test_overview_uses_ticket_ranking_and_weights_by_reported_clients(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15')
            ->assertOk()->assertSee('R$ 85,00')
            ->assertViewHas('professionalRankings', fn ($ranking) => $ranking['ticketAverage'] === 8500);
    }

    public function test_composition_goals_are_applied_to_the_overview_for_matching_unit_and_month(): void
    {
        AdminGoal::create([
            'unit_id' => 'santa_quiteria', 'period' => '2026-12',
            'metric_key' => 'recorrencia_participacao', 'target_value' => '50',
        ]);

        $this->get('/admin/dashboard?date_from=2026-12-01&date_to=2026-12-15&unit_id=santa_quiteria&goal_period=2026-12&goal_unit=santa_quiteria')
            ->assertOk()->assertSee('Meta 50,0%')->assertSee('Metas da Dubay')
            ->assertViewHas('goalEditor.applied', fn ($goals) => $goals->has('recorrencia_participacao'));
    }

    public function test_financial_money_goals_are_saved_separately_from_pillar_share_percentages(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->post(route('admin.goals.store', [
            'unit_id' => 'santa_quiteria', 'date_from' => '2026-12-01', 'date_to' => '2026-12-15',
        ]), [
            'goal_unit' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42', 'goal_period' => '2026-12',
            'goals' => ['receita_meta' => '7000', 'extras_valor_meta' => '1200', 'extras_participacao' => '20'],
        ])->assertRedirect();

        $this->assertDatabaseHas('admin_goals', [
            'unit_id' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42', 'period' => '2026-12',
            'metric_key' => 'receita_meta', 'target_value' => '7000.00',
        ]);
        $this->assertDatabaseHas('admin_goals', [
            'unit_id' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42', 'period' => '2026-12',
            'metric_key' => 'extras_valor_meta', 'target_value' => '1200.00',
        ]);
        $this->assertDatabaseHas('admin_goals', [
            'unit_id' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42', 'period' => '2026-12',
            'metric_key' => 'extras_participacao', 'target_value' => '20.00',
        ]);
    }

    public function test_professional_goal_is_scoped_and_realized_percent_is_visible(): void
    {
        AdminGoal::create([
            'unit_id' => 'todas', 'professional_key' => 'todos', 'period' => '2026-12',
            'metric_key' => 'recorrencia_participacao', 'target_value' => '40',
        ]);
        AdminGoal::create([
            'unit_id' => 'santa_quiteria', 'professional_key' => 'todos', 'period' => '2026-12',
            'metric_key' => 'recorrencia_participacao', 'target_value' => '50',
        ]);
        AdminGoal::create([
            'unit_id' => 'santa_quiteria', 'professional_key' => 'santa_quiteria:42', 'period' => '2026-12',
            'metric_key' => 'recorrencia_participacao', 'target_value' => '61',
        ]);

        $this->get('/admin/dashboard?date_from=2026-12-01&date_to=2026-12-15&unit_id=santa_quiteria&professional_id=santa_quiteria:42&goal_period=2026-12&goal_unit=santa_quiteria&goal_professional=santa_quiteria:42')
            ->assertOk()->assertSee('61,0%')->assertSee('Evolução financeira e esforço para a meta')->assertSee('Evolução do ticket médio')->assertSee('Realizado no intervalo')
            ->assertViewHas('goalEditor.applied', fn ($goals) => (float) $goals->get('recorrencia_participacao')?->target_value === 61.0)
            ->assertViewHas('goalEditor.goals', fn ($goals) => $goals->count() === 1);
    }

    public function test_professionals_section_shows_team_metrics_without_local_ranking_filters(): void
    {
        $response = $this->get('/admin/dashboard?date_from=2026-12-01&date_to=2026-12-15&unit_id=santa_quiteria');
        $response
            ->assertOk()->assertSee('Desempenho dos profissionais')->assertSee('Colaborador A')
            ->assertSee('Clientes atendidos')->assertSee('Valor em ativações')
            ->assertSee('Filtros de profissional e período')
            ->assertSee('name="date_from"', false)->assertSee('name="date_to"', false)
            ->assertSee('name="professional_id"', false)->assertDontSee('name="ranking_metric"', false)
            ->assertDontSee('Filtros do ranking');
        $html = $response->getContent();
        $section = strpos($html, 'id="profissionais"');
        $chart = strpos($html, '<canvas', $section);
        $table = strpos($html, '<table', $section);
        $this->assertNotFalse($chart);
        $this->assertNotFalse($table);
        $this->assertLessThan($table, $chart, 'Os gráficos devem vir antes das tabelas na seção de profissionais.');
    }

    public function test_missing_day_does_not_inherit_results_from_an_overlapping_interval(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-14&ranking_unit=santa_quiteria')
            ->assertOk()->assertSee('Sem valores para este período.')
            ->assertDontSee('Corte teste');
    }

    public function test_shared_professional_ids_do_not_mix_units_and_zero_is_preserved(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=sobral&professional_id=sobral:42')
            ->assertOk()->assertDontSee('Colaborador A')->assertDontSee('Corte teste')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['summary']['sobral:42']['values']['clientes_atendidos'] === '0'
                && ! isset($ranking['summary']['santa_quiteria:42']));
    }

    public function test_invalid_date_range_shows_a_validation_message(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-15&ranking_to=2026-12-01')
            ->assertOk()->assertSee('Informe um dia ou um intervalo em ordem cronológica.')
            ->assertDontSee('Corte teste');
    }
}
