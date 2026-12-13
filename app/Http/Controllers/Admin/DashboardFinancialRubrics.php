<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonImmutable;

final class DashboardFinancialRubrics
{
    private const RUBRICS = [
        'I083' => ['Cartão bruto', 'totais_cartao'],
        'I084' => ['Cartão líquido', 'totais_cartao'],
        'I085' => ['Taxas de cartão', 'totais_cartao'],
        'I088' => ['Recebimentos brutos', 'total_recebimentos'],
        'I089' => ['Recebimentos líquidos', 'total_recebimentos'],
        'I090' => ['Despesas diárias do relatório', 'total_despesas'],
    ];

    public static function months(?array $period): array
    {
        if ($period === null) {
            return [];
        }

        $first = CarbonImmutable::parse($period['from'])->startOfMonth();
        $last = CarbonImmutable::parse($period['to'])->startOfMonth();
        $months = [];
        for ($date = $last; $date >= $first; $date = $date->subMonth()) {
            $months[$date->format('Y-m')] = $date->format('m/Y');
        }

        return $months;
    }

    public static function prepare(string $month, array $payload, array $unitNames, array $publicationRows): array
    {
        $meta = $payload['meta'];
        $timezone = $meta['timezone'];
        $startOfMonth = CarbonImmutable::parse($month.'-01');
        $first = $startOfMonth->max(CarbonImmutable::parse($meta['period']['from']));
        $last = $startOfMonth->endOfMonth()->startOfDay()->min(CarbonImmutable::parse($meta['period']['to']));
        $days = [];
        for ($day = $last; $day >= $first; $day = $day->subDay()) {
            $days[$day->format('Y-m-d')] = $day->format('d/m/Y');
        }

        $observations = collect($payload['data'])->groupBy('unit_id');
        $coverage = isset($meta['source_coverage']) ? collect($meta['source_coverage'])->groupBy('unidade') : null;
        $latest = fn ($rows, string $key) => $rows->pluck($key)
            ->filter()->map(fn (string $timestamp) => CarbonImmutable::parse($timestamp))->max();
        $sourceLastValid = $latest(
            collect($publicationRows)->whereInStrict('unit_id', array_keys($unitNames)),
            'last_valid_collection_at',
        );

        $units = [];
        foreach ($unitNames as $id => $name) {
            $rows = $observations->get($id, collect());
            $daysWithValues = $rows->filter(fn (array $row) => is_int($row['value']))->countBy('indicator_id');
            $sources = $coverage?->get($id, collect())->groupBy('fonte');
            $records = $rows->groupBy('period.from')->map(fn ($daily) => $daily->keyBy('indicator_id')
                ->map(function (array $row) use ($timezone) {
                    $collected = $row['last_valid_collection_at'];
                    $attempt = $row['last_attempt_at'];
                    $row['collected'] = $collected === null ? null : self::time(CarbonImmutable::parse($collected), $timezone);
                    $row['attempt'] = $attempt === null || $attempt === $collected
                        ? null
                        : self::time(CarbonImmutable::parse($attempt), $timezone);

                    return $row;
                }));
            $headers = [];
            foreach (self::RUBRICS as $code => [$label, $source]) {
                $headers[$code] = [
                    'label' => $label,
                    'daysWithValues' => $daysWithValues->get($code, 0),
                    'sourceDays' => $sources?->get($source, collect())->unique('data_referencia')->count(),
                ];
            }

            $units[] = ['id' => $id, 'name' => $name, 'headers' => $headers, 'records' => $records];
        }

        return [
            'days' => $days,
            'units' => $units,
            'hasCoverage' => $coverage !== null,
            'published' => self::time(CarbonImmutable::parse($meta['published_at']), $timezone),
            'lastValid' => self::time($latest(collect($payload['data']), 'last_valid_collection_at'), $timezone),
            'lastAttempt' => self::time($latest(collect($payload['data']), 'last_attempt_at'), $timezone),
            'staleSince' => $sourceLastValid?->lt(now()->subHours(4)) ? self::time($sourceLastValid, $timezone) : null,
            'timezone' => $timezone,
        ];
    }

    private static function time(?CarbonImmutable $date, string $timezone): ?array
    {
        return $date === null ? null : [
            'iso' => $date->format('Y-m-d\TH:i:s.uP'),
            'label' => $date->setTimezone($timezone)->format('d/m/Y H:i:s'),
        ];
    }

    public static function currency(int $cents): string
    {
        $digits = str_pad(ltrim((string) $cents, '-'), 3, '0', STR_PAD_LEFT);
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', substr($digits, 0, -2));

        return 'R$ '.($cents < 0 ? '-' : '').$whole.','.substr($digits, -2);
    }
}
