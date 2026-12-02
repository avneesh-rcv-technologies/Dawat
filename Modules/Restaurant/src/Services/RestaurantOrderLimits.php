<?php

namespace Modules\Restaurant\Services;

use Illuminate\Validation\ValidationException;
use Modules\Restaurant\Models\Restaurant;

class RestaurantOrderLimits
{
    public const DEFAULT_MINIMUM_ITEM_QUANTITY = 1;

    public const MINIMUM_MAXIMUM_QUANTITY = 100;

    public const MAXIMUM_ITEM_QUANTITY = 1000000;

    public const MAXIMUM_ORDER_AMOUNT = 100000;

    public static function minimum(Restaurant $restaurant): int
    {
        return self::DEFAULT_MINIMUM_ITEM_QUANTITY;
    }

    public static function rules(): array
    {
        return [
            'maximum_item_quantity' => ['bail', 'sometimes', 'required', 'numeric', 'integer', 'min:'.self::MINIMUM_MAXIMUM_QUANTITY, 'max:'.self::MAXIMUM_ITEM_QUANTITY],
        ];
    }

    public static function maximum(Restaurant $restaurant): int
    {
        return max(self::MINIMUM_MAXIMUM_QUANTITY, (int) ($restaurant->maximum_item_quantity ?? self::MAXIMUM_ITEM_QUANTITY));
    }

    public static function validateRange(Restaurant $restaurant, array $data): void
    {
        $maximum = (int) ($data['maximum_item_quantity'] ?? self::maximum($restaurant));
        if ($maximum < self::MINIMUM_MAXIMUM_QUANTITY) {
            throw ValidationException::withMessages([
                'maximum_item_quantity' => 'Maximum item quantity must be at least '.self::MINIMUM_MAXIMUM_QUANTITY.'.',
            ]);
        }
    }

    public static function assertQuantity(Restaurant $restaurant, int $quantity, ?int $guests = null, bool $perPerson = false): void
    {
        if ($perPerson && $quantity !== 1) {
            throw ValidationException::withMessages(['quantity' => 'For per-person catering, set quantity to 1 and enter the number of guests in guest_count.']);
        }
        $minimum = self::minimum($restaurant);
        $value = $perPerson ? (int) $guests : $quantity;
        if ($value < $minimum) {
            $field = $perPerson ? 'guest_count' : 'quantity';
            $unit = $perPerson ? 'guests' : 'units';
            $label = $perPerson ? 'guest count' : 'quantity';
            throw ValidationException::withMessages([$field => "This restaurant requires at least {$minimum} {$unit} per item. Please increase the {$label}."]);
        }
        $maximum = self::maximum($restaurant);
        if ($value > $maximum) {
            $field = $perPerson ? 'guest_count' : 'quantity';
            $unit = $perPerson ? 'guests' : 'units';
            $label = $perPerson ? 'guest count' : 'quantity';
            throw ValidationException::withMessages([$field => "This restaurant allows up to {$maximum} {$unit} per item. Please reduce the {$label}."]);
        }
    }

    public static function assertAmount(int|float|string $amount): void
    {
        $total = round((float) $amount, 2);
        if (! is_finite($total) || $total > self::MAXIMUM_ORDER_AMOUNT) {
            throw ValidationException::withMessages([
                'amount' => 'Order amount exceeds the maximum of 100,000. Please split your items into multiple smaller orders.',
            ]);
        }
    }
}
