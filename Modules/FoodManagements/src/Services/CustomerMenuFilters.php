<?php

namespace Modules\FoodManagements\Services;

use Illuminate\Database\Eloquent\Builder;
use Modules\FoodManagements\Models\FoodCategory;
use Modules\FoodManagements\Models\FoodItem;
use Modules\FoodManagements\Models\FoodItemServingOption;

class CustomerMenuFilters
{
    public const OPTION_PRICE = 'CASE WHEN discount_price > 0 THEN discount_price ELSE price END';

    public function query(array $filters = []): Builder
    {
        $query = FoodItem::query()->where('is_active', true)->where('is_available', true)->where('in_stock', true)
            ->whereHas('restaurant', fn ($q) => $q->where('status', 'active')
                ->where('onboarding_status', 'approved')->where('approval_status', 'approved'));

        if (! empty($filters['restaurant_id'])) {
            $query->where('food_items.restaurant_id', $filters['restaurant_id']);
        }
        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $term = '%'.trim($filters['search']).'%';
            $query->where(fn ($q) => $q->where('food_items.name', 'like', $term)->orWhere('food_items.description', 'like', $term));
        }
        if (! empty($filters['food_type']) && $filters['food_type'] !== 'all') {
            $query->where('food_items.food_type', $filters['food_type']);
        }
        if (! empty($filters['category_ids'])) {
            $ids = $this->categoryIds($filters['category_ids']);
            $query->whereHas('categories', fn ($q) => $q->whereIn('food_categories.id', $ids)->where('food_categories.status', true));
        }
        if (! empty($filters['tags'])) {
            $query->whereHas('tags', fn ($q) => $q->whereIn('food_tags.id', $filters['tags']));
        }
        if (! empty($filters['dietary_label_ids'])) {
            $query->where(function ($q) use ($filters) {
                foreach ($filters['dietary_label_ids'] as $id) {
                    $method = ($filters['dietary_match'] ?? 'any') === 'all' ? 'where' : 'orWhere';
                    $q->$method(function ($label) use ($id) {
                        $label->whereJsonContains('dietary_label_ids', (string) $id);
                        // Older data can contain JSON numbers; current labels can also be UUIDs.
                        if (ctype_digit((string) $id)) {
                            $label->orWhereJsonContains('dietary_label_ids', (int) $id);
                        }
                    });
                }
            });
        }
        $variants = array_values(array_unique(array_merge($filters['variant_ids'] ?? [], isset($filters['variant_id']) ? [$filters['variant_id']] : [])));
        if ($variants) {
            $query->whereHas('featureValues', fn ($q) => $this->publicFeatureValues($q)->whereIn('variant_id', $variants));
        }
        if (! empty($filters['exclude_variant_ids'])) {
            $query->whereDoesntHave('featureValues', fn ($q) => $this->publicFeatureValues($q)->whereIn('variant_id', $filters['exclude_variant_ids']));
        }
        foreach ($filters['features'] ?? [] as $feature) {
            $query->whereHas('featureValues', function ($q) use ($feature) {
                $this->publicFeatureValues($q)->where('feature_id', $feature['feature_id']);
                if (! empty($feature['variant_ids'])) {
                    $q->whereIn('variant_id', $feature['variant_ids']);
                }
                if (! empty($feature['values'])) {
                    $q->whereIn('value', $feature['values']);
                }
                if (isset($feature['min'])) {
                    $q->where('value_int', '>=', $feature['min']);
                }
                if (isset($feature['max'])) {
                    $q->where('value_int', '<=', $feature['max']);
                }
            });
        }

        // The same available option must satisfy the price, serving and guest filters.
        $options = $this->matchingOptions($filters)->selectRaw('MIN('.self::OPTION_PRICE.')')
            ->whereColumn('food_item_id', 'food_items.id');
        $legacy = 'CASE WHEN NOT EXISTS (SELECT 1 FROM food_item_serving_options legacy_options WHERE legacy_options.food_item_id = food_items.id) THEN food_items.sale_price ELSE NULL END';
        if (! empty($filters['serve_types']) || isset($filters['guest_count']) || isset($filters['on_offer'])) {
            $legacy = 'NULL';
        }
        $priceSql = 'COALESCE(('.$options->toSql().'), '.$legacy.')';
        $query->select('food_items.*')
            ->selectRaw($priceSql.' AS filter_price', $options->getBindings())->havingRaw('filter_price IS NOT NULL');
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $query->having('filter_price', $operator, $filters[$key]);
            }
        }
        if (isset($filters['min_rating'])) {
            $query->havingRaw('COALESCE(average_rating, 0) >= ?', [$filters['min_rating']]);
        }

        $sorts = ['name' => ['food_items.name', 'asc'], 'price_low_high' => ['filter_price', 'asc'],
            'price_high_low' => ['filter_price', 'desc'], 'rating' => ['average_rating', 'desc'], 'newest' => ['food_items.created_at', 'desc']];
        [$column, $direction] = $sorts[$filters['sort_by'] ?? 'name'] ?? $sorts['name'];

        return $query->orderBy($column, $direction)->orderBy('food_items.id');
    }

    public function matchingOptions(array $filters): Builder
    {
        $options = FoodItemServingOption::query()->where('is_available', true);
        if (! empty($filters['serve_types'])) {
            $options->whereIn('serve_type', $filters['serve_types']);
        }
        if (isset($filters['guest_count'])) {
            $options->where(function ($q) use ($filters) {
                $q->where(function ($perPerson) use ($filters) {
                    $perPerson->where('serve_type', 'per_person')
                        ->where(fn ($min) => $min->whereNull('min_guests')->orWhere('min_guests', '<=', $filters['guest_count']))
                        ->where(fn ($max) => $max->whereNull('max_guests')->orWhere('max_guests', '>=', $filters['guest_count']));
                })->orWhere(fn ($fixed) => $fixed->where('serve_type', '!=', 'per_person')->where('serves', '>=', $filters['guest_count']));
            });
        }
        if (isset($filters['min_price'])) {
            $options->whereRaw(self::OPTION_PRICE.' >= ?', [$filters['min_price']]);
        }
        if (isset($filters['max_price'])) {
            $options->whereRaw(self::OPTION_PRICE.' <= ?', [$filters['max_price']]);
        }
        if (isset($filters['on_offer'])) {
            $options->whereRaw('CASE WHEN discount_price > 0 AND discount_price < price THEN 1 ELSE 0 END = ?', [(int) $filters['on_offer']]);
        }

        return $options;
    }

    private function publicFeatureValues(Builder $query): Builder
    {
        return $query->whereHas('feature', fn ($q) => $q->where('status', 'A')->where('feature_type', '!=', 'G')
            ->whereColumn('food_features.restaurant_id', 'food_items.restaurant_id')
            ->where(fn ($visible) => $visible->where('display_on_product', 'Y')->orWhere('display_on_catalog', 'Y')))
            ->where(fn ($q) => $q->whereNull('variant_id')->orWhereHas('variant', fn ($v) => $v->where('status', 'A')
                ->whereColumn('food_feature_variants.feature_id', 'food_feature_values.feature_id')));
    }

    public function categoryIds(array $ids): array
    {
        $all = array_map('intval', $ids);
        $pending = $all;
        while ($pending) {
            $pending = FoodCategory::whereIn('parent_id', $pending)->where('status', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $pending = array_values(array_diff($pending, $all));
            $all = array_merge($all, $pending);
        }

        return array_values(array_unique($all));
    }
}
