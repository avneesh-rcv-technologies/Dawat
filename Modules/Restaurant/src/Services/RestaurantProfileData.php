<?php

namespace Modules\Restaurant\Services;

use Modules\Restaurant\Models\Restaurant;

class RestaurantProfileData
{
    public static function settings(Restaurant $restaurant): array
    {
        return [
            'minimum_item_quantity' => RestaurantOrderLimits::minimum($restaurant),
            'maximum_item_quantity' => RestaurantOrderLimits::maximum($restaurant),
            'minimum_advance_notice_hours' => (int) ($restaurant->minimum_advance_notice_hours ?? RestaurantDeliveryPolicy::DEFAULT_MINIMUM_ADVANCE_NOTICE_HOURS),
            'delivery_radius_miles' => $restaurant->delivery_radius_miles,
            'delivery_cost_per_mile' => $restaurant->delivery_cost_per_mile ?? '0.00',
            'free_delivery_enabled' => (bool) $restaurant->free_delivery_enabled,
            'free_delivery_threshold' => $restaurant->free_delivery_threshold,
            'food_type' => $restaurant->food_type ?? 'all',
            'is_takeaway' => (bool) ($restaurant->is_takeaway ?? false),
            'is_delivery' => (bool) ($restaurant->is_delivery ?? false),
            'is_accepting_orders' => (bool) ($restaurant->is_accepting_orders ?? false),
            'order_time_limit' => $restaurant->order_time_limit ?? 48,
            'cancellation_time_limit' => $restaurant->cancellation_time_limit ?? 15,
            'allow_order_cancellation' => (bool) ($restaurant->allow_order_cancellation ?? false),
            'cancellable_statuses' => is_array($restaurant->cancellable_statuses)
                ? $restaurant->cancellable_statuses
                : (is_string($restaurant->cancellable_statuses) ? json_decode($restaurant->cancellable_statuses, true) : ($restaurant->cancellable_statuses ?? ['P', 'O', 'H'])),
        ];
    }

    public static function hours(array $hours): array
    {
        $orderedDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        $formatted = [];

        foreach ($orderedDays as $day) {
            $raw = $hours[$day] ?? [];
            $segments = is_array($raw) && ! empty($raw) && array_keys($raw) !== range(0, count($raw) - 1)
                ? [$raw]
                : (is_array($raw) ? $raw : []);

            $intervals = [];
            foreach ($segments as $segment) {
                $intervals[] = [
                    'open' => (bool) ($segment['open'] ?? false),
                    'from' => $segment['from'] ?? null,
                    'to' => $segment['to'] ?? null,
                ];
            }

            $formatted[$day] = [
                'open' => collect($intervals)->contains(fn ($segment) => ! empty($segment['open'])),
                'intervals' => $intervals,
            ];
        }

        return $formatted;
    }
}
