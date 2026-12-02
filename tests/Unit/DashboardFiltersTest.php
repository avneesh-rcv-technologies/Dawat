<?php

namespace Tests\Unit;

use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Support\DashboardFilters;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DashboardFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $container = new Container();
        Container::setInstance($container);
        $container->instance('config', new Repository(['app' => ['timezone' => 'UTC']]));
        $container->instance('validator', new Factory(new Translator(new ArrayLoader(), 'en'), $container));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($container);
        CarbonImmutable::setTestNow('2026-11-24 12:00:00 UTC');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);
        parent::tearDown();
    }

    public function test_default_range_is_thirty_inclusive_days(): void
    {
        $filters = DashboardFilters::from([], 'UTC');
        self::assertSame('2026-10-26', $filters->start->toDateString());
        self::assertSame('2026-11-24 23:59:59', $filters->end->format('Y-m-d H:i:s'));
        self::assertSame('all', $filters->fulfillment);
    }

    public function test_previous_period_has_the_same_number_of_calendar_days(): void
    {
        $filters = DashboardFilters::from(['period' => '7d'], 'Asia/Kolkata');
        [$start, $end] = $filters->previousBounds();
        self::assertSame('2026-11-10 18:30:00', $start->format('Y-m-d H:i:s'));
        self::assertSame('2026-11-17 18:29:59', $end->format('Y-m-d H:i:s'));
    }

    public function test_custom_range_respects_daylight_saving_boundaries(): void
    {
        $filters = DashboardFilters::from(['period' => 'custom', 'start_date' => '2026-03-08', 'end_date' => '2026-03-08'], 'America/New_York');
        [$start, $end] = $filters->bounds();
        self::assertSame('2026-03-08 05:00:00', $start->format('Y-m-d H:i:s'));
        self::assertSame('2026-03-09 03:59:59', $end->format('Y-m-d H:i:s'));
    }

    public function test_pickup_filter_and_single_day_range_are_preserved(): void
    {
        $filters = DashboardFilters::from(['period' => 'today', 'fulfillment' => 'takeaway'], 'UTC');
        self::assertSame('takeaway', $filters->fulfillment);
        self::assertSame('2026-11-24', $filters->start->toDateString());
        self::assertSame('2026-11-24', $filters->end->toDateString());
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(array $input): void
    {
        $this->expectException(ValidationException::class);
        DashboardFilters::from($input, 'UTC');
    }

    public function test_currency_filter_is_normalized_and_can_use_the_site_default(): void
    {
        self::assertSame('EUR', DashboardFilters::from(['currency' => 'eur'], 'UTC')->currency);
        self::assertSame('GBP', DashboardFilters::from([], 'UTC', 'GBP')->currency);
        self::assertSame('GBP', DashboardFilters::from(['currency' => ''], 'UTC', 'GBP')->currency);
    }

    public static function invalidFilters(): array
    {
        return [
            'invalid currency' => [['currency' => 'USD;invalid']],
            'unknown period' => [['period' => 'invalid']],
            'unknown fulfillment' => [['fulfillment' => 'invalid']],
            'missing dates' => [['period' => 'custom']],
            'invalid date' => [['period' => 'custom', 'start_date' => '2026-02-30', 'end_date' => '2026-03-01']],
            'inverted range' => [['period' => 'custom', 'start_date' => '2026-11-24', 'end_date' => '2026-11-20']],
            'excessive range' => [['period' => 'custom', 'start_date' => '2024-01-01', 'end_date' => '2026-01-01']],
            'future date' => [['period' => 'custom', 'start_date' => '2026-11-24', 'end_date' => '2026-11-25']],
        ];
    }
}
