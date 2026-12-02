<?php

namespace Modules\Restaurant\Support;

class KpiPercentageChange
{
    public static function direction(int|float|null $current, int|float|null $previous): string
    {
        return match (true) {
            $current === null || $previous === null => 'unavailable',
            $current == $previous => 'flat',
            $current > $previous => 'up',
            default => 'down',
        };
    }

    public static function between(int|float|null $current, int|float|null $previous): int|float
    {
        if ($current === null || $previous === null) {
            return 0;
        }
        if ($previous <= 0) {
            // Dashboard display convention for new activity; mathematical growth from zero is undefined.
            return $current > 0 ? 100 : 0;
        }

        return round(($current - $previous) / $previous * 100, 2);
    }
}
