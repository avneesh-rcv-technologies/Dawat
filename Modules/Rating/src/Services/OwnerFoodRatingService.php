<?php

namespace Modules\Rating\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Acl\Models\Admin;
use Modules\FoodManagements\Models\FoodItem;
use Modules\Rating\Models\Rating;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Services\RestaurantOwnerRoleResolver;

class OwnerFoodRatingService
{
    private const EFFECTIVE_STATUS = "CASE WHEN admin_status IN ('approved', 'rejected') THEN admin_status ELSE COALESCE(restaurant_status, 'pending') END";

    private function relations(): array
    {
        return ['ratable' => fn (MorphTo $morph) => $morph->constrain([
            FoodItem::class => fn ($food) => $food->withoutGlobalScope('rating_summary'),
        ]), 'user', 'order.customer'];
    }

    public function __construct(private RestaurantOwnerRoleResolver $roles) {}

    public function ownedRestaurant($actor): Restaurant
    {
        abort_unless($actor instanceof Admin && $actor->status && $actor->email_verified_at
            && $this->roles->isOwner($actor), 403, 'An active, verified restaurant owner account is required.');

        return Restaurant::where('admin_id', $actor->id)->orderBy('id')->firstOrFail();
    }

    public function query(Restaurant $restaurant, array $filters = []): Builder
    {
        $query = Rating::where('ratable_type', FoodItem::class)
            ->whereHasMorph('ratable', [FoodItem::class], fn ($food) => $food
                ->withoutGlobalScope('rating_summary')->where('restaurant_id', $restaurant->id))
            ->where(fn ($q) => $q->whereNull('order_id')->orWhereHas('order', fn ($order) => $order
                ->where('vendor_type', $restaurant->getMorphClass())->where('vendor_id', $restaurant->id)));

        foreach (['restaurant_status', 'admin_status', 'order_id', 'rating'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['food_item_id'])) {
            $query->where('ratable_id', $filters['food_item_id']);
        }
        if (isset($filters['customer_id'])) {
            $query->whereHas('order', fn ($q) => $q->where('customer_id', $filters['customer_id']));
        }
        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->whereRaw(self::EFFECTIVE_STATUS.' = ?', [$filters['status']]);
        }
        if (isset($filters['is_active'])) {
            $query->where('status', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }
        if (isset($filters['min_rating'])) {
            $query->where('rating', '>=', $filters['min_rating']);
        }
        if (isset($filters['max_rating'])) {
            $query->where('rating', '<=', $filters['max_rating']);
        }
        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $term = '%'.trim($filters['search']).'%';
            $query->where(fn ($q) => $q->where('review', 'like', $term)->orWhere('guest_name', 'like', $term)
                ->orWhereHasMorph('ratable', [FoodItem::class], fn ($food) => $food->withoutGlobalScope('rating_summary')->where('name', 'like', $term))
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term))
                ->orWhereHas('order', fn ($order) => $order->where('order_number', 'like', $term)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $term))));
        }

        return $query;
    }

    public function listing(Restaurant $restaurant, array $filters)
    {
        return $this->query($restaurant, $filters)->with($this->relations())
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc')
            ->orderBy('id', $filters['sort_dir'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 15, ['*'], 'page', $filters['page'] ?? 1)
            ->appends(Arr::except($filters, ['page']));
    }

    public function counts(Restaurant $restaurant, array $filters): array
    {
        $rows = $this->query($restaurant, Arr::except($filters, ['status']))
            ->selectRaw(self::EFFECTIVE_STATUS.' AS decision, COUNT(*) AS count')
            ->groupByRaw(self::EFFECTIVE_STATUS)->pluck('count', 'decision');

        return ['all' => (int) $rows->sum(), 'pending' => (int) ($rows['pending'] ?? 0),
            'approved' => (int) ($rows['approved'] ?? 0), 'rejected' => (int) ($rows['rejected'] ?? 0)];
    }

    public function find(Restaurant $restaurant, int $id): Rating
    {
        return $this->query($restaurant)->with($this->relations())->findOrFail($id);
    }

    public function decide(Restaurant $restaurant, int $id, Admin $actor, string $decision, ?string $reason = null): Rating
    {
        abort_unless((int) $restaurant->admin_id === (int) $actor->id, 403);
        if (! in_array($decision, ['approved', 'rejected'], true) || ($decision === 'rejected' && trim($reason ?? '') === '')) {
            throw ValidationException::withMessages(['status' => 'Choose approved or rejected; rejection requires a reason.']);
        }

        return DB::transaction(function () use ($restaurant, $id, $actor, $decision, $reason) {
            $rating = $this->query($restaurant)->lockForUpdate()->findOrFail($id);
            $rating->restaurant_status = $decision;
            $rating->restaurant_approved_by = $actor->id;
            $rating->restaurant_approved_at = now();
            $rating->rejection_reason = $decision === 'rejected' ? $reason : null;
            // Match the web workflow: a platform decision takes precedence.
            $rating->is_approved = $rating->admin_status !== 'rejected'
                && ($rating->admin_status === 'approved' || $decision === 'approved');
            $rating->save();

            return $rating->load($this->relations());
        });
    }

    public function delete(Restaurant $restaurant, int $id): void
    {
        DB::transaction(function () use ($restaurant, $id) {
            $rating = $this->query($restaurant)->lockForUpdate()->findOrFail($id);
            if (! $rating->delete()) {
                throw new \RuntimeException('Unable to delete the rating.');
            }
        });
    }

    public function effectiveStatus(Rating $rating): string
    {
        return in_array($rating->admin_status, ['approved', 'rejected'], true)
            ? $rating->admin_status : ($rating->restaurant_status ?: 'pending');
    }
}
