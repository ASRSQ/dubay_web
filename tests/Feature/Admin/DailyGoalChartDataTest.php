<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\DailyGoalChartData;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class DailyGoalChartDataTest extends TestCase
{
    public function test_daily_receipts_are_scoped_by_unit_and_missing_days_break_the_cumulative_projection(): void
    {
        $rows = [
            $this->row('2026-12-01', 10000),
            $this->row('2026-12-02', 20000),
            $this->row('2026-12-03', null, 'indisponivel'),
            $this->row('2026-12-04', 5000),
        ];
        $result = DailyGoalChartData::prepare(
            $rows, ['santa_quiteria'], '', 'total', '2026-12', 100000,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-04', 'America/Fortaleza'),
            '2026-12-01', '2026-12-04',
        );

        self::assertSame(10000, $result['actualCumulative'][0]);
        self::assertSame(30000, $result['actualCumulative'][1]);
        self::assertNull($result['actualCumulative'][2]);
        self::assertNull($result['actualCumulative'][3]);
        self::assertSame(5000, $result['actualDaily'][3]);
        self::assertTrue($result['hasCoverageGap']);
        self::assertNull($result['remainingCents']);
        self::assertNull($result['requiredDailyCents']);
    }

    public function test_professional_or_pillar_scope_never_reuses_unit_daily_receipts(): void
    {
        $result = DailyGoalChartData::prepare(
            [$this->row('2026-12-01', 10000)], ['santa_quiteria'], 'santa_quiteria:42', 'total', '2026-12', 100000,
            [1, 2, 3, 4, 5, 6], CarbonImmutable::parse('2026-12-01', 'America/Fortaleza'),
        );
        self::assertFalse($result['scopeSupported']);
        self::assertNull($result['actualCents']);
        self::assertSame(100000, $result['targetCents']);
        self::assertNull($result['actualDaily'][0]);

        $pillar = DailyGoalChartData::prepare(
            [$this->row('2026-12-01', 10000)], ['santa_quiteria'], '', 'extras', '2026-12', 100000,
            [1, 2, 3, 4, 5, 6], CarbonImmutable::parse('2026-12-01', 'America/Fortaleza'),
        );
        self::assertFalse($pillar['scopeSupported']);
        self::assertNull($pillar['actualDaily'][0]);
    }

    public function test_remaining_workdays_exclude_past_days_and_include_today_when_scheduled(): void
    {
        $rows = [];
        for ($day = 1; $day <= 17; $day++) $rows[] = $this->row(sprintf('2026-12-%02d', $day), 100);
        $result = DailyGoalChartData::prepare(
            $rows, ['santa_quiteria'], '', 'total', '2026-12', 100000,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-17', 'America/Fortaleza'),
        );
        self::assertSame(11, $result['remainingWorkdays']);
        self::assertSame((int) ceil((100000 - 1700) / 11), $result['requiredDailyCents']);
    }

    public function test_reached_goal_and_expired_goal_period_never_divide_by_zero(): void
    {
        $rows = [];
        for ($day = 1; $day <= 30; $day++) $rows[] = $this->row(sprintf('2026-12-%02d', $day), 100);
        $reached = DailyGoalChartData::prepare(
            $rows, ['santa_quiteria'], '', 'total', '2026-12', 1000,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-30', 'America/Fortaleza'),
        );
        self::assertTrue($reached['goalReached']);
        self::assertSame(0, $reached['remainingCents']);
        self::assertSame(0, $reached['requiredDailyCents']);

        $ended = [];
        for ($day = 1; $day <= 31; $day++) $ended[] = $this->row(sprintf('2026-12-%02d', $day), 0);
        $expired = DailyGoalChartData::prepare(
            $ended, ['santa_quiteria'], '', 'total', '2026-12', 1000,
            [1, 2, 3], CarbonImmutable::parse('2026-12-31', 'America/Fortaleza'),
        );
        self::assertSame(0, $expired['remainingWorkdays']);
        self::assertSame(1000, $expired['remainingCents']);
        self::assertNull($expired['requiredDailyCents']);
    }

    public function test_aggregate_estimate_is_divided_over_elapsed_workdays_without_claiming_daily_receipts(): void
    {
        $result = DailyGoalChartData::prepare(
            [], ['santa_quiteria'], '', 'total', '2026-12', 20000,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-04', 'America/Fortaleza'),
            '2026-12-01', '2026-12-20', 10001,
        );

        self::assertTrue($result['chartIsEstimated']);
        self::assertSame(4, $result['elapsedWorkdays']);
        self::assertSame([2501, 2500, 2500, 2500], array_slice($result['chartDaily'], 0, 4));
        self::assertSame(10001, array_sum(array_slice($result['chartDaily'], 0, 4)));
        self::assertSame(10001, $result['referenceCents']);
        self::assertNull($result['actualCents']);
        self::assertSame(9999, $result['remainingCents']);
        self::assertSame('estimated_distribution', $result['states'][0]);
    }

    public function test_scoped_aggregate_estimate_does_not_use_unit_daily_receipts_for_a_professional(): void
    {
        $result = DailyGoalChartData::prepare(
            [$this->row('2026-12-01', 80000)], ['santa_quiteria'], 'santa_quiteria:42', 'total', '2026-12', 20000,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-04', 'America/Fortaleza'),
            '2026-12-01', '2026-12-20', 9000,
        );

        self::assertFalse($result['scopeSupported']);
        self::assertTrue($result['chartIsEstimated']);
        self::assertSame(9000, $result['referenceCents']);
        self::assertNull($result['actualDaily'][0]);
        self::assertNotSame(80000, $result['chartDaily'][0]);
    }

    public function test_real_daily_values_are_not_replaced_by_an_aggregate_estimate(): void
    {
        $result = DailyGoalChartData::prepare(
            [$this->row('2026-12-01', 2400)], ['santa_quiteria'], '', 'total', '2026-12', null,
            [1, 2, 3, 4, 5], CarbonImmutable::parse('2026-12-04', 'America/Fortaleza'),
            '2026-12-01', '2026-12-20', 10001,
        );

        self::assertFalse($result['chartIsEstimated']);
        self::assertSame(2400, $result['chartDaily'][0]);
        self::assertNull($result['chartDaily'][1]);
    }

    private function row(string $date, ?int $value, string $state = 'real'): array
    {
        return [
            'indicator_id' => 'I088', 'unit_id' => 'santa_quiteria',
            'period' => ['from' => $date, 'to' => $date], 'value' => $value,
            'source_state' => $state, 'status' => $state,
        ];
    }
}
