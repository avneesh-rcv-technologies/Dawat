<?php

namespace Modules\Orders\Services;

use Modules\FoodManagements\Models\FoodItem;
use Modules\Orders\Models\Order;
use Modules\Orders\Models\OrderItem;

class OrderPresentationService
{
    public function estimatedTravelMinutes(Order $order): ?int
    {
        if ($order->order_type !== 'delivery') {
            return null;
        }
        $snapshot = $order->schedule_policy_snapshot;
        if (isset($snapshot['travel_minutes'])) {
            return max(0, (int) $snapshot['travel_minutes']);
        }
        // Older orders stored preparation + travel together. Only zero distance
        // lets us recover travel without guessing the historical preparation time.
        return $order->delivery_distance_miles !== null && (float) $order->delivery_distance_miles === 0.0 ? 0 : null;
    }

    public function statusHistory(Order $order): array
    {
        return $order->statusHistories->map(fn ($history) => [
            'id' => $history->id,
            'old_status' => $history->old_status,
            'new_status' => $history->new_status,
            'status_name' => \Modules\Orders\Enums\OrderStatus::fromCode($history->new_status)?->label() ?? $history->new_status,
            'reason' => $history->reason,
            'created_at' => $history->created_at?->toIso8601String(),
        ])->all();
    }

    public function item(OrderItem $item): array
    {
        return [
            ...app(\Modules\FoodManagements\Services\AllergenNotice::class)->forOrderItem($item),
            'id' => $item->id, 'item_id' => $item->item_id, 'item_type' => $item->item_type,
            'name' => $item->item_name, 'item_name' => $item->item_name,
            'average_rating' => $item->item instanceof FoodItem ? (float) ($item->item->average_rating ?? 0) : null,
            'rating_count' => $item->item instanceof FoodItem ? (int) ($item->item->rating_count ?? 0) : 0,
            'quantity' => (int) $item->quantity, 'price' => $item->price, 'unit_price' => $item->price,
            'total_price' => $item->total_price, 'subtotal' => $item->total_price,
            'serving_option_id' => $item->serving_option_id, 'serve_type' => $item->serve_type,
            'serving_name' => $item->serving_name, 'guest_count' => $item->guest_count,
            'selected_option_snapshot' => $item->selected_option_snapshot,
            'tax_rate' => $item->tax_rate, 'tax_amount' => $item->getTaxAmount(),
            'discount_amount' => $item->discount_amount ?? '0.00',
            'final_price' => $item->final_price ?? number_format((float) $item->total_price + ($item->is_tax_inclusive ? 0 : $item->getTaxAmount()), 2, '.', ''),
            'is_tax_inclusive' => $item->is_tax_inclusive, 'tax_breakdown' => $item->tax_breakdown,
            'delivery_fee' => $item->delivery_fee, 'estimated_delivery_minutes' => $item->estimated_delivery_minutes,
            'estimated_delivery_at' => $item->estimated_delivery_at,
            'selected_options' => $item->selected_options, 'special_instructions' => $item->special_instructions,
        ];
    }

    public function pricing(Order $order): array
    {
        return [
            'subtotal' => (float) $order->subtotal, 'tax' => (float) $order->tax,
            'delivery_fee' => (float) $order->delivery_fee, 'service_charge' => (float) $order->service_charge,
            'discount' => (float) $order->discount, 'total' => (float) $order->total,
            'is_tax_inclusive' => $order->is_tax_inclusive, 'tax_breakdown' => $order->tax_breakdown,
            'discount_breakdown' => $order->discount_breakdown,
        ];
    }

    public function notices(Order $order): array
    {
        $snapshot = $order->schedule_policy_snapshot;
        $notice = app(\Modules\FoodManagements\Services\AllergenNotice::class);

        return [
            'schedule_policy_snapshot' => $snapshot,
            'estimated_ready_time' => $snapshot['estimated_ready_time'] ?? null,
            'estimated_travel_minutes' => $this->estimatedTravelMinutes($order),
            'preparation_starts_at' => $snapshot['preparation_starts_at'] ?? null,
            'minimum_advance_notice_hours' => $snapshot['minimum_advance_notice_hours'] ?? null,
            'advance_notice_message' => $snapshot['advance_notice_message'] ?? 'Advance-notice policy was not recorded for this order.',
            'allergen_summary' => $order->allergen_summary_snapshot
                ?? $notice->summary($order->items->map(fn ($line) => $notice->forOrderItem($line))),
        ];
    }

    public function metadata(Order $order): array
    {
        return [
            ...$this->notices($order),
            'currency_code' => $order->currency, 'event_guest_count' => $order->event_guest_count,
            'delivery_distance_miles' => $order->delivery_distance_miles,
            'estimated_delivery_minutes' => $order->estimated_delivery_minutes,
            'preferred_delivery_date' => $order->preferred_delivery_date,
            'estimated_delivery_time' => $order->estimated_delivery_time,
            'is_free_delivery' => $order->order_type === 'delivery' && (float) $order->delivery_fee === 0.0,
            'delivery_policy_snapshot' => $order->delivery_policy_snapshot,
        ];
    }
}
