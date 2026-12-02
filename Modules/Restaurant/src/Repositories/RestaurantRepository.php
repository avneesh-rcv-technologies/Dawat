<?php

namespace Modules\Restaurant\Repositories;

use Modules\Restaurant\Services\RestaurantCacheService;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Enums\OnboardingStatus;
use Modules\Acl\Models\Admin;
use Illuminate\Support\Facades\DB;

class RestaurantRepository
{
    public function __construct(
        private RestaurantCacheService $cacheService
    ) {}
    public function query()
    {
        return Restaurant::query();
    }

    public function findById(int $id): Restaurant
    {
        return Restaurant::with(['hours', 'holidays', 'admin'])->findOrFail($id);
    }

    public function findByIdWithRelations(int $id): Restaurant
    {
        return Restaurant::with(['hours', 'holidays'])->findOrFail($id);
    }

    public function create(array $data): Restaurant
    {
        $restaurant =  Restaurant::create($data);
        $this->cacheService->forgetList();
        return $restaurant;
    }

    public function update(int $id, array $data): Restaurant
    {
        $restaurant = $this->findById($id);
        $restaurant->update($data);
        $this->cacheService->forgetDetail($id);
        $this->cacheService->forgetList();
        return $restaurant;
    }

    public function delete(int $id): bool
    {
        $restaurant = $this->findById($id);

        // Delete related data
        $restaurant->holidays()->delete();
        $restaurant->hours()->delete();
        $deleted = $restaurant->delete();
        $this->cacheService->forgetDetail($id);
        $this->cacheService->forgetList();
        return $deleted;
    }

    public function bulkDelete(array $ids): array
    {
        $restaurants = Restaurant::whereIn('id', $ids)
            ->select('id', 'admin_id')
            ->get();

        // Delete related tables
        DB::table('restaurant_holidays')->whereIn('restaurant_id', $ids)->delete();
        DB::table('restaurant_hours')->whereIn('restaurant_id', $ids)->delete();
        Restaurant::whereIn('id', $ids)->delete();
        foreach ($ids as $id) $this->cacheService->forgetDetail($id);
        $this->cacheService->forgetList();
        return $restaurants->toArray();
    }

    public function bulkUpdateStatus(array $ids, string $status): int
    {
        $count = Restaurant::whereIn('id', $ids)->update(['status' => $status, 'updated_at' => now()]);
        foreach ($ids as $id) $this->cacheService->forgetDetail($id);
        $this->cacheService->forgetList();
        return $count;
    }

    public function getByAdminId(int $adminId)
    {
        return Restaurant::where('admin_id', $adminId)->get();
    }

    public function getRestaurantView(int $id)
    {
        return DB::table('restaurants')
            ->leftJoin('restaurant_hours', 'restaurants.id', '=', 'restaurant_hours.restaurant_id')
            ->leftJoin('admins', 'restaurants.admin_id', '=', 'admins.id')
            ->select(
                'restaurants.*',
                'restaurant_hours.hours',
                'admins.name as admin_name',
                'admins.email as admin_email'
            )
            ->where('restaurants.id', $id)
            ->first();
    }

    public function getHolidays(int $restaurantId)
    {
        return DB::table('restaurant_holidays')
            ->where('restaurant_id', $restaurantId)
            ->orderBy('date')
            ->get();
    }

    public function getAll(array $filters = [])
    {
        // Customer coordinates, filters, page and opening times must never share one cached list.
        $query = Restaurant::query()->select('restaurants.*')->with(['hours', 'holidays'])
            ->where('status', 'active')->where('onboarding_status', OnboardingStatus::APPROVED->value)
            ->where('approval_status', 'approved');

        foreach (['is_delivery', 'is_takeaway', 'is_accepting_orders', 'free_delivery_enabled'] as $key) {
            if (isset($filters[$key])) $query->where($key, filter_var($filters[$key], FILTER_VALIDATE_BOOLEAN));
        }
        if (!empty($filters['food_type']) && $filters['food_type'] !== 'all') $query->where('food_type', $filters['food_type']);
        if (isset($filters['city']) && trim($filters['city']) !== '') $query->where('city', trim($filters['city']));
        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $term = '%'.trim($filters['search']).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('city', 'like', $term));
        }
        $located = isset($filters['user_lat'], $filters['user_lng']);
        if ($located) {
            $query->whereNotNull('latitude')->whereNotNull('longitude')
                ->whereBetween('latitude', [-90, 90])->whereBetween('longitude', [-180, 180])
                ->selectRaw('3958.7613 * ACOS(LEAST(1, GREATEST(-1,
                    COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?))
                    + SIN(RADIANS(?)) * SIN(RADIANS(latitude))))) AS distance_miles',
                    [$filters['user_lat'], $filters['user_lng'], $filters['user_lat']]);
            if (($filters['radius_miles'] ?? 0) > 0) $query->having('distance_miles', '<=', $filters['radius_miles']);
        }
        if (isset($filters['min_rating']) || ($filters['sort_by'] ?? null) === 'rating') {
            $ratings = \Modules\Rating\Models\Rating::query()->selectRaw('ROUND(AVG(rating), 1)')
                ->whereColumn('ratable_id', 'restaurants.id')->where('ratable_type', Restaurant::class)
                ->where('admin_status', 'approved')->where('status', true);
            $query->selectSub($ratings, 'filter_rating');
            if (isset($filters['min_rating'])) $query->havingRaw('COALESCE(filter_rating, 0) >= ?', [$filters['min_rating']]);
        }
        if (isset($filters['open_now'])) {
            // Evaluate before pagination so totals and pages contain only matching restaurants.
            $availability = app(\Modules\Restaurant\Services\RestaurantAvailability::class);
            $at = now();
            $open = filter_var($filters['open_now'], FILTER_VALIDATE_BOOLEAN);
            $ids = (clone $query)->get()->filter(fn ($restaurant) => $availability->isOpen($restaurant, $at) === $open)->pluck('id');
            $query->whereIn('restaurants.id', $ids);
        }
        $sort = $filters['sort_by'] ?? ($located ? 'nearest' : 'newest');
        [$column, $direction] = match ($sort) {
            'name' => ['restaurants.name', 'asc'],
            'rating' => ['filter_rating', 'desc'],
            'nearest' => $located ? ['distance_miles', 'asc'] : ['restaurants.created_at', 'desc'],
            default => ['restaurants.created_at', 'desc'],
        };
        return $query->orderBy($column, $direction)->orderBy('restaurants.id')
            ->paginate($filters['per_page'] ?? 15, ['*'], 'page', $filters['page'] ?? 1);
    }

    public function checkOwnership(int $restaurantId, int $adminId): bool
    {
        return Restaurant::where('id', $restaurantId)
            ->where('admin_id', $adminId)
            ->exists();
    }

    public function getOwnedRestaurantIds(int $adminId, array $ids): array
    {
        return Restaurant::where('admin_id', $adminId)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->toArray();
    }
}
