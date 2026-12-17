<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonImmutable;

/** Daily chart series sourced only from dated financial observations and configured goals. */
final class DailyGoalChartData
{
    public static function prepare(
        array $observations,
        array $unitIds,
        string $professional,
        string $category,
        string $period,
        ?int $targetCents,
        array $weekdays,
        CarbonImmutable $today,
        ?string $rangeFrom = null,
        ?string $rangeTo = null,
    ): array {
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $period.'-01', 'America/Fortaleza');
        $end = $start->endOfMonth();
        $dates = [];
        $workDates = [];
        for ($date = $start; $date <= $end; $date = $date->addDay()) {
            $key = $date->toDateString();
            $dates[] = $key;
            if (in_array($date->dayOfWeekIso, $weekdays, true)) $workDates[] = $key;
        }

        $rowsByUnitDay = [];
        foreach ($observations as $row) {
            if (($row['indicator_id'] ?? null) !== 'I088') continue;
            $rowsByUnitDay[$row['unit_id']][$row['period']['from']] = [
                'value' => is_int($row['value'] ?? null) ? $row['value'] : null,
                'state' => $row['source_state'] ?? $row['status'] ?? 'unavailable',
                'collected' => $row['last_valid_collection_at'] ?? null,
            ];
        }

        $actualDaily = [];
        $actualByDate = [];
        $collectionStates = [];
        $from = $rangeFrom ?? $start->toDateString();
        $to = $rangeTo ?? $end->toDateString();
        foreach ($dates as $date) {
            $dayValues = [];
            $dayStates = [];
            foreach ($unitIds as $unitId) {
                if (! isset($rowsByUnitDay[$unitId][$date])) {
                    $dayValues[] = null;
                    $dayStates[] = 'no_collection';
                    continue;
                }
                $dayValues[] = $rowsByUnitDay[$unitId][$date]['value'];
                $dayStates[] = $rowsByUnitDay[$unitId][$date]['state'];
            }
            $completeDay = $unitIds !== [] && ! in_array(null, $dayValues, true);
            $actualByDate[$date] = $completeDay ? array_sum($dayValues) : null;
            $collectionStates[$date] = $completeDay
                ? (in_array('real_parcial', $dayStates, true) || in_array('partial', $dayStates, true) ? 'partial' : 'real')
                : (in_array('indisponivel', $dayStates, true) || in_array('unavailable', $dayStates, true) ? 'unavailable' : 'no_collection');
            $actualDaily[$date] = $date >= $from && $date <= $to ? $actualByDate[$date] : null;
        }

        // The daily export has no professional or pillar dimension. Never substitute unit totals.
        $scopeSupported = $professional === '' && $category === 'total';
        if (! $scopeSupported) {
            $actualDaily = array_fill_keys($dates, null);
            $actualByDate = array_fill_keys($dates, null);
            $collectionStates = array_fill_keys($dates, 'scope_unavailable');
        }

        $actualCumulative = [];
        $daily = [];
        $running = 0;
        $cumulativeKnown = true;
        $lastObserved = null;
        $lastCumulativeDate = null;
        foreach ($dates as $date) {
            $visible = $date >= $from && $date <= $to;
            $value = $actualByDate[$date];
            $daily[] = $visible ? $actualDaily[$date] : null;
            if ($date < $from && $scopeSupported && $cumulativeKnown) {
                if ($value === null) {
                    // A missing historical day makes the carry-in uncertain.
                    $cumulativeKnown = false;
                } else {
                    $running += $value;
                }
                $actualCumulative[] = null;
                continue;
            }
            if ($date > $to) {
                $actualCumulative[] = null;
                continue;
            }
            if ($value === null) {
                $cumulativeKnown = false;
                $actualCumulative[] = null;
                continue;
            }
            if ($cumulativeKnown) {
                $running += $value;
                $actualCumulative[] = $running;
                $lastCumulativeDate = $date;
            } else {
                $actualCumulative[] = null;
            }
            if ($visible) $lastObserved = $date;
        }

        $workDates = array_values(array_filter($workDates, fn (string $date) => $date <= $end->toDateString()));
        $planned = [];
        $required = [];
        $workCount = count($workDates);
        $hasCoverageGap = false;
        if ($lastObserved !== null) {
            foreach ($dates as $index => $date) {
                if ($date > $lastObserved) continue;
                if ($actualByDate[$date] === null) {
                    $hasCoverageGap = true;
                    break;
                }
            }
        }
        $knownAt = $hasCoverageGap ? $lastCumulativeDate : $lastObserved;
        $actualAtKnown = 0;
        if ($knownAt !== null) {
            foreach ($dates as $index => $date) {
                if ($date > $knownAt) break;
                if ($actualCumulative[$index] !== null) $actualAtKnown = $actualCumulative[$index];
            }
        }
        $requiredWorkDates = array_values(array_filter($workDates, fn (string $date) =>
            $date >= $today->toDateString()));
        $remainingWorkdays = count($requiredWorkDates);
        $remainingCents = $targetCents === null || $hasCoverageGap ? null : max(0, $targetCents - $actualAtKnown);
        $requiredDailyCents = $remainingCents !== null && $remainingWorkdays > 0 ? (int) ceil($remainingCents / $remainingWorkdays) : null;
        $goalReached = $targetCents !== null && ! $hasCoverageGap && $actualAtKnown >= $targetCents;

        foreach ($dates as $date) {
            $position = array_search($date, $workDates, true);
            $passedWorkdays = count(array_filter($workDates, fn (string $workDate) => $workDate <= $date));
            $planned[] = $targetCents !== null && $workCount > 0
                ? (int) round($targetCents * $passedWorkdays / $workCount)
                : null;
            $required[] = null;
            if ($knownAt !== null && $date >= $knownAt && $targetCents !== null && $remainingWorkdays > 0 && ! $goalReached) {
                $futureWorkdayPosition = count(array_filter($requiredWorkDates, fn (string $workDate) => $workDate <= $date));
                $required[array_search($date, $dates, true)] = $actualAtKnown + (int) round($remainingCents * $futureWorkdayPosition / $remainingWorkdays);
            }
        }

        $displayActual = $scopeSupported && $knownAt !== null && ! $hasCoverageGap;
        return [
            'labels' => array_map(fn (string $date) => CarbonImmutable::parse($date)->format('d/m'), $dates),
            'dates' => $dates,
            'actualDaily' => $daily,
            'actualCumulative' => $actualCumulative,
            'plannedCumulative' => $planned,
            'requiredCumulative' => $required,
            'states' => array_values($collectionStates),
            'scopeSupported' => $scopeSupported,
            'hasActual' => $displayActual,
            'lastObservedDate' => $lastObserved,
            'lastCumulativeDate' => $lastCumulativeDate,
            'hasCoverageGap' => $hasCoverageGap,
            'actualCents' => $displayActual ? $actualAtKnown : null,
            'targetCents' => $targetCents,
            'remainingCents' => $scopeSupported ? $remainingCents : null,
            'remainingWorkdays' => $remainingWorkdays,
            'requiredDailyCents' => $scopeSupported ? $requiredDailyCents : null,
            'goalReached' => $scopeSupported && $goalReached,
            'plannedWorkdays' => $workCount,
            'hasTarget' => $targetCents !== null,
            'todayIndex' => array_search($today->toDateString(), $dates, true),
            'dailyMetaLine' => $requiredDailyCents === null ? array_fill(0, count($dates), null) : array_map(
                fn (string $date) => in_array($date, $requiredWorkDates, true) ? $requiredDailyCents : null,
                $dates,
            ),
        ];
    }
}
