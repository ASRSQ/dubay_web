<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DashboardAnalytics;
use App\Services\DubayApi\DubayDataProvider;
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
}
