<?php

namespace Modules\Rating\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Rating\Services\OwnerFoodRatingService;

class OwnerFoodRatingResource extends JsonResource
{
    public function toArray($request): array
    {
        $rating = $this->resource;
        $customer = $rating->order?->customer ?? $rating->user;

        return [
            'id' => $rating->id,
            'kind' => 'food_item',
            'food_item' => ['id' => $rating->ratable_id, 'name' => $rating->ratable?->name],
            'order' => $rating->order ? ['id' => $rating->order_id, 'order_number' => $rating->order->order_number] : null,
            'order_item_id' => $rating->order_item_id,
            'customer' => ['id' => $customer?->id, 'name' => $customer?->name ?? $rating->guest_name ?? 'Anonymous'],
            'rating' => (int) $rating->rating, 'review' => $rating->review,
            'status' => app(OwnerFoodRatingService::class)->effectiveStatus($rating),
            'restaurant_status' => $rating->restaurant_status,
            'admin_status' => $rating->admin_status,
            'is_active' => (bool) $rating->status,
            'is_public' => (bool) ($rating->status && $rating->is_approved && $rating->admin_status !== 'rejected'
                && ($rating->admin_status === 'approved' || $rating->restaurant_status === 'approved')),
            'rejection_reason' => $rating->rejection_reason,
            'restaurant_approved_by' => $rating->restaurant_approved_by,
            'restaurant_approved_at' => $rating->restaurant_approved_at?->toIso8601String(),
            'restaurant_reply' => $rating->restaurant_reply,
            'restaurant_replied_at' => $rating->restaurant_replied_at?->toIso8601String(),
            'platform_override' => in_array($rating->admin_status, ['approved', 'rejected'], true),
            'created_at' => $rating->created_at?->toIso8601String(),
            'updated_at' => $rating->updated_at?->toIso8601String(),
        ];
    }
}
