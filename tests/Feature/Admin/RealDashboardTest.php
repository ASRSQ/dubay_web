<?php

namespace Tests\Feature\Admin;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;

class RealDashboardTest extends DashboardTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'dubay.data_driver' => 'real',
            'dubay.real_export_path' => base_path('tests/Fixtures/Dubay/real-full.synthetic.json'),
        ]);
    }

    public function test_dashboard_renders_daily_financial_rubrics_separately_from_commercial_kpis(): void
    {
        $this->get('/admin/dashboard')->assertOk()
            ->assertViewHas('selectedMonth', '2026-12')
            ->assertViewHas('selectedUnit', null)
            ->assertViewHas('cards', fn (array $cards) => count($cards) === 5 && array_column($cards, 'value') === array_fill(0, 5, null))
            ->assertSee('href="#rubricas-financeiras"', false)
            ->assertSeeInOrder([
                'Rubricas financeiras', 'Última coleta válida', 'Última tentativa', 'Publicação',
                'Cartão bruto', 'Cartão líquido', 'Taxas de cartão', 'Recebimentos brutos', 'Recebimentos líquidos',
                'Despesas diárias do relatório',
            ])
            ->assertSee('02/12/2026 10:00:00')->assertSee('02/12/2026 11:00:00')->assertSee('03/12/2026 10:00:00')
            ->assertSee('R$ 8,91')->assertSee('R$ 0,00')->assertSee('R$ 12,34')
            ->assertSee('Real · confirmado')->assertSee('Real parcial')->assertSee('Desatualizado')
            ->assertSee('Indisponível')->assertSee('Sem registro')
            ->assertSee('1 de 2 dias com valor')->assertSee('1 dia com registro de fonte')
            ->assertSee('KPIs comerciais sem fonte real validada para este painel.')
            ->assertDontSee('Dados simulados')->assertDontSee('R$ 7,25')->assertDontSee('mock-group');
    }

    public function test_unit_and_month_filters_limit_the_financial_section_and_keep_the_global_calendar(): void
    {
        $this->get('/admin/dashboard?unit_id=sobral&month=2026-11')->assertOk()
            ->assertViewHas('selectedUnit', 'sobral')->assertViewHas('selectedMonth', '2026-11')
            ->assertViewHas('months', ['2026-12' => '12/2026', '2026-11' => '11/2026'])
            ->assertSee('R$ 7,25')->assertDontSee('R$ 8,91')->assertDontSee('R$ 12,34')
            ->assertViewHas('financialRubrics', fn (array $financial) => array_column($financial['units'], 'name') === ['Sobral']);

        $this->get('/admin/dashboard?unit_id=santa_quiteria&month=2026-11')->assertOk()
            ->assertSee('0 de 1 dia com valor')->assertSee('Sem registro')->assertDontSee('R$ 8,91')->assertDontSee('R$ 7,25');
    }

    public function test_delayed_source_uses_the_last_valid_collection_across_months_for_the_selected_unit(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-03T11:00:00-03:00'));

        $this->get('/admin/dashboard?unit_id=sobral&month=2026-11')->assertOk()
            ->assertSee('Fonte desatualizada')
            ->assertViewHas('financialRubrics', fn (array $rubrics) => $rubrics['staleSince']['label'] === '01/12/2026 10:00:00'
                && $rubrics['published']['label'] === '03/12/2026 10:00:00');
    }

    public function test_old_reference_month_does_not_make_a_recent_collection_look_delayed(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-02T13:00:00-03:00'));

        $this->get('/admin/dashboard?month=2026-11')->assertOk()
            ->assertDontSee('Fonte desatualizada');
    }

    public function test_invalid_filters_allow_recovery_without_showing_an_unrequested_cut(): void
    {
        foreach (['month=2026-10', 'month%5B%5D=2026-12', 'unit_id=mock-group', 'unit_id%5B%5D=sobral'] as $query) {
            $this->get('/admin/dashboard?'.$query)->assertUnprocessable()
                ->assertSee('Selecione um recorte válido para consultar as rubricas.')
                ->assertSee('12/2026')->assertSee('Limpar filtros')->assertDontSee('R$ 8,91')->assertDontSee('R$ 7,25');
        }
    }

    public function test_reduced_export_supports_filtering_by_published_unit_code_and_reports_missing_source_coverage(): void
    {
        config(['dubay.real_export_path' => base_path('tests/Fixtures/Dubay/real-reduced.synthetic.json')]);

        $this->get('/admin/dashboard?unit_id=sobral')->assertOk()
            ->assertViewHas('unitOptions', ['sobral' => 'sobral'])
            ->assertSee('Catálogo de unidades indisponível.')
            ->assertSee('Cobertura por fonte indisponível nesta publicação.')
            ->assertSee('R$ 0,00')->assertDontSee('Dados simulados');
    }

    public function test_each_financial_cell_preserves_its_state_value_and_timestamps(): void
    {
        $response = $this->get('/admin/dashboard?month=2026-12')->assertOk();
        $document = new DOMDocument;
        $this->assertTrue($document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new DOMXPath($document);

        $cases = [
            ['santa_quiteria', '2026-12-01', 'I083', 'real', 'R$ 8,91', ['2026-12-02T09:00:00.000000-03:00']],
            ['santa_quiteria', '2026-12-02', 'I090', 'real_parcial', 'R$ 0,00', ['2026-12-02T10:00:00.000000-03:00']],
            ['sobral', '2026-12-01', 'I090', 'desatualizado', 'R$ 12,34', ['2026-12-01T10:00:00.000000-03:00', '2026-12-02T11:00:00.000000-03:00']],
            ['sobral', '2026-12-02', 'I088', 'indisponivel', null, []],
            ['sobral', '2026-12-02', 'I083', 'sem_registro', null, []],
        ];

        foreach ($cases as [$unit, $date, $code, $state, $amount, $timestamps]) {
            $cells = $xpath->query("//*[@data-rubrics-unit='$unit']//tr[@data-rubrics-date='$date']/td[@data-indicator='$code']");
            $this->assertCount(1, $cells);
            $cell = $cells->item(0);
            $this->assertInstanceOf(DOMElement::class, $cell);
            $this->assertSame($state, $cell->getAttribute('data-rubric-state'));
            if ($amount === null) {
                $this->assertStringNotContainsString('R$', $cell->textContent);
            } else {
                $this->assertStringContainsString($amount, $cell->textContent);
            }
            $this->assertSame($timestamps, array_map(
                fn (DOMElement $time) => $time->getAttribute('datetime'),
                iterator_to_array($cell->getElementsByTagName('time')),
            ));
        }
    }

    public function test_missing_real_export_leaves_the_dashboard_available_as_an_error_view_without_mock_values(): void
    {
        config(['dubay.real_export_path' => base_path('tests/Fixtures/Dubay/nonexistent.synthetic.json')]);

        $this->get('/admin/dashboard')->assertStatus(503)
            ->assertViewIs('admin.dashboard')->assertSee('Exportação financeira indisponível.')
            ->assertDontSee('Dados simulados')->assertDontSee('R$ 8,91')->assertDontSee('R$ 7,25');
    }
}
