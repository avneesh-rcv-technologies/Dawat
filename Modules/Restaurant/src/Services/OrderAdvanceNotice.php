<?php

namespace Modules\Restaurant\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use Modules\Restaurant\Models\Restaurant;

class OrderAdvanceNotice
{
    public function parseSelection(string $date, string $time): CarbonImmutable
    {
        $value = $date.' '.$time;
        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d h:i A', $value, $this->timezone());
            if ($parsed && $parsed->format('Y-m-d h:i A') === $value) {
                return $parsed;
            }
        } catch (\Throwable $exception) {
            // Return the same validation response for malformed or impossible local times.
        }
        throw ValidationException::withMessages(['preferred_delivery_date' => 'Please select a valid delivery or pickup date and time.']);
    }

    public function assertAllowed(Restaurant $restaurant, mixed $scheduledAt, bool $required = false, ?CarbonInterface $at = null): void
    {
        $hours = $this->hours($restaurant);
        if ($scheduledAt === null || $scheduledAt === '') {
            if (! $required && $hours === 0) {
                return;
            }
            throw ValidationException::withMessages(['preferred_delivery_date' => 'Please select a delivery or pickup date and time before placing the order.']);
        }
        try {
            $scheduled = $scheduledAt instanceof DateTimeInterface
                ? CarbonImmutable::instance($scheduledAt)->setTimezone($this->timezone())
                : CarbonImmutable::parse($scheduledAt, $this->timezone());
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['preferred_delivery_date' => 'Please select a valid delivery or pickup date and time.']);
        }
        $now = $this->clock($at);
        if ($scheduled->lessThan($now->addRealHours($hours))) {
            $earliest = $this->earliest($restaurant, $now)->format('d M Y, h:i A T');
            $message = $hours > 0
                ? "Select {$earliest} or later ({$hours}h advance notice)."
                : "Please select a future delivery or pickup time: {$earliest} or later.";
            throw ValidationException::withMessages(['preferred_delivery_date' => $message]);
        }
    }

    public function policy(Restaurant $restaurant, ?CarbonInterface $at = null): array
    {
        $now = $this->clock($at);

        return [
            'minimum_advance_notice_hours' => $this->hours($restaurant),
            'earliest_delivery_at' => $this->earliest($restaurant, $now)->toIso8601String(),
            'server_time' => $now->toIso8601String(),
            'timezone' => $this->timezone(),
            'applies_to' => ['delivery', 'pickup'],
        ];
    }

    public function snapshot(Restaurant $restaurant, mixed $scheduledAt, bool $required = false, ?CarbonInterface $at = null): array
    {
        $now = $this->clock($at);
        $this->assertAllowed($restaurant, $scheduledAt, $required, $now);
        $hours = $this->hours($restaurant);
        $scheduled = $scheduledAt === null || $scheduledAt === '' ? null
            : ($scheduledAt instanceof DateTimeInterface ? CarbonImmutable::instance($scheduledAt) : CarbonImmutable::parse($scheduledAt, $this->timezone()));

        return [
            ...$this->policy($restaurant, $now),
            'scheduled_for' => $scheduled?->setTimezone($this->timezone())->toIso8601String(),
            'validated_at' => $now->toIso8601String(),
            'advance_notice_message' => $hours === 0 ? 'No advance notice required.'
                : 'Minimum advance notice: '.$hours.' '.($hours === 1 ? 'hour' : 'hours').'.',
        ];
    }

    private function earliest(Restaurant $restaurant, CarbonImmutable $now): CarbonImmutable
    {
        $earliest = $now->addRealHours($this->hours($restaurant));

        // Schedule inputs have minute precision; round up to an actually selectable time.
        return $earliest->second !== 0 || $earliest->microsecond !== 0 ? $earliest->startOfMinute()->addMinute() : $earliest;
    }

    private function hours(Restaurant $restaurant): int
    {
        return max(0, (int) ($restaurant->minimum_advance_notice_hours ?? RestaurantDeliveryPolicy::DEFAULT_MINIMUM_ADVANCE_NOTICE_HOURS));
    }

    private function clock(?CarbonInterface $at): CarbonImmutable
    {
        return $at ? CarbonImmutable::instance($at)->setTimezone($this->timezone()) : CarbonImmutable::now($this->timezone());
    }

    private function timezone(): string
    {
        return config('app.timezone', 'UTC');
    }
}
