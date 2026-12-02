<?php

namespace Modules\FoodManagements\Repositories;

use Modules\FoodManagements\Models\FoodItem;
use Modules\FoodManagements\Services\FoodItemFeatureData;

class FoodItemRepository
{
    public function getAll()
    {
        return FoodItem::latest();
    }

    public function findById(int $id): FoodItem
    {
        return FoodItem::with([
            'categories.parent', // 👈 IMPORTANT
            'tags',
            'optionGroups.options',
            'servingOptions',
        ])->findOrFail($id);
    }

    public function create(array $data): FoodItem
    {
        return FoodItem::create($data);
    }

    public function update(int $id, array $data): FoodItem
    {
        $item = FoodItem::findOrFail($id);
        $item->update($data);

        return $item->load([
            'categories.parent',
            'tags',
            'optionGroups.options',
        ]);
    }

    public function delete(int $id): bool
    {
        return FoodItem::where('id', $id)->delete();
    }

    public function bulkDelete(array $ids): int
    {
        return FoodItem::whereIn('id', $ids)->delete();
    }

    public function toggleStatus(array $ids, bool $status): int
    {
        return FoodItem::whereIn('id', $ids)
            ->update(['is_active' => $status]);
    }

    public function getFoodItems(array $filters = [], int $perPage = 20, int $page = 1): array
    {
        return $this->paginateFiltered(app(\Modules\FoodManagements\Services\CustomerMenuFilters::class)->query($filters), $filters, $perPage, $page);
    }

    public function getFoodItemsByCategory(int $categoryId, array $filters = [], int $perPage = 20, int $page = 1)
    {
        $engine = app(\Modules\FoodManagements\Services\CustomerMenuFilters::class);
        $ids = $engine->categoryIds([$categoryId]);
        $query = $engine->query($filters)->whereHas('categories', fn ($q) => $q->whereIn('food_categories.id', $ids)->where('food_categories.status', true));
        return $this->paginateFiltered($query, $filters, $perPage, $page);
    }

    public function getFoodItemsByTag(int $tagId, array $filters = [], int $perPage = 20, int $page = 1)
    {
        $query = app(\Modules\FoodManagements\Services\CustomerMenuFilters::class)->query($filters)
            ->whereHas('tags', fn ($q) => $q->where('food_tags.id', $tagId));
        return $this->paginateFiltered($query, $filters, $perPage, $page);
    }

    public function getFoodItemsByDietaryLabels(array $dietaryLabelIds = [], array $filters = [], int $perPage = 20, int $page = 1)
    {
        return $this->getFoodItems(array_merge($filters, ['dietary_label_ids' => $dietaryLabelIds]), $perPage, $page);
    }

    private function paginateFiltered($query, array $filters, int $perPage, int $page): array
    {
        $paginator = $query->with(['tags', 'categories', 'servingOptions', ...\Modules\FoodManagements\Services\AllergenNotice::RELATIONS])
            ->paginate($perPage, ['*'], 'page', $page)->appends(\Illuminate\Support\Arr::except($filters, ['page']));
        return [
            'items' => collect($paginator->items())->map(fn ($item) => $this->formatFoodItem($item)),
            'meta' => [
                'current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(), 'per_page' => $paginator->perPage(),
                'next_page' => $paginator->nextPageUrl(), 'prev_page' => $paginator->previousPageUrl(),
                'applied_filters' => $filters,
            ],
        ];
    }

