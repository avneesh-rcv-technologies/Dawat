<?php

namespace Tests\Unit;

use Modules\Admin\Support\DashboardNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DashboardNumberTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_numbers_use_compact_units_without_redundant_zeroes(int|float $number, string $expected): void
    {
        self::assertSame($expected, DashboardNumber::compact($number));
    }

    public static function numbers(): array
    {
        return [
            [0, '0'], [12, '12'], [999, '999'], [1000, '1K'], [1250, '1.3K'],
            [1999, '2K'], [999949, '999.9K'], [999950, '1M'], [999999, '1M'],
            [1250000, '1.3M'], [2000000, '2M'], [999950000, '1B'],
            [2500000000, '2.5B'], [1000000000000, '1T'], [1e15, '1Q'], [1e18, '1Qi'],
            [-1250, '-1.3K'], [-0.1, '0'],
        ];
    }
}
