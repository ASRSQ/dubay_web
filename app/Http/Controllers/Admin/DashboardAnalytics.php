<?php

namespace App\Http\Controllers\Admin;

final class DashboardAnalytics
{
    public static function prepare(string $month, array $history, array $monthly, array $units, array $professionals, array $indicators, ?string $unitId = null): array
    {
        $series = collect($history['data'])->where('period.month', '<=', $month)->sortBy('period.month')->keyBy('period.month');
        $selected = $series->get($month);
        $historyComplete = ($history['meta']['coverage'] ?? null) !== 'partial';
        $monthlyComplete = ($monthly['meta']['coverage'] ?? null) !== 'partial';
        $byScope = collect($monthly['data'])->keyBy('scope_id');
        $timeline = $series->map(fn (array $row, string $period) => [
            'label' => substr($period, 5).'/'.substr($period, 0, 4),
            'cents' => $historyComplete ? ($row['gross_cents'] ?? null) : null,
        ])->values()->all();

        $comparison = [];
        foreach ($units as $id => $label) {
            $row = $byScope->get($id);
            $comparison[] = ['label' => $label, 'cents' => $monthlyComplete ? ($row['gross_cents'] ?? null) : null];
        }

        $ranked = collect($professionals)->map(function (array $professional) use ($byScope, $units, $monthlyComplete) {
            $row = $byScope->get($professional['id']);

            return [
                'name' => $professional['label'],
                'unit' => $units[$professional['unit_id']] ?? $professional['unit_id'],
                'cents' => $monthlyComplete ? ($row['gross_cents'] ?? null) : null,
            ];
        })->sortBy([fn ($a, $b) => ($b['cents'] ?? PHP_INT_MIN) <=> ($a['cents'] ?? PHP_INT_MIN), ['name', 'asc']])->values();

        $previous = null;
        $position = null;
        $ranking = $ranked->map(function (array $row, int $index) use (&$previous, &$position) {
            if ($row['cents'] !== $previous) {
                $position = $index + 1;
                $previous = $row['cents'];
            }

            return $row + ['position' => $row['cents'] === null ? null : $position];
        })->all();

        $targets = [self::target($units[$unitId] ?? 'Grupo', $historyComplete ? $selected : null)];
        if ($unitId === null) {
            foreach ($units as $id => $label) {
                $targets[] = self::target($label, $monthlyComplete ? $byScope->get($id) : null);
            }
        }

        return [
            'timeline' => $timeline,
            'comparison' => $comparison,
            'composition' => self::composition($selected, $historyComplete, $indicators),
            'ranking' => $ranking,
            'targets' => $targets,
        ];
    }

    private static function composition(?array $row, bool $complete, array $indicators): array
    {
        $engines = [
            'recorrencia' => 'Recorrência',
            'avulso' => 'Avulso',
            'extra' => 'Extras',
            'produto' => 'Produtos',
        ];
        $values = $row['revenue_engines_cents'] ?? [];
        $gross = $row['gross_cents'] ?? null;
        $reconciled = $complete && is_int($gross) && count($engines) === count($values)
            && array_all(array_keys($engines), fn ($key) => is_int($values[$key] ?? null) && $values[$key] >= 0)
            && array_sum($values) === $gross;
        $mix = collect($indicators['data'])->firstWhere('indicator_id', 'I024');
        $mixAvailable = ($mix['status'] ?? null) === 'available' && ($indicators['meta']['coverage'] ?? null) !== 'partial';
        $items = [];
        foreach ($engines as $key => $label) {
            $items[] = [
                'label' => $label,
                'cents' => $values[$key] ?? null,
                'percent' => $reconciled && $gross > 0 && $mixAvailable ? ($mix['value'][$key]['actual_percent'] ?? null) : null,
            ];
        }

        return [
            'items' => $items,
            'chartable' => $reconciled && $gross > 0,
            'estimated' => $reconciled && $gross > 0 && $mixAvailable && ($mix['origin'] ?? null) === 'estimated',
            'mixSource' => $reconciled && $gross > 0 && $mixAvailable ? ($mix['appbarber_availability'] ?? null) : null,
            'tone' => $values && ! $reconciled ? 'partial' : 'unavailable',
            'notice' => match (true) {
                ! $values => 'Composição indisponível.',
                ! $reconciled => 'Composição parcial ou sem conciliação com o faturamento bruto.',
                $gross === 0 => 'Faturamento bruto igual a zero. Sem participação percentual para exibir.',
                default => null,
            },
        ];
    }

    private static function target(string $label, ?array $row): array
    {
        $percent = $row['target_attainment_percent'] ?? null;

        return [
            'label' => $label,
            'target' => $row['target_cents'] ?? null,
            'actual' => $row['gross_cents'] ?? null,
            'percent' => $percent,
            'fill' => $percent === null ? null : min(100, max(0, $percent)),
        ];
    }
}
