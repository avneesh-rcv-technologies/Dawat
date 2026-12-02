<?php

namespace Modules\Restaurant\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class RestaurantAvailability
{
    public function isOpen($restaurant, ?CarbonInterface $at = null): bool
    {
        $at ??= now();
        if (! $restaurant || ! $restaurant->is_accepting_orders) {
            return false;
        }
        $holiday = collect($restaurant->holidays ?? [])->contains(function ($holiday) use ($at) {
            $date = data_get($holiday, 'date');

            return $date && Carbon::parse($date)->toDateString() === $at->toDateString();
        });

        return ! $holiday && ($this->todayHours($restaurant, $at)['open'] ?? false);
    }

    public function todayHours($restaurant, ?CarbonInterface $at = null): ?array
    {
        $at ??= now();
        $record = $restaurant?->hours;
        if (! $record) {
            return null;
        }
        $data = data_get($record, 'hours', $record);
        if (is_string($data)) {
            $data = json_decode($data, true);
        }
        if (! is_array($data)) {
            return null;
        }
        if (filter_var(data_get($record, 'is_open_whole_day', false), FILTER_VALIDATE_BOOLEAN)
            || filter_var($data['is_open_whole_day'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return ['day' => $at->format('l'), 'open' => true, 'from' => '00:00', 'to' => '23:59',
                'intervals' => [['from' => '00:00', 'to' => '23:59']]];
        }
        $intervals = $this->intervals($data, strtolower($at->format('l')));
        $matched = null;
        foreach ([0, -1] as $offset) {
            $day = $at->copy()->startOfDay()->addDays($offset);
            foreach ($this->intervals($data, strtolower($day->format('l'))) as $interval) {
                $from = $day->copy()->setTimeFromTimeString($interval['from']);
                $to = $day->copy()->setTimeFromTimeString($interval['to']);
                if ($to->lessThanOrEqualTo($from)) {
                    $to = $to->addDay();
                }
                if ($at->greaterThanOrEqualTo($from) && $at->lessThan($to)) {
                    $matched = $interval;
                }
            }
        }

        return ['day' => $at->format('l'), 'open' => $matched !== null,
            'from' => $matched['from'] ?? null, 'to' => $matched['to'] ?? null, 'intervals' => $intervals];
    }

    private function intervals(array $hours, string $day): array
    {
        $intervals = $hours[$day] ?? $hours[ucfirst($day)] ?? [];
        if (! is_array($intervals)) {
            return [];
        }
        if (isset($intervals['from']) || isset($intervals['open'])) {
            $intervals = [$intervals];
        }

        return array_values(array_filter($intervals, fn ($interval) => is_array($interval)
            && filter_var($interval['open'] ?? true, FILTER_VALIDATE_BOOLEAN)
            && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $interval['from'] ?? '')
            && preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $interval['to'] ?? '')));
    }
}
