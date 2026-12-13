<?php

namespace App\Services\DubayApi;

use ErrorException;
use JsonException;
use stdClass;
use TypeError;
use UnexpectedValueException;

final class JsonMockDataProvider implements DubayDataProvider
{
    private ?array $operations = null;

    private ?MockSchema $schema = null;

    private array $fixtures = [];

    public function __construct(private readonly string $root) {}

    public function fetch(string $operationId, array $filters = []): DubayResult
    {
        if (! app()->environment('local') && ! (app()->environment('staging') && config('dubay.homologation_enabled'))) {
            return $this->error(503, 'SOURCE_UNAVAILABLE', 'O mock Dubay está restrito aos ambientes de desenvolvimento e homologação habilitada.');
        }

        try {
            $this->operations ??= $this->loadOperations();
            $operation = $this->operations[$operationId] ?? null;
            if ($operation === null) {
                return $this->error(400, 'UNKNOWN_OPERATION', 'Operação ausente no contrato Dubay.');
            }
            $this->schema ??= new MockSchema($this->read('schemas/models.json', 'schemas', true)['$defs']);
            $parameters = array_column($operation['parameters'] ?? [], 'schema', 'name');
            foreach ($filters as $name => $value) {
                if (! isset($parameters[$name]) || ! $this->schema->accepts($value, $parameters[$name])) {
                    return $this->error(400, 'INVALID_FILTER', 'Filtro inválido para a operação.');
                }
            }
            if (isset($filters['date_from'], $filters['date_to']) && $filters['date_from'] > $filters['date_to']) {
                return $this->error(400, 'INVALID_FILTER', 'A data inicial deve anteceder ou coincidir com a final.');
            }

            [$status, $envelope] = $this->fixtures[$operationId] ??= $this->loadFixture($operation);
            $payload = get_object_vars($envelope);
            if ($filters && is_array($payload['data'])) {
                $payload['data'] = array_values(array_filter($payload['data'], fn ($row) => $this->matches($row, $filters)));
            }

            return new DubayResult($status, $this->normalize($payload));
        } catch (JsonException|UnexpectedValueException|ErrorException|TypeError $exception) {
            report($exception);

            return $this->error(503, 'SOURCE_UNAVAILABLE', 'Não foi possível ler ou validar o pacote oficial do mock.');
        }
    }

    private function loadOperations(): array
    {
        $spec = $this->read('openapi.yaml', '', true);
        $operations = [];
        foreach ($spec['paths'] ?? [] as $path) {
            $operation = $path['get'] ?? [];
            $id = $operation['operationId'] ?? null;
            if (! is_string($id) || isset($operations[$id]) || ! is_string($operation['x-data-file'] ?? null)
                || ! is_array($operation['responses'] ?? null) || ! is_array($operation['parameters'] ?? [])) {
                throw new UnexpectedValueException('Mapa de operações Dubay inválido.');
            }
            $operations[$id] = $operation;
        }
        if (! $operations) {
            throw new UnexpectedValueException('O OpenAPI Dubay não contém operações.');
        }

        return $operations;
    }

    private function loadFixture(array $operation): array
    {
        $file = $operation['x-data-file'];
        foreach ($operation['responses'] as $status => $response) {
            $media = $response['content']['application/json'];
            if (($media['examples']['fixtures']['externalValue'] ?? null) !== './'.$file) {
                continue;
            }

            $envelope = $this->read($file, 'data');
            $schema = $this->read($media['schema']['$ref'], 'schemas', true);
            if (($schema['type'] ?? null) !== 'object' || ! isset($schema['properties']['data'], $schema['properties']['meta'], $schema['properties']['errors'])
                || ! $this->schema->accepts($envelope, $schema)) {
                throw new UnexpectedValueException('Envelope incompatível com o schema da operação Dubay.');
            }
            if (($schema['properties']['data']['items']['$ref'] ?? null) === 'models.json#/$defs/indicators') {
                $this->validateIndicatorValues($envelope->data);
            }

            return [(int) $status, $envelope];
        }

        throw new UnexpectedValueException('Fixture sem resposta correspondente no OpenAPI Dubay.');
    }

    private function validateIndicatorValues(array $rows): void
    {
        $catalog = $this->fetch('get_indicator_catalog');
        if ($catalog->status !== 200) {
            throw new UnexpectedValueException('Catálogo de indicadores indisponível.');
        }
        $schemas = array_column($catalog->payload['data'], 'value_schema', 'id');
        foreach ($rows as $row) {
            $schema = $schemas[$row->indicator_id] ?? null;
            if ($schema === null || ! $this->schema->accepts($row->value, $schema)) {
                throw new UnexpectedValueException('Valor incompatível com o catálogo de indicadores.');
            }
        }
    }

    private function read(string $relative, string $directory, bool $associative = false): mixed
    {
        $root = realpath($this->root);
        $path = $root === false ? false : realpath($root.'/'.$relative);
        $prefix = $root.'/'.($directory === '' ? '' : $directory.'/');
        if ($path === false || ! str_starts_with($path, $prefix) || ! is_file($path) || ! is_readable($path)) {
            throw new UnexpectedValueException('Arquivo do contrato ausente ou fora do diretório permitido.');
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new UnexpectedValueException('Falha na leitura de arquivo do contrato.');
        }

        return json_decode($contents, $associative, flags: JSON_THROW_ON_ERROR);
    }

    private function matches(stdClass $row, array $filters): bool
    {
        foreach ($filters as $name => $value) {
            $matches = match ($name) {
                'month' => ($row->period->month ?? $row->month ?? null) === $value,
                'date_from' => $row->date >= $value,
                'date_to' => $row->date <= $value,
                default => ($row->{$name} ?? null) === $value,
            };
            if (! $matches) {
                return false;
            }
        }

        return true;
    }

    private function normalize(mixed $value): mixed
    {
        // Preserva objetos JSON vazios, distintos de listas vazias no envelope.
        if ($value instanceof stdClass && get_object_vars($value)) {
            $value = get_object_vars($value);
        }

        return is_array($value) ? array_map($this->normalize(...), $value) : $value;
    }

    private function error(int $status, string $code, string $message): DubayResult
    {
        return new DubayResult($status, [
            'data' => null,
            'meta' => ['dataset' => 'dubay_mock_v1', 'origin' => 'synthetic', 'currency' => 'BRL'],
            'errors' => [['code' => $code, 'message' => $message, 'retryable' => $status === 503]],
        ]);
    }
}
