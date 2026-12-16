<?php

namespace Tests\Feature\Admin;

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
        $sobral = ['clientes_atendidos' => $report('quantidade', [['Colaborador B', null, '0']])];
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

    public function test_professional_summary_includes_all_activation_service_types_and_keeps_recurrence_label(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria&professional_id=santa_quiteria:42')
            ->assertOk()->assertSee('Recorrência')->assertSee('Ativações por colaborador')
            ->assertSee('Ativações por tipo · quantidade')->assertSee('10 principais · valor registrado')
            ->assertSee('data-chart-type="bar"', false)->assertSee('data-chart-scale="quantidade"', false)
            ->assertSee('ATIVAÇÃO CABELO 2x')->assertSee('Plano ativação cabelo e barba 2x')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['summary']['santa_quiteria:42']['values']['ativacoes_quantidade'] === 5
                && $ranking['summary']['santa_quiteria:42']['values']['ativacoes_valor'] === 10000
                && count($ranking['summary']['santa_quiteria:42']['activations']) === 2);
    }

    public function test_overview_composition_uses_category_and_product_rankings_and_keeps_other_services_separate(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-01&ranking_to=2026-12-15&ranking_unit=santa_quiteria')
            ->assertOk()->assertSee('Soma dos rankings')->assertSee('Outros serviços')
            ->assertViewHas('professionalRankings', fn ($ranking) =>
                $ranking['composition']['complete'] === true
                && $ranking['composition']['total'] === 15100
                && $ranking['composition']['items'][0]['cents'] === 13000
                && $ranking['composition']['items'][2]['cents'] === 600
                && $ranking['composition']['items'][4]['cents'] === 500);
    }

    public function test_missing_day_does_not_inherit_results_from_an_overlapping_interval(): void
    {
        $this->get('/admin/dashboard?ranking_from=2026-12-14&ranking_unit=santa_quiteria')
            ->assertOk()->assertSee('Dados indisponíveis para o recorte selecionado.')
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
