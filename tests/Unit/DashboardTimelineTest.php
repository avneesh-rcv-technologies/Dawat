<?php

namespace Tests\Unit;

use Carbon\CarbonImmutable;
use Modules\Admin\Support\DashboardFilters;
use Modules\Admin\Support\DashboardTimeline;
use PHPUnit\Framework\TestCase;

class DashboardTimelineTest extends TestCase
{
    private function filters(string $start, string $end): DashboardFilters
    {
        return new DashboardFilters('custom', 'all', CarbonImmutable::parse($start, 'UTC'), CarbonImmutable::parse($end, 'UTC')->endOfDay(), 'UTC');
    }

    public function test_daily_timeline_includes_empty_days_and_both_boundaries(): void
    {
        $timeline = DashboardTimeline::seed($this->filters('2026-01-01', '2026-01-03'), ['revenue'=>0]);
        self::assertSame('day', $timeline['unit']);
        self::assertSame(['2026-01-01','2026-01-02','2026-01-03'], array_keys($timeline['points']));
        self::assertSame(0, array_sum(array_column($timeline['points'], 'revenue')));
    }

    public function test_weekly_timeline_keeps_the_partial_first_week(): void
    {
        $timeline = DashboardTimeline::seed($this->filters('2026-01-07','2026-03-01'), ['count'=>0]);
        self::assertSame('week', $timeline['unit']);
        self::assertSame('2026-01-05', array_key_first($timeline['points']));
        self::assertSame('2026-02-23', array_key_last($timeline['points']));
    }

    public function test_long_ranges_use_monthly_buckets(): void
    {
        $timeline = DashboardTimeline::seed($this->filters('2026-01-01','2026-12-31'), ['paid'=>0]);
        self::assertSame('month', $timeline['unit']);
        self::assertCount(12, $timeline['points']);
    }
}
