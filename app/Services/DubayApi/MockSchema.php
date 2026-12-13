<?php

namespace App\Services\DubayApi;

use stdClass;

/** Validação local dos tipos e restrições presentes nos schemas do pacote v1. */
final readonly class MockSchema
{
    public function __construct(private array $models) {}

    public function accepts(mixed $value, array $schema): bool
    {
        if (isset($schema['$ref'])) {
            $ref = $schema['$ref'];
            if (! preg_match('~^(?:models\.json)?#/\$defs/(\w+)$~D', $ref, $match)) {
                return false;
            }

            return isset($this->models[$match[1]]) && $this->accepts($value, $this->models[$match[1]]);
        }
        if (isset($schema['anyOf'])) {
            return array_any($schema['anyOf'], fn ($option) => $this->accepts($value, $option));
        }
        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return false;
        }
        if (isset($schema['type']) && ! array_any((array) $schema['type'], fn ($type) => match ($type) {
            'object' => $value instanceof stdClass,
            'array' => is_array($value),
            'integer' => is_int($value),
            'number' => is_int($value) || is_float($value),
            'string' => is_string($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            default => false,
        })) {
            return false;
        }

        if ($value instanceof stdClass && isset($schema['properties'])) {
            $fields = get_object_vars($value);
            $properties = $schema['properties'];
            if (array_diff($schema['required'] ?? [], array_keys($fields))
                || (($schema['additionalProperties'] ?? true) === false && array_diff_key($fields, $properties))) {
                return false;
            }
            foreach (array_intersect_key($fields, $properties) as $key => $field) {
                if (! $this->accepts($field, $properties[$key])) {
                    return false;
                }
            }
        } elseif (is_array($value)) {
            return count($value) >= ($schema['minItems'] ?? 0)
                && count($value) <= ($schema['maxItems'] ?? PHP_INT_MAX)
                && (! isset($schema['items']) || array_all($value, fn ($item) => $this->accepts($item, $schema['items'])));
        } elseif (is_string($value)) {
            if (isset($schema['pattern']) && ! preg_match('~'.$schema['pattern'].'~D', $value)) {
                return false;
            }
            if (isset($schema['minLength']) && mb_strlen($value) < $schema['minLength']) {
                return false;
            }
            if (isset($schema['format'])) {
                $pattern = match ($schema['format']) {
                    'date' => '/^\d{4}-\d{2}-\d{2}$/D',
                    'date-time' => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/Di',
                    default => null,
                };
                if ($pattern === null || ! preg_match($pattern, $value)) {
                    return false;
                }
                $date = date_parse($value);

                return $date['warning_count'] === 0 && $date['error_count'] === 0;
            }
        }

        return true;
    }
}
