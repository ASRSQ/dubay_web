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

    public static function labels(): array
    {
        return array_map(fn (array $rubric) => $rubric[0], self::RUBRICS);
    }

    public static function prepare(
        string $month, array $payload, array $unitNames, ?array $range = null, ?string $indicator = null,
    ): array
    {
        $meta = $payload['meta'];
        $timezone = $meta['timezone'];
        $startOfMonth = CarbonImmutable::parse($month.'-01');
        $first = $startOfMonth->max(CarbonImmutable::parse($meta['period']['from']));
        $last = $startOfMonth->endOfMonth()->startOfDay()->min(CarbonImmutable::parse($meta['period']['to']));
        if ($range !== null) {
            $first = CarbonImmutable::parse($range['from']);
            $last = CarbonImmutable::parse($range['to']);
        }
        $days = [];
        for ($day = $last; $day >= $first; $day = $day->subDay()) {
            $days[$day->format('Y-m-d')] = $day->format('d/m/Y');
        }

        $rowsInScope = collect($payload['data'])->whereInStrict('unit_id', array_keys($unitNames));
        $rowsInRange = $rowsInScope->filter(fn (array $row) => isset($days[$row['period']['from']])
            && ($indicator === null || $indicator === $row['indicator_id']));
        $observations = $rowsInRange->groupBy('unit_id');
        $coverage = isset($meta['source_coverage'])
            ? collect($meta['source_coverage'])->filter(fn (array $row) => isset($days[$row['data_referencia']]))->groupBy('unidade')
            : null;
        $rubrics = $indicator === null ? self::RUBRICS : [$indicator => self::RUBRICS[$indicator]];
        $latest = fn ($rows, string $key) => $rows->pluck($key)
            ->filter()->map(fn (string $timestamp) => CarbonImmutable::parse($timestamp))->max();
        $sourceLastValid = $latest(
            $rowsInScope,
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
            foreach ($rubrics as $code => [$label, $source]) {
                $withValues = $rows->where('indicator_id', $code)->filter(fn (array $row) => is_int($row['value']));
                $headers[$code] = [
                    'label' => $label,
                    'totalCents' => $withValues->isEmpty() ? null : $withValues->sum('value'),
                    'confirmedDays' => $withValues->where('source_state', 'real')->count(),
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
            'lastValid' => self::time($latest($rowsInRange, 'last_valid_collection_at'), $timezone),
            'lastAttempt' => self::time($latest($rowsInRange, 'last_attempt_at'), $timezone),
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
