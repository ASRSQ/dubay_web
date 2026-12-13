<?php

namespace App\Services\DubayApi;

use DateTimeImmutable;
use JsonException;
use stdClass;

final class RealExportSnapshot
{
    private const SOURCES = [
        'I083' => 'totais_cartao',
        'I084' => 'totais_cartao',
        'I085' => 'totais_cartao',
        'I088' => 'total_recebimentos',
        'I089' => 'total_recebimentos',
        'I090' => 'total_despesas',
    ];

    public static function read(string $path): stdClass|false
    {
        if (! str_starts_with($path, '/') || ! is_file($path) || ! is_readable($path)) {
            return false;
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            return false;
        }

        try {
            $snapshot = json_decode($contents, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return false;
        }

        if (! $snapshot instanceof stdClass || ($snapshot->versao ?? null) !== 1
            || ($snapshot->origem ?? null) !== 'appbarber' || ($snapshot->fuso ?? null) !== 'America/Fortaleza'
            || ! self::isTimestamp($snapshot->publicado_em ?? null) || ! self::validPeriod($snapshot->periodo ?? null)
            || ! is_array($snapshot->indicadores_diarios ?? null)) {
            return false;
        }

        $units = property_exists($snapshot, 'unidades') ? self::validateUnits($snapshot->unidades) : null;
        if ($units === false || ! self::validIndicators($snapshot, $units)
            || (property_exists($snapshot, 'cobertura') && ! self::validCoverage($snapshot, $units))) {
            return false;
        }

        return $snapshot;
    }

    public static function isUnitId(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && ! str_starts_with($value, 'mock-');
    }

    public static function isDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) {
            return false;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    public static function isTimestamp(mixed $value): bool
    {
        if (! is_string($value)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d+)?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/D', $value)
            || ! self::isDate(substr($value, 0, 10))) {
            return false;
        }
        $date = date_parse($value);

        return $date['warning_count'] === 0 && $date['error_count'] === 0;
    }

    private static function validPeriod(mixed $period): bool
    {
        return $period instanceof stdClass && self::isDate($period->inicio ?? null)
            && self::isDate($period->fim ?? null) && $period->inicio <= $period->fim
            && (new DateTimeImmutable($period->inicio))->diff(new DateTimeImmutable($period->fim))->days <= 365;
    }

    private static function validateUnits(mixed $rows): array|false
    {
        if (! is_array($rows)) {
            return false;
        }
        $units = [];
        foreach ($rows as $unit) {
            if (! $unit instanceof stdClass || ! self::isUnitId($unit->id ?? null)
                || ! is_string($unit->name ?? null) || trim($unit->name) === ''
                || ($unit->timezone ?? null) !== 'America/Fortaleza' || isset($units[$unit->id])) {
                return false;
            }
            $units[$unit->id] = true;
        }

        return $units;
    }

    private static function validRow(mixed $row, stdClass $period, ?array $units): bool
    {
        return $row instanceof stdClass && self::isUnitId($row->unidade ?? null)
            && ($units === null || isset($units[$row->unidade]))
            && self::isDate($row->data_referencia ?? null)
            && $row->data_referencia >= $period->inicio && $row->data_referencia <= $period->fim;
    }

    private static function validIndicators(stdClass $snapshot, ?array $units): bool
    {
        $seen = [];
        $cardTotals = [];
        foreach ($snapshot->indicadores_diarios as $row) {
            if (! self::validRow($row, $snapshot->periodo, $units)
                || ! is_string($row->indicador ?? null) || ! isset(self::SOURCES[$row->indicador])
                || ($row->fonte ?? null) !== self::SOURCES[$row->indicador]
                || ($row->origem ?? null) !== $snapshot->origem || ($row->granularidade ?? null) !== 'dia'
                || ! self::validObservation($row) || isset($seen[$row->unidade][$row->data_referencia][$row->indicador])) {
                return false;
            }
            $seen[$row->unidade][$row->data_referencia][$row->indicador] = true;
            if ($row->fonte === 'totais_cartao' && $row->valor_centavos !== null) {
                $cardTotals[$row->unidade][$row->data_referencia][$row->coletado_em][$row->indicador] = $row->valor_centavos;
            }
        }

        foreach ($cardTotals as $unit) {
            foreach ($unit as $day) {
                foreach ($day as $totals) {
                    if (isset($totals['I083'], $totals['I084'], $totals['I085'])
                        && $totals['I083'] !== $totals['I084'] + $totals['I085']) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    private static function validObservation(stdClass $row): bool
    {
        if (! property_exists($row, 'valor_centavos') || ! property_exists($row, 'coletado_em')
            || ! property_exists($row, 'ultima_tentativa_em')
            || ($row->ultima_tentativa_em !== null && ! self::isTimestamp($row->ultima_tentativa_em))) {
            return false;
        }
        if ($row->valor_centavos === null) {
            return $row->coletado_em === null && ($row->estado ?? null) === 'indisponivel';
        }
        if (! is_int($row->valor_centavos) || ! self::isTimestamp($row->coletado_em)) {
            return false;
        }
        $expectedState = match (true) {
            $row->coletado_em !== $row->ultima_tentativa_em => 'desatualizado',
            $row->data_referencia === substr($row->coletado_em, 0, 10) => 'real_parcial',
            default => 'real',
        };

        return ($row->estado ?? null) === $expectedState;
    }

    private static function validCoverage(stdClass $snapshot, ?array $units): bool
    {
        if (! is_array($snapshot->cobertura)) {
            return false;
        }
        foreach ($snapshot->cobertura as $row) {
            if (! self::validRow($row, $snapshot->periodo, $units)
                || ! is_string($row->fonte ?? null) || trim($row->fonte) === ''
                || ! property_exists($row, 'estado') || ($row->estado !== null && ! is_string($row->estado))
                || (isset($row->coletado_em) && ! self::isTimestamp($row->coletado_em))
                || (isset($row->quantidade) && ! is_int($row->quantidade))
                || (isset($row->observacao) && ! is_string($row->observacao))
                || ! self::validDuration($row->duracao_fonte_s ?? null)
                || ! self::validDuration($row->duracao_lote_s ?? null)) {
                return false;
            }
        }

        return true;
    }

    private static function validDuration(mixed $value): bool
    {
        return $value === null || is_int($value) || (is_float($value) && is_finite($value));
    }
}
