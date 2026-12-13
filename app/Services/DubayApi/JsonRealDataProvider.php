<?php

namespace App\Services\DubayApi;

use stdClass;

final class JsonRealDataProvider implements DubayDataProvider
{
    private const COVERAGE_FIELDS = [
        'unidade', 'data_referencia', 'fonte', 'estado', 'quantidade', 'coletado_em',
        'duracao_fonte_s', 'duracao_lote_s', 'observacao',
    ];

    private stdClass|false|null $snapshot = null;

    public function __construct(private readonly string $path) {}

    public function fetch(string $operationId, array $filters = []): DubayResult
    {
        switch ($operationId) {
            case 'get_units':
                if ($filters !== []) {
                    return $this->error(400, 'INVALID_FILTER', 'A consulta de unidades não aceita filtros.');
                }
                break;
            case 'get_indicators':
                if (! $this->validFilters($filters)) {
                    return $this->error(400, 'INVALID_FILTER', 'Filtro incompatível com a exportação de rubricas diárias.');
                }
                break;
            case 'get_dashboard':
            case 'get_insights':
            case 'get_professionals':
            case 'get_indicator_catalog':
                return $this->error(503, 'SOURCE_UNAVAILABLE', 'A operação não possui dados na exportação real.');
            default:
                return $this->error(400, 'UNKNOWN_OPERATION', 'Operação ausente no provedor de dados reais.');
        }

        $snapshot = $this->snapshot ??= RealExportSnapshot::read($this->path);
        if ($snapshot === false) {
            return $this->error(503, 'SOURCE_UNAVAILABLE', 'A exportação real está ausente, ilegível ou inválida.', retryable: true);
        }

        $meta = [
            'dataset' => 'dubay_real_v1',
            'origin' => $snapshot->origem,
            'currency' => 'BRL',
            'schema_version' => $snapshot->versao,
            'timezone' => $snapshot->fuso,
            'published_at' => $snapshot->publicado_em,
            'period' => ['from' => $snapshot->periodo->inicio, 'to' => $snapshot->periodo->fim],
        ];
        if ($operationId === 'get_units') {
            if (! isset($snapshot->unidades)) {
                return $this->error(503, 'SOURCE_UNAVAILABLE', 'A exportação real não contém catálogo de unidades.');
            }

            return $this->success(array_map(
                fn (stdClass $row) => ['id' => $row->id, 'name' => $row->name, 'timezone' => $row->timezone],
                $snapshot->unidades,
            ), $meta);
        }

        if (isset($snapshot->cobertura)) {
            $fields = array_flip(self::COVERAGE_FIELDS);
            $meta['source_coverage'] = [];
            foreach ($snapshot->cobertura as $row) {
                if ($this->matchesScope($row, $filters)) {
                    $meta['source_coverage'][] = array_intersect_key(get_object_vars($row), $fields);
                }
            }
        }

        $data = [];
        foreach ($snapshot->indicadores_diarios as $row) {
            $status = match ($row->estado) {
                'indisponivel' => 'unavailable',
                'real_parcial' => 'partial',
                default => 'available',
            };
            if ($this->matchesScope($row, $filters) && ($filters['indicator_id'] ?? $row->indicador) === $row->indicador
                && ($filters['status'] ?? $status) === $status) {
                $data[] = $this->indicator($row, $status);
            }
        }

        return $this->success($data, $meta);
    }

    private function validFilters(array $filters): bool
    {
        foreach ($filters as $key => $value) {
            $valid = match ($key) {
                'unit_id', 'scope_id' => RealExportSnapshot::isUnitId($value),
                'month' => is_string($value) && preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $value),
                'indicator_id' => is_string($value) && preg_match('/^I0(?:0[1-9]|[1-8][0-9]|9[01])$/D', $value),
                'status' => in_array($value, ['available', 'partial', 'unavailable'], true),
                default => false,
            };
            if (! $valid) {
                return false;
            }
        }

        return true;
    }

    private function matchesScope(stdClass $row, array $filters): bool
    {
        return ($filters['unit_id'] ?? $row->unidade) === $row->unidade
            && ($filters['scope_id'] ?? $row->unidade) === $row->unidade
            && ($filters['month'] ?? substr($row->data_referencia, 0, 7)) === substr($row->data_referencia, 0, 7);
    }

    private function indicator(stdClass $row, string $status): array
    {
        return [
            'indicator_id' => $row->indicador,
            'scope_id' => $row->unidade,
            'unit_id' => $row->unidade,
            'professional_id' => null,
            'client_id' => null,
            'period' => [
                'month' => substr($row->data_referencia, 0, 7),
                'from' => $row->data_referencia,
                'to' => $row->data_referencia,
            ],
            'value' => $row->valor_centavos,
            'status' => $status,
            'origin' => $row->origem,
            'appbarber_availability' => 'DIRETO',
            'reason' => match ($row->estado) {
                'indisponivel' => 'sem_valor_confirmado',
                'desatualizado' => 'desatualizado',
                default => null,
            },
            'source' => $row->fonte,
            'source_state' => $row->estado,
            'granularity' => $row->granularidade,
            'last_valid_collection_at' => $row->coletado_em,
            'last_attempt_at' => $row->ultima_tentativa_em,
        ];
    }

    private function success(array $data, array $meta): DubayResult
    {
        return new DubayResult(200, ['data' => $data, 'meta' => $meta, 'errors' => []]);
    }

    private function error(int $status, string $code, string $message, bool $retryable = false): DubayResult
    {
        return new DubayResult($status, [
            'data' => null,
            'meta' => ['dataset' => 'dubay_real_v1', 'origin' => null, 'currency' => 'BRL'],
            'errors' => [['code' => $code, 'message' => $message, 'retryable' => $retryable]],
        ]);
    }
}
