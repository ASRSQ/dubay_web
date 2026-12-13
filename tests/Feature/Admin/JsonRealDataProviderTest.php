<?php

namespace Tests\Feature\Admin;

use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\JsonMockDataProvider;
use App\Services\DubayApi\JsonRealDataProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JsonRealDataProviderTest extends TestCase
{
    private function fixture(string $variant): string
    {
        return base_path("tests/Fixtures/Dubay/real-{$variant}.synthetic.json");
    }

    public function test_real_driver_returns_the_published_unit_catalog_and_never_falls_back_to_mock(): void
    {
        config(['dubay.data_driver' => 'mock']);
        $this->assertInstanceOf(JsonMockDataProvider::class, app(DubayDataProvider::class));
        app()->forgetScopedInstances();

        config(['dubay.data_driver' => 'real', 'dubay.real_export_path' => $this->fixture('full')]);
        $provider = app(DubayDataProvider::class);
        $this->assertInstanceOf(JsonRealDataProvider::class, $provider);
        $result = $provider->fetch('get_units');
        $this->assertSame(200, $result->status);
        $this->assertSame(['santa_quiteria', 'sobral'], array_column($result->payload['data'], 'id'));
        $this->assertSame('appbarber', $result->payload['meta']['origin']);
        $this->assertSame([], $result->payload['errors']);

        app()->forgetScopedInstances();
        $this->app->detectEnvironment(fn () => 'local');
        config(['dubay.real_export_path' => $this->fixture('missing')]);
        $result = app(DubayDataProvider::class)->fetch('get_units');
        $this->assertSame(503, $result->status);
        $this->assertNull($result->payload['data']);
        $this->assertNull($result->payload['meta']['origin']);
        $this->assertSame('SOURCE_UNAVAILABLE', $result->payload['errors'][0]['code']);
    }

    public function test_indicators_preserve_daily_periods_states_coverage_and_collection_timestamps(): void
    {
        $provider = new JsonRealDataProvider($this->fixture('full'));
        $result = $provider->fetch('get_indicators', ['scope_id' => 'sobral', 'month' => '2026-12']);
        $this->assertSame(200, $result->status);
        [$stale, $missing] = $result->payload['data'];
        $meta = $result->payload['meta'];
        $this->assertSame('2026-12-03T10:00:00.123456-03:00', $meta['published_at']);
        $this->assertSame(['from' => '2026-11-30', 'to' => '2026-12-02'], $meta['period']);
        $this->assertSame(['comissoes', 'agenda'], array_column($meta['source_coverage'], 'fonte'));
        $this->assertArrayNotHasKey('coletado_em', $meta['source_coverage'][0]);
        $this->assertNull($meta['source_coverage'][1]['coletado_em']);
        $this->assertSame('desatualizado', $stale['source_state']);
        $this->assertSame('available', $stale['status']);
        $this->assertSame('2026-12-01T10:00:00-03:00', $stale['last_valid_collection_at']);
        $this->assertSame('2026-12-02T11:00:00-03:00', $stale['last_attempt_at']);
        $this->assertSame(1234, $stale['value']);
        $this->assertSame('dia', $stale['granularity']);
        $this->assertSame(['month' => '2026-12', 'from' => '2026-12-01', 'to' => '2026-12-01'], $stale['period']);
        $this->assertSame('unavailable', $missing['status']);
        $this->assertSame('indisponivel', $missing['source_state']);
        $this->assertNull($missing['value']);
        $this->assertNull($missing['last_valid_collection_at']);
        $this->assertNull($missing['last_attempt_at']);

        $partial = $provider->fetch('get_indicators', [
            'unit_id' => 'santa_quiteria', 'status' => 'partial', 'indicator_id' => 'I090',
        ])->payload['data'];
        $this->assertCount(1, $partial);
        $this->assertSame('real_parcial', $partial[0]['source_state']);
        $this->assertSame(0, $partial[0]['value']);
        $confirmed = $provider->fetch('get_indicators', ['indicator_id' => 'I083'])->payload['data'];
        $this->assertSame('real', $confirmed[0]['source_state']);
        $this->assertSame(891, $confirmed[0]['value']);
    }

    public function test_reduced_export_has_daily_data_without_a_unit_catalog_or_coverage(): void
    {
        $provider = new JsonRealDataProvider($this->fixture('reduced'));
        $result = $provider->fetch('get_indicators');
        $this->assertSame(200, $result->status);
        $this->assertSame(0, $result->payload['data'][0]['value']);
        $this->assertSame('available', $result->payload['data'][0]['status']);
        $this->assertArrayNotHasKey('source_coverage', $result->payload['meta']);
        $this->assertSame(503, $provider->fetch('get_units')->status);
    }

    public function test_validation_command_requires_the_real_driver_and_full_export(): void
    {
        config(['dubay.data_driver' => 'mock']);
        $this->artisan('dubay:validate-export')->assertExitCode(1);
        app()->forgetScopedInstances();

        config(['dubay.data_driver' => 'real', 'dubay.real_export_path' => $this->fixture('reduced')]);
        $this->artisan('dubay:validate-export')->expectsOutput('Exportação completa indisponível ou incompatível.')->assertExitCode(1);
        app()->forgetScopedInstances();

        config(['dubay.real_export_path' => $this->fixture('full')]);
        $this->artisan('dubay:validate-export')->expectsOutput('Estrutura da exportação completa validada.')->assertExitCode(0);
    }

    public function test_new_provider_scope_reads_atomic_replacements_without_mixing_publications(): void
    {
        $path = tempnam(storage_path('framework/testing'), 'dubay-synthetic-');
        $replacement = tempnam(storage_path('framework/testing'), 'dubay-synthetic-');
        $this->assertIsString($path);
        $this->assertIsString($replacement);

        try {
            $this->assertTrue(copy($this->fixture('full'), $path));
            config(['dubay.data_driver' => 'real', 'dubay.real_export_path' => $path]);
            $original = app(DubayDataProvider::class);
            $this->assertSame('2026-12-03T10:00:00.123456-03:00', $original->fetch('get_indicators')->payload['meta']['published_at']);

            $this->assertTrue(copy($this->fixture('reduced'), $replacement));
            $this->assertTrue(rename($replacement, $path));
            $this->assertSame(200, $original->fetch('get_units')->status);

            app()->forgetScopedInstances();
            $updated = app(DubayDataProvider::class);
            $this->assertSame(503, $updated->fetch('get_units')->status);
            $this->assertSame('2026-12-03T10:00:00-03:00', $updated->fetch('get_indicators')->payload['meta']['published_at']);

            file_put_contents($replacement, '{');
            $this->assertTrue(rename($replacement, $path));
            app()->forgetScopedInstances();
            $invalid = app(DubayDataProvider::class)->fetch('get_indicators');
            $this->assertSame(503, $invalid->status);
            $this->assertNull($invalid->payload['data']);
        } finally {
            foreach ([$path, $replacement] as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }
    }

    public function test_valid_empty_queries_are_distinct_from_unsupported_operations_and_filters(): void
    {
        $provider = new JsonRealDataProvider($this->fixture('full'));
        foreach ([['indicator_id' => 'I007'], ['month' => '2026-10'], ['unit_id' => 'outra_unidade']] as $filters) {
            $result = $provider->fetch('get_indicators', $filters);
            $this->assertSame(200, $result->status);
            $this->assertSame([], $result->payload['data']);
        }
        foreach ([['scope_id' => 'mock-group'], ['month' => '2026-13'], ['status' => []], ['professional_id' => 'test'], ['client_id' => 'test']] as $filters) {
            $result = $provider->fetch('get_indicators', $filters);
            $this->assertSame(400, $result->status);
            $this->assertSame('INVALID_FILTER', $result->payload['errors'][0]['code']);
        }
        foreach (['get_dashboard', 'get_insights', 'get_professionals', 'get_indicator_catalog'] as $operation) {
            $this->assertSame(503, $provider->fetch($operation)->status);
        }
        $this->assertSame(400, $provider->fetch('get_unknown')->status);
    }

    #[DataProvider('invalidExports')]
    public function test_invalid_exports_return_source_unavailable(?callable $change): void
    {
        $data = json_decode(file_get_contents($this->fixture('full')), flags: JSON_THROW_ON_ERROR);
        $path = tempnam(storage_path('framework/testing'), 'dubay-synthetic-');
        $this->assertIsString($path);

        try {
            $change?->__invoke($data);
            file_put_contents($path, $change === null ? '{' : json_encode($data, JSON_THROW_ON_ERROR));
            $result = (new JsonRealDataProvider($path))->fetch('get_indicators');
            $this->assertSame(503, $result->status);
            $this->assertNull($result->payload['data']);
            $this->assertSame('SOURCE_UNAVAILABLE', $result->payload['errors'][0]['code']);
        } finally {
            unlink($path);
        }
    }

    public static function invalidExports(): array
    {
        return [
            'invalid JSON' => [null],
            'unsupported version' => [fn ($data) => $data->versao = 2],
            'synthetic origin' => [fn ($data) => $data->origem = 'synthetic'],
            'row origin' => [fn ($data) => $data->indicadores_diarios[0]->origem = 'synthetic'],
            'invalid date' => [fn ($data) => $data->periodo->inicio = '2026-11-31'],
            'reversed period' => [fn ($data) => $data->periodo->inicio = '2026-12-03'],
            'period longer than publisher limit' => [fn ($data) => $data->periodo->inicio = '2025-11-30'],
            'row outside period' => [fn ($data) => $data->indicadores_diarios[0]->data_referencia = '2026-11-29'],
            'malformed publication timestamp' => [fn ($data) => $data->publicado_em = '2026-12-03'],
            'wrong collection timestamp' => [fn ($data) => $data->indicadores_diarios[0]->coletado_em = '2026-12-02T25:00:00-03:00'],
            'duplicate observation' => [fn ($data) => $data->indicadores_diarios[] = $data->indicadores_diarios[0]],
            'unknown unit' => [fn ($data) => $data->indicadores_diarios[0]->unidade = 'unidade_ausente'],
            'unknown indicator' => [fn ($data) => $data->indicadores_diarios[0]->indicador = 'I007'],
            'wrong source' => [fn ($data) => $data->indicadores_diarios[0]->fonte = 'total_recebimentos'],
            'unreconciled card totals' => [fn ($data) => $data->indicadores_diarios[2]->valor_centavos = 40],
            'ineligible status' => [fn ($data) => $data->indicadores_diarios[0]->estado = 'estimated'],
            'invalid cents' => [fn ($data) => $data->indicadores_diarios[0]->valor_centavos = 8.91],
            'null confirmed value' => [fn ($data) => $data->indicadores_diarios[0]->valor_centavos = null],
            'indicators is an object' => [fn ($data) => $data->indicadores_diarios = (object) []],
            'coverage is an object' => [fn ($data) => $data->cobertura = (object) []],
            'coverage outside period' => [fn ($data) => $data->cobertura[0]->data_referencia = '2026-12-03'],
            'invalid optional coverage field' => [fn ($data) => $data->cobertura[1]->quantidade = []],
        ];
    }
}
