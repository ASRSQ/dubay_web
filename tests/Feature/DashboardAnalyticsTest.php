<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardAnalytics;
use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\DubayResult;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, fn ($app) => $app->detectEnvironment(fn () => 'local'));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_overview_reuses_official_values_and_shows_the_first_three_with_original_positions(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $month = '2025-12';
        $monthly = $official->fetch('get_dashboard', ['month' => $month]);
        $payload = $monthly->payload;
        $top = collect($payload['data'])->whereNotNull('professional_id')->sortByDesc('gross_cents')->take(2);
        $tiedValue = $top->first()['gross_cents'];
        foreach ($top->keys() as $index) {
            $payload['data'][$index]['gross_cents'] = $tiedValue;
        }
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->once()->with('get_dashboard', ['month' => $month])->andReturn(new DubayResult(200, $payload));
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));

        $response = $this->get('/admin/dashboard?month='.$month)->assertOk()->assertSee('Visão geral');
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $dom = new \DOMXPath($document);
        $overview = '//*[@id="visao-geral"]';
        $this->assertSame('#visao-geral', $dom->evaluate('string((//*[@data-dashboard-tabs]//a)[1]/@href)'));
        $this->assertSame(6, (int) $dom->evaluate('count(//*[@data-dashboard-tabs]//a)'));
        $this->assertSame(5, (int) $dom->evaluate('count('.$overview.'//*[@data-kpi-track]/article)'));
        $this->assertSame(1, (int) $dom->evaluate('count('.$overview.'//*[@role="meter"])'));
        $this->assertSame(3, (int) $dom->evaluate('count('.$overview.'//tbody/tr)'));
        $this->assertSame(['1', '1', '3'], array_map(
            fn (\DOMNode $node) => trim($node->textContent),
            iterator_to_array($dom->query($overview.'//tbody/tr/td[1]')),
        ));
        foreach (['ranking-profissionais', 'cumprimento-metas', 'analise-financeira', 'evolucao'] as $id) {
            $this->assertGreaterThan(0, $dom->evaluate('count('.$overview.'//a[@data-dashboard-tab-link][@href="#'.$id.'"])'));
        }
        foreach (['faturamento-mensal', 'composicao-receitas', 'faturamento-unidades'] as $id) {
            $summary = $dom->evaluate('string('.$overview.'//canvas[@id="grafico-geral-'.$id.'"]/@data-chart)');
            $detail = $dom->evaluate('string(//canvas[@id="grafico-'.$id.'"]/@data-chart)');
            $this->assertNotEmpty($summary);
            $this->assertSame($detail, $summary);
        }
        $ids = array_map(fn (\DOMNode $node) => $node->nodeValue, iterator_to_array($dom->query('//@id')));
        $this->assertCount(count($ids), array_unique($ids));
    }

    public function test_monthly_breakdown_error_preserves_group_history_and_stage_two_cards(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $error = $official->fetch('get_query_error');
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->with('get_dashboard', ['month' => '2025-12'])->andReturn($error);
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));

        $this->get('/admin/dashboard?month=2025-12')->assertStatus(503)
            ->assertSee($error->payload['errors'][0]['message'])
            ->assertViewHas('cards', fn ($cards) => $cards[0]['value'] !== null)
            ->assertViewHas('analytics', fn ($data) => $data['timeline'][0]['cents'] !== null
                && $data['composition']['chartable']
                && array_column($data['comparison'], 'cents') === [null, null]);
    }

    public function test_charts_ranking_and_targets_follow_the_official_selected_month(): void
    {
        $provider = $this->app->make(DubayDataProvider::class);
        $units = array_column($provider->fetch('get_units')->payload['data'], 'name', 'id');
        $professionals = array_column($provider->fetch('get_professionals')->payload['data'], 'label', 'id');
        $history = collect($provider->fetch('get_dashboard', ['scope_id' => 'mock-group'])->payload['data'])->sortBy('period.month');
        $statuses = [];
        foreach (['2025-01', '2025-12'] as $month) {
            $rows = collect($provider->fetch('get_dashboard', ['month' => $month])->payload['data'])->keyBy('scope_id');
            $group = $rows['mock-group'];
            $data = $this->get('/admin/dashboard?month='.$month)->assertOk()
                ->assertSee('Evolução do faturamento bruto')->assertSee('Ranking dos profissionais')
                ->assertSee('Cumprimento das metas')->assertSee('data-chart-type="doughnut"', false)
                ->assertSee('role="meter"', false)->assertSee('aria-valuenow="100"', false)
                ->assertSee('aria-valuetext="'.number_format($group['target_attainment_percent'], 2, ',', '.').'%"', false)
                ->viewData('analytics');
            $timeline = $history->where('period.month', '<=', $month);
            $this->assertSame($timeline->pluck('gross_cents')->values()->all(), array_column($data['timeline'], 'cents'));
            $this->assertSame($timeline->pluck('period.month')->map(fn ($value) => substr($value, 5).'/'.substr($value, 0, 4))->values()->all(),
                array_column($data['timeline'], 'label'));
            foreach ($data['comparison'] as $bar) {
                $this->assertSame($rows[array_search($bar['label'], $units, true)]['gross_cents'], $bar['cents']);
            }
            $this->assertSame(array_values($units), array_column($data['comparison'], 'label'));
            $this->assertSame(array_values($group['revenue_engines_cents']), array_column($data['composition']['items'], 'cents'));
            $mix = $provider->fetch('get_indicators', ['scope_id' => 'mock-group', 'month' => $month, 'indicator_id' => 'I024'])->payload['data'][0];
            $this->assertSame(array_column($mix['value'], 'actual_percent'), array_column($data['composition']['items'], 'percent'));

            $expectedRanking = $rows->whereNotNull('professional_id')->sortByDesc('gross_cents')->pluck('gross_cents')->values()->all();
            $this->assertSame($expectedRanking, array_column($data['ranking'], 'cents'));
            foreach ($data['ranking'] as $entry) {
                $row = $rows[array_search($entry['name'], $professionals, true)];
                $this->assertSame($row['gross_cents'], $entry['cents']);
                $this->assertSame($units[$row['unit_id']], $entry['unit']);
            }
            foreach ($data['targets'] as $target) {
                $row = $rows[$target['label'] === 'Grupo' ? 'mock-group' : array_search($target['label'], $units, true)];
                $this->assertSame($row['target_cents'], $target['target']);
                $this->assertSame($row['gross_cents'], $target['actual']);
                $this->assertSame($row['target_attainment_percent'], $target['percent']);
                $this->assertEquals(min(100, $target['percent']), $target['fill']);
                $statuses[] = $target['percent'] >= 100;
            }
        }
        $this->assertContains(true, $statuses);
    }

    public function test_edge_cases_preserve_zero_missing_coverage_and_shared_ranks(): void
    {
        $provider = $this->app->make(DubayDataProvider::class);
        $units = array_column($provider->fetch('get_units')->payload['data'], 'name', 'id');
        $professionals = array_slice($provider->fetch('get_professionals')->payload['data'], 0, 3);
        $month = '2025-12';
        $history = $provider->fetch('get_dashboard', ['scope_id' => 'mock-group', 'month' => $month])->payload;
        $monthly = $provider->fetch('get_dashboard', ['month' => $month])->payload;
        $monthly['data'] = array_values(array_filter($monthly['data'], fn ($row) => $row['scope_id'] !== $professionals[2]['id']));
        foreach ($monthly['data'] as &$row) {
            if (in_array($row['professional_id'], array_column($professionals, 'id'), true)) {
                $row['gross_cents'] = 0;
            }
        }
        unset($row);
        $mix = $provider->fetch('get_indicators', ['scope_id' => 'mock-group', 'month' => $month, 'indicator_id' => 'I024'])->payload;
        $mix['data'][0]['origin'] = 'estimated';
        $data = DashboardAnalytics::prepare($month, $history, $monthly, $units, $professionals, $mix);
        $this->assertSame([1, 1, null], array_column($data['ranking'], 'position'));
        $this->assertSame([0, 0, null], array_column($data['ranking'], 'cents'));
        $this->assertTrue($data['composition']['estimated']);

        // O cenário oficial abaixo da meta é de um profissional. Exercita a apresentação
        // de um percentual abaixo de 100% em um resumo de grupo sintético de teste.
        $below = $provider->fetch('get_below_target')->payload['data'][0]['target_attainment_percent'];
        $history['data'][0]['target_attainment_percent'] = $below;
        $data = DashboardAnalytics::prepare($month, $history, $monthly, $units, $professionals, $mix);
        $this->assertSame($below, $data['targets'][0]['percent']);
        $this->assertSame($below, $data['targets'][0]['fill']);

        $history['data'][0]['gross_cents'] = 0;
        $history['data'][0]['revenue_engines_cents'] = array_fill_keys(array_keys($history['data'][0]['revenue_engines_cents']), 0);
        $history['data'][0]['target_cents'] = 0;
        $history['data'][0]['target_attainment_percent'] = null;
        $monthly['meta']['coverage'] = 'partial';
        $data = DashboardAnalytics::prepare($month, $history, $monthly, $units, $professionals, $mix);
        $this->assertSame([0], array_column($data['timeline'], 'cents'));
        $this->assertFalse($data['composition']['chartable']);
        $this->assertSame([null, null], array_column($data['comparison'], 'cents'));
        $this->assertSame([0, null, null], array_column($data['targets'], 'target'));
        $this->assertSame([null, null, null], array_column($data['targets'], 'percent'));

        $history['meta']['coverage'] = 'partial';
        $data = DashboardAnalytics::prepare($month, $history, $monthly, $units, $professionals, $mix);
        $this->assertSame([null], array_column($data['timeline'], 'cents'));
        $this->assertStringContainsString('parcial', $data['composition']['notice']);
    }

    public function test_each_unit_and_month_filter_update_the_whole_dashboard_except_group_comparison(): void
    {
        $provider = $this->app->make(DubayDataProvider::class);
        $units = array_column($provider->fetch('get_units')->payload['data'], 'name', 'id');
        $insights = collect($provider->fetch('get_insights')->payload['data']);
        $clearLink = 'href="'.route('admin.dashboard').'"';

        foreach ($units as $unitId => $name) {
            $history = collect($provider->fetch('get_dashboard', ['scope_id' => $unitId])->payload['data']);
            $professionals = collect($provider->fetch('get_professionals', ['unit_id' => $unitId])->payload['data'])->keyBy('id');

            foreach (['2025-01', '2025-12'] as $month) {
                $series = $history->where('period.month', '<=', $month)->sortBy('period.month');
                $selected = $series->last();
                $monthly = collect($provider->fetch('get_dashboard', ['month' => $month])->payload['data'])->keyBy('scope_id');
                $expectedCards = collect(['gross_cents', 'ticket_client_cents', 'visits', 'expenses_cents', 'commissions_cents'])
                    ->map(fn ($key) => $key === 'visits' ? number_format($selected[$key], 0, ',', '.')
                        : 'R$ '.number_format($selected[$key] / 100, 2, ',', '.'))->all();
                $response = $this->get('/admin/dashboard?'.http_build_query(['month' => $month, 'unit_id' => $unitId]))
                    ->assertOk()->assertViewHas('scopeLabel', $name)->assertViewHas('selectedUnit', $unitId)
                    ->assertSee('value="'.$month.'" selected', false)->assertSee('value="'.$unitId.'" selected', false)
                    ->assertSee($clearLink, false)->assertSee('Limpar filtros')->assertSee('Comparativo geral entre unidades')
                    ->assertViewHas('cards', fn ($cards) => $cards[0]['id'] === 'I006' && array_column($cards, 'value') === $expectedCards);

                $analytics = $response->viewData('analytics');
                $this->assertSame($series->pluck('gross_cents')->values()->all(), array_column($analytics['timeline'], 'cents'));
                $this->assertSame(array_values($selected['revenue_engines_cents']), array_column($analytics['composition']['items'], 'cents'));
                $mix = $provider->fetch('get_indicators', ['scope_id' => $unitId, 'month' => $month, 'indicator_id' => 'I024'])->payload['data'][0];
                $this->assertSame(array_column($mix['value'], 'actual_percent'), array_column($analytics['composition']['items'], 'percent'));
                $this->assertSame(array_map(fn ($id) => $monthly[$id]['gross_cents'], array_keys($units)),
                    array_column($analytics['comparison'], 'cents'));
                $this->assertEqualsCanonicalizing($professionals->pluck('label')->all(), array_column($analytics['ranking'], 'name'));
                foreach ($analytics['ranking'] as $entry) {
                    $this->assertSame($name, $entry['unit']);
                    $this->assertSame($monthly[$professionals->firstWhere('label', $entry['name'])['id']]['gross_cents'], $entry['cents']);
                }
                $this->assertCount(1, $analytics['targets']);
                $this->assertSame($name, $analytics['targets'][0]['label']);
                $this->assertSame($selected['target_cents'], $analytics['targets'][0]['target']);
                $this->assertSame($selected['gross_cents'], $analytics['targets'][0]['actual']);
                $this->assertSame($selected['target_attainment_percent'], $analytics['targets'][0]['percent']);
                $trends = $insights->where('unit_id', $unitId)->where('period.month', $month)->whereIn('type', ['growth', 'decline']);
                $this->assertSame($trends->pluck('value')->values()->all(), array_column($response->viewData('trends'), 'number'));
            }
        }

        $this->get('/admin/dashboard')->assertOk()->assertViewHas('scopeLabel', 'Visão consolidada')
            ->assertSee('value="2025-12" selected', false);
    }

    public function test_unit_can_have_empty_or_partial_data_in_an_official_month(): void
    {
        $official = $this->app->make(DubayDataProvider::class);
        $unit = $official->fetch('get_units')->payload['data'][0];
        $scope = ['scope_id' => $unit['id']];
        $month = '2025-12';
        $partial = $official->fetch('get_partial_data')->payload;
        $partial['data'][0] = array_replace($partial['data'][0], [
            'indicator_id' => 'I006', 'scope_id' => $unit['id'], 'unit_id' => $unit['id'],
        ]);
        $empty = $official->fetch('get_dashboard', ['scope_id' => 'mock-missing-scope']);
        $mock = $this->mock(DubayDataProvider::class);
        $mock->shouldReceive('fetch')->with('get_dashboard', $scope)->andReturn($empty);
        $mock->shouldReceive('fetch')->with('get_indicators', $scope + ['month' => $month])
            ->andReturn(new DubayResult(200, $partial));
        $mock->shouldReceive('fetch')->byDefault()->andReturnUsing($official->fetch(...));

        $this->get('/admin/dashboard?'.http_build_query(['month' => $month, 'unit_id' => $unit['id']]))
            ->assertOk()->assertSee('Cobertura parcial')->assertSee('Sem registros para o recorte consultado.')
            ->assertViewHas('cards', fn ($cards) => $cards[0]['state'] === 'Cobertura parcial' && $cards[0]['value'] === null)
            ->assertViewHas('analytics', fn ($data) => $data['timeline'] === [] && ! $data['composition']['chartable']
                && $data['targets'][0]['target'] === null && count($data['comparison']) === 2);
    }
}
