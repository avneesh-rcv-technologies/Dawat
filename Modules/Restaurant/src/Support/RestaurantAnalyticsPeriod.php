<?php

namespace Modules\Restaurant\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class RestaurantAnalyticsPeriod
{
    public function __construct(
        public readonly string $period,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly string $timezone,
    ) {}

    public static function from(array $input, string $timezone, ?CarbonInterface $at = null): self
    {
        $today = ($at ? CarbonImmutable::instance($at)->setTimezone($timezone) : CarbonImmutable::now($timezone))->startOfDay();
        $period = $input['period'] ?? 'week';
        if ($period === 'custom' && (empty($input['date_from']) || empty($input['date_to']))) {
            throw ValidationException::withMessages(['date_from' => 'Select both start and end dates for a custom range.']);
        }
        [$start, $end] = match ($period) {
            'today' => [$today, $today],
            'week' => [$today->startOfWeek(CarbonInterface::MONDAY), $today],
            'month' => [$today->startOfMonth(), $today],
            'custom' => [CarbonImmutable::parse($input['date_from'], $timezone), CarbonImmutable::parse($input['date_to'], $timezone)],
            default => throw ValidationException::withMessages(['period' => 'Choose today, week, month or custom.']),
        };
        if ($end < $start || $start->diffInDays($end) > 365) {
            throw ValidationException::withMessages(['date_to' => 'Choose an ordered date range of 366 days or fewer.']);
        }
        if ($end->greaterThan($today)) {
            throw ValidationException::withMessages(['date_to' => 'The end date cannot be in the future.']);
        }

        return new self($period, $start->startOfDay(), $end->endOfDay(), $timezone);
    }

    public function bounds(): array
    {
        return [$this->start->setTimezone(config('app.timezone', 'UTC')), $this->end->setTimezone(config('app.timezone', 'UTC'))];
    }

    public function previous(): self
    {
        $days = (int) $this->start->diffInDays($this->end->startOfDay()) + 1;

        return new self('custom', $this->start->subDays($days), $this->start->subDay()->endOfDay(), $this->timezone);
    }

    public function metadata(): array
    {
        return ['period' => $this->period, 'date_from' => $this->start->toDateString(),
            'date_to' => $this->end->toDateString(), 'timezone' => $this->timezone];
    }
}
