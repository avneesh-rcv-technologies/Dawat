<?php

namespace Modules\FoodManagements\Services;

use Illuminate\Support\Facades\DB;
use Modules\DietaryManagment\Models\DietaryLabel;
use Modules\FoodManagements\Models\FoodCategory;
use Modules\FoodManagements\Models\FoodFeature;
use Modules\FoodManagements\Models\FoodItemServingOption;
use Modules\FoodManagements\Models\FoodTag;

class CustomerMenuFilterOptions
{
    public function get(array $filters): array
    {
        // Facets describe the current result set, before pagination.
        $query = app(CustomerMenuFilters::class)->query($filters)->reorder();
        $matched = DB::query()->fromSub($query->toBase(), 'matched_items');
        $ids = (clone $matched)->select('id');
        $categories = FoodCategory::where('status', true)
            ->whereHas('foodItems', fn ($q) => $q->whereIn('food_items.id', clone $ids))
            ->orderBy('name')->get(['id', 'name', 'parent_id', 'restaurant_id']);
        $tags = FoodTag::whereHas('items', fn ($q) => $q->whereIn('food_items.id', clone $ids))
            ->orderBy('name')->get(['id', 'name']);
        $labelIds = (clone $matched)->pluck('dietary_label_ids')->flatMap(fn ($value) => json_decode($value ?? '[]', true) ?: [])
            ->map(fn ($id) => (string) $id)->unique()->values()->all();
        $features = FoodFeature::with(['description', 'variants' => fn ($q) => $q->where('status', 'A'), 'variants.description', 'values' => fn ($q) => $q->whereIn('food_item_id', clone $ids)])
            ->where('status', 'A')->where('feature_type', '!=', 'G')
            ->where(fn ($q) => $q->where('display_on_product', 'Y')->orWhere('display_on_catalog', 'Y'))
            ->whereHas('values', fn ($q) => $q->whereIn('food_item_id', clone $ids)
                ->whereHas('foodItem', fn ($item) => $item->whereColumn('food_items.restaurant_id', 'food_features.restaurant_id')))
            ->orderBy('position')->get()->map(fn ($feature) => [
                'feature_id' => $feature->feature_id, 'name' => $feature->description?->name,
                'restaurant_id' => $feature->restaurant_id, 'feature_type' => $feature->feature_type,
                'filter_style' => $feature->filter_style,
                'values' => $feature->values->whereNull('variant_id')->pluck('value')->filter(fn ($v) => $v !== null && $v !== '')->unique()->values()->all(),
                'numeric_range' => ['min' => $feature->values->min('value_int'), 'max' => $feature->values->max('value_int')],
                'variants' => $feature->variants->map(fn ($v) => [
                    'variant_id' => $v->variant_id, 'name' => $v->description?->description,
                ])->values()->all(),
            ]);
        $range = (clone $matched)->selectRaw('MIN(filter_price) AS min_price, MAX(filter_price) AS max_price')->first();
        $options = app(CustomerMenuFilters::class)->matchingOptions($filters)->whereIn('food_item_id', clone $ids);
        $optionRange = (clone $options)->selectRaw('MAX('.CustomerMenuFilters::OPTION_PRICE.') AS max_price')->first();
        $maxPrice = $range?->max_price === null ? null : max((float) $range->max_price, (float) ($optionRange?->max_price ?? 0));

        return [
            'food_types' => ['veg', 'non_veg', 'vegan'],
            'categories' => $categories, 'tags' => $tags,
            'dietary_labels' => DietaryLabel::active()->whereIn('id', $labelIds)->orderBy('display_order')->get(['id', 'name']),
            'features' => $features,
            'serve_types' => (clone $options)->distinct()->pluck('serve_type')->map(fn ($type) => ['value' => $type, 'label' => FoodItemServingOption::SERVE_TYPES[$type] ?? $type]),
            'price_range' => ['min' => $range?->min_price === null ? null : (float) $range->min_price,
                'max' => $maxPrice],
            'sort_options' => ['name', 'price_low_high', 'price_high_low', 'rating', 'newest'],
        ];
    }
}
