<?php

namespace Tests\Unit;

use App\Services\DubayApi\DubayDataProvider;
use App\Services\DubayApi\JsonMockDataProvider;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class JsonMockDataProviderTest extends TestCase
{
    private string $root;

    private DubayDataProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->detectEnvironment(fn () => 'local');
        $this->root = storage_path('app/dubay_mock_api');
        $this->provider = $this->app->make(DubayDataProvider::class);
    }

    private function fixture(string $file): array
    {
        return json_decode(file_get_contents($this->root.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_operations_and_scenario_statuses_match_the_official_files(): void
    {
        $spec = $this->fixture('openapi.yaml');
        $statuses = array_column($this->fixture('data/scenario_index.json')['data'], 'http_status', 'route');
        foreach ($spec['paths'] as $route => ['get' => $operation]) {
            $id = $operation['operationId'];
            // O envelope completo de indicadores é grande. Confere-se um recorte abaixo.
            $filters = $id === 'get_indicators' ? ['indicator_id' => 'I021', 'month' => '2025-12', 'scope_id' => 'mock-group'] : [];
            $result = $this->provider->fetch($id, $filters);
            $expected = $this->fixture($operation['x-data-file']);
            if ($filters) {
                $expected['data'] = array_values(array_filter($expected['data'], fn ($r) => $r['indicator_id'] === 'I021'
                    && $r['period']['month'] === '2025-12' && $r['scope_id'] === 'mock-group'));
            }
            $this->assertSame($statuses[$route] ?? 200, $result->status, $id);
            $this->assertSame($expected, $result->payload, $id);
        }
    }

    public function test_combined_filters_and_inclusive_dates_return_only_matching_rows(): void
    {
        $rows = $this->fixture('data/appointments.json')['data'];
        $reference = $rows[0];
        $filters = [
            'unit_id' => $reference['unit_id'],
            'professional_id' => $reference['professional_id'],
            'client_id' => $reference['client_id'],
            'status' => $reference['status'],
            'date_from' => $reference['date'],
            'date_to' => $reference['date'],
        ];
        $expected = array_values(array_filter($rows, fn ($r) => $r['date'] === $reference['date']
            && $r['unit_id'] === $reference['unit_id'] && $r['professional_id'] === $reference['professional_id']
            && $r['client_id'] === $reference['client_id'] && $r['status'] === $reference['status']));
        $this->assertSame($expected, $this->provider->fetch('get_appointments', $filters)->payload['data']);

        $commissions = $this->fixture('data/commissions.json')['data'];
        $this->assertSame(array_values(array_filter($commissions, fn ($r) => $r['month'] === '2025-02')),
            $this->provider->fetch('get_commissions', ['month' => '2025-02'])->payload['data']);
        $catalog = $this->provider->fetch('get_indicator_catalog', ['id' => 'I021']);
        $this->assertSame(['I021'], array_column($catalog->payload['data'], 'id'));
    }

    public function test_invalid_filters_and_unknown_operations_are_distinct_from_valid_empty_queries(): void
    {
        foreach ([
            ['get_insights', ['month' => '2025-12']],
            ['get_indicators', ['indicator_id' => 'I092']],
            ['get_indicators', ['month' => '2025-13']],
            ['get_indicators', ['scope_id' => ['mock-group']]],
            ['get_indicators', ['scope_id' => "mock-group\n"]],
            ['get_appointments', ['status' => 'open']],
            ['get_appointments', ['date_from' => '2025-02-30']],
            ['get_appointments', ['date_from' => '2025-02-02', 'date_to' => '2025-02-01']],
            ['unknown', []],
        ] as [$operation, $filters]) {
            $result = $this->provider->fetch($operation, $filters);
            $this->assertSame(400, $result->status);
            $this->assertNull($result->payload['data']);
            $this->assertFalse($result->payload['errors'][0]['retryable']);
        }

        $empty = $this->provider->fetch('get_dashboard', ['scope_id' => 'mock-no-such-group']);
        $this->assertSame(200, $empty->status);
        $this->assertSame([], $empty->payload['data']);
        $this->assertSame([], $empty->payload['errors']);
        $error = $this->provider->fetch('get_query_error');
        $this->assertSame(503, $error->status);
        $this->assertNull($error->payload['data']);
        $this->assertTrue($error->payload['errors'][0]['retryable']);
    }

    public function test_invalid_files_and_indicator_values_return_source_errors(): void
    {
        Exceptions::fake();
        $temp = sys_get_temp_dir().'/dubay-test-'.bin2hex(random_bytes(8));
        try {
            File::makeDirectory($temp.'/data', 0700, true);
            File::copyDirectory($this->root.'/schemas', $temp.'/schemas');
            File::copy($this->root.'/openapi.yaml', $temp.'/openapi.yaml');
            $unitsFile = $temp.'/data/units.json';

            foreach ([null, '{', '{"data":{},"meta":{},"errors":[]}', '{"data":[{}],"meta":{"dataset":"dubay_mock_v1","origin":"synthetic","currency":"BRL"},"errors":[]}'] as $invalid) {
                if ($invalid !== null) {
                    File::put($unitsFile, $invalid);
                }
                $result = (new JsonMockDataProvider($temp))->fetch('get_units');
                $this->assertSame(503, $result->status);
                $this->assertNull($result->payload['data']);
            }
            File::delete($unitsFile);
            File::copy($this->root.'/data/units.json', $temp.'/outside-data.json');
            symlink($temp.'/outside-data.json', $unitsFile);
            $this->assertSame(503, (new JsonMockDataProvider($temp))->fetch('get_units')->status);

            File::copy($this->root.'/data/indicator_catalog.json', $temp.'/data/indicator_catalog.json');
            $sample = $this->fixture('data/scenarios/unavailable_indicator.json');
            $sample['data'][0] = array_replace($sample['data'][0], [
                'indicator_id' => 'I021', 'value' => 1.5, 'status' => 'available', 'origin' => 'synthetic', 'reason' => null,
            ]);
            File::put($temp.'/data/indicators.json', json_encode($sample, JSON_THROW_ON_ERROR));
            $this->assertSame(503, (new JsonMockDataProvider($temp))->fetch('get_indicators')->status);

            File::put($temp.'/schemas/indicators.json', '{}');
            $this->assertSame(503, (new JsonMockDataProvider($temp))->fetch('get_indicators')->status);
            File::put($temp.'/openapi.yaml', '{"paths":{}}');
            $this->assertSame(503, (new JsonMockDataProvider($temp))->fetch('get_units')->status);
        } finally {
            File::deleteDirectory($temp);
        }
    }

    public function test_mock_refuses_to_serve_cached_data_outside_local(): void
    {
        $this->assertSame(200, $this->provider->fetch('get_units')->status);
        $this->app->detectEnvironment(fn () => 'production');
        $result = $this->provider->fetch('get_units');
        $this->assertSame(503, $result->status);
        $this->assertNull($result->payload['data']);
    }
}
