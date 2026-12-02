<?php

namespace Modules\Orders\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentSchedule
{
    /** Completion is allowed only once the customer's requested fulfilment time arrives. */
    public function completionError(DateTimeInterface|string|null $requestedAt, string $orderType, string $status): ?string
    {
        if ($status !== 'D' || empty($requestedAt)) {
            return null;
        }

        $timezone = config('app.timezone', 'UTC');
        $requested = CarbonImmutable::parse($requestedAt, $timezone)->setTimezone($timezone);
        if (! CarbonImmutable::now($timezone)->lessThan($requested)) {
            return null;
        }

        $fulfilment = $orderType === 'delivery' ? 'delivery' : 'pickup';

        return 'This order cannot be marked as completed before its scheduled '.$fulfilment
            .' time: '.$requested->format('d M Y, h:i A T').'.';
    }

    public function assertCanPrepare(array $schedule, DateTimeInterface|string $validatedAt): void
    {
        $now = CarbonImmutable::parse($validatedAt);
        if (CarbonImmutable::parse($schedule['preparation_starts_at'])->lessThan($now)) {
            $earliest = $now->addMinutes($schedule['estimated_delivery_minutes']);
            if ($earliest->second !== 0 || $earliest->microsecond !== 0) {
                $earliest = $earliest->startOfMinute()->addMinute();
            }
            throw ValidationException::withMessages([
                'preferred_delivery_date' => 'Allow enough time for preparation and travel. Select '
                    .$earliest->format('d M Y, h:i A T').' or later.',
            ]);
        }
    }

    /** The requested time is the fulfillment target, not the preparation start. */
    public function calculate(DateTimeInterface|string $requestedAt, string $orderType, int $preparationMinutes, int $travelMinutes, string $timezone): array
    {
        $target = $requestedAt instanceof DateTimeInterface
            ? CarbonImmutable::instance($requestedAt)->setTimezone($timezone)
            : CarbonImmutable::parse($requestedAt, $timezone)->setTimezone($timezone);
        $preparationMinutes = max(0, $preparationMinutes);
        $travelMinutes = strtolower($orderType) === 'delivery' ? max(0, $travelMinutes) : 0;
        $ready = $target->subMinutes($travelMinutes);

        return [
            'estimated_ready_time' => $ready->toIso8601String(),
            // Keep the existing field for pickup clients: it means ready for pickup.
            'estimated_delivery_time' => $target->toIso8601String(),
            'preparation_starts_at' => $ready->subMinutes($preparationMinutes)->toIso8601String(),
            'preparation_minutes' => $preparationMinutes,
            'travel_minutes' => $travelMinutes,
            'estimated_delivery_minutes' => $preparationMinutes + $travelMinutes,
        ];
    }
}