    /**
     * Format food item for API response
     */
    private function formatFoodItem($item)
    {
        $singleImage = fn_get_image('food_image_single', $item->id);
        $galleryImage = fn_get_image('food_image', $item->id);

        return [
            'id' => $item->id,
            'restaurant_id' => $item->restaurant_id,
            'name' => $item->name,
            'food_type' => $item->food_type,
            'from_price' => $item->filter_price === null ? null : (float) $item->filter_price,
            'slug' => $item->slug,
            'description' => $item->description,
            'average_rating' => (float) ($item->average_rating ?? 0),
            'rating_count' => (int) ($item->rating_count ?? 0),
            'tax_percentage' => $item->tax_percentage,
            'dietary_label_ids' => $item->dietary_label_ids ?? [],
            'features' => FoodItemFeatureData::forItem($item, public: true),
            ...app(\Modules\FoodManagements\Services\AllergenNotice::class)->forItem($item),
            'primary_image' => $galleryImage['url'] ?? $singleImage['url'] ?? '',
            'image' => $item->image ? array_merge($item->image, ['object_type' => 'food_image']) : null,
            'images' => $item->images ?? [],
            'tags' => $item->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ];
            })->values()->all(),
            'categories' => $item->categories->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'image_url' => fn_get_image('category_image', $category->id)['url'] ?? $category->image_url ?? null,
                ];
            })->values()->all(),
            'serving_options' => $item->servingOptions->map(function ($option) {
                return $this->formatServingOption($option);
            })->values()->all(),
        ];
    }

    private function getCurrencySymbol(): string
    {
        return fn_format_default_currency() ?: '$';
    }

    private function formatServingOption($option): array
    {
        $basePrice = (float) ($option->price ?? 0);
        $discountPrice = $option->discount_price !== null && $option->discount_price !== ''
            ? (float) $option->discount_price
            : null;
        $unitPrice = $discountPrice !== null && $discountPrice > 0 ? $discountPrice : $basePrice;
        $serveType = $option->serve_type ?? 'package';
        $title = $option->serving_name ?: ucfirst(str_replace('_', ' ', $serveType));
        $perPersonPrice = $serveType === 'per_person' ? $unitPrice : ($option->serves > 0 ? round($unitPrice / $option->serves, 2) : $unitPrice);
        $currencySymbol = $this->getCurrencySymbol();
        $displayPrice = $currencySymbol.number_format($unitPrice, 2, '.', '');

        $displayMeta = $this->buildServingDisplayMeta($option, $serveType, $unitPrice, $discountPrice, $perPersonPrice, $displayPrice);

        return [
            'id' => $option->id,
            'food_item_id' => $option->food_item_id,
            'serve_type' => $serveType,
            'serve_type_label' => ucfirst(str_replace('_', ' ', $serveType)),
            'serving_name' => $option->serving_name,
            'quantity' => $option->quantity,
            'unit' => $option->unit,
            'serves' => $option->serves,
            'min_guests' => $option->min_guests,
            'max_guests' => $option->max_guests,
            'price' => (float) $basePrice,
            'discount_price' => $discountPrice !== null ? (float) $discountPrice : null,
            'is_available' => (bool) $option->is_available,
            'sort_order' => $option->sort_order,
            'display' => [
                'title' => $displayMeta['title'],
                'subtitle' => $displayMeta['subtitle'],
                'price_label' => $displayMeta['price_label'],
                'unit_label' => $displayMeta['unit_label'],
                'unit_price_text' => $displayMeta['unit_price_text'],
                'per_person_price' => $this->formatPriceValue($perPersonPrice),
            ],
        ];
    }

    private function buildServingDisplayMeta($option, string $serveType, float $unitPrice, ?float $discountPrice, float $perPersonPrice, string $displayPrice): array
    {
        $title = $option->serving_name ?: ($serveType === 'per_person' ? 'Per guest' : ($serveType === 'package' ? 'Catering order' : ucfirst(str_replace('_', ' ', $serveType))));

        $subtitleParts = [];
        if ($serveType === 'per_person') {
            $subtitle = 'Per guest';
        } else {
            if ($option->serves) {
                $subtitleParts[] = 'Serves '.$option->serves;
            }
            if ($option->quantity !== null && $option->quantity !== '' && $option->unit) {
                $subtitleParts[] = $option->quantity.' '.$option->unit;
            }
            if ($option->unit && ($option->quantity === null || $option->quantity === '')) {
                $subtitleParts[] = $option->unit;
            }

            $subtitle = $subtitleParts ? implode(' • ', $subtitleParts) : 'Price per serving';
        }
        $priceLabel = $discountPrice !== null && $discountPrice > 0 ? 'Special offer' : ($serveType === 'package' ? 'Catering order' : ($serveType === 'per_person' ? 'Per guest' : 'Price'));

        $unitLabel = $serveType === 'per_person'
            ? 'Per guest'
            : ($option->serves ? 'Serves '.$option->serves : ($option->quantity !== null && $option->quantity !== '' && $option->unit ? $option->quantity.' '.$option->unit : ($option->unit ?: 'Each')));

        $quantityLabel = $serveType === 'per_person'
            ? ($option->serves ? $option->serves.' guests' : 'Per guest')
            : ($option->serves ? 'Serves '.$option->serves : ($option->quantity !== null && $option->quantity !== '' && $option->unit ? $option->quantity.' '.$option->unit : 'Standard serving'));

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'price_label' => $priceLabel,
            'unit_label' => $unitLabel,
            'unit_price_text' => $displayPrice,
        ];
    }

    private function formatPriceValue(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    private function calculateFinalPrice($basePrice, $taxPercentage = 0): float
    {
        $base = (float) ($basePrice ?? 0);
        $tax = (float) ($taxPercentage ?? 0);

        return round($base * (1 + ($tax / 100)), 2);
    }
}
