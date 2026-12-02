<?php

namespace Modules\FoodManagements\Services;

use Closure;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Filemanager\Models\FileLink;
use Modules\FoodManagements\Models\FoodItem;
use Modules\Restaurant\Models\Restaurant;

class FoodItemHistoryService
{
    private int $depth = 0;

    public function listing(FoodItem $item, Request $request): LengthAwarePaginator
    {
        $validator = Validator::make($request->query(), [
            'logs_from' => ['nullable', 'date_format:Y-m-d'],
            'logs_to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('logs_from') ? ['after_or_equal:logs_from'] : [])],
            'logs_action' => ['nullable', Rule::in(['created', 'updated'])],
            'logs_source' => ['nullable', Rule::in(['web', 'api'])],
            'logs_per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
            'logs_page' => ['nullable', 'integer', 'min:1'],
        ], [], [
            'logs_from' => 'from date', 'logs_to' => 'to date', 'logs_action' => 'action',
            'logs_source' => 'source', 'logs_per_page' => 'records per page', 'logs_page' => 'logs page',
        ]);
        if ($validator->fails()) {
            // Do not redirect a malformed GET filter back to the same invalid URL.
            throw (new ValidationException($validator))->redirectTo(
                $request->fullUrlWithQuery([
                    'logs_from' => null, 'logs_to' => null, 'logs_action' => null,
                    'logs_source' => null, 'logs_per_page' => null, 'logs_page' => 1,
                ]).'#food-item-logs'
            );
        }
        $filters = $validator->validated();

        $query = $item->histories()->reorder()->orderByDesc('created_at')->orderByDesc('id');
        $timezone = config('app.timezone', 'UTC');
        if (!empty($filters['logs_from'])) {
            $query->where('created_at', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['logs_from'], $timezone)->format('Y-m-d H:i:s'));
        }
        if (!empty($filters['logs_to'])) {
            $query->where('created_at', '<', CarbonImmutable::createFromFormat('!Y-m-d', $filters['logs_to'], $timezone)->addDay()->format('Y-m-d H:i:s'));
        }
        foreach (['logs_action' => 'action', 'logs_source' => 'source'] as $key => $column) {
            if (!empty($filters[$key])) $query->where($column, $filters[$key]);
        }

        return $query->paginate((int) ($filters['logs_per_page'] ?? 10), ['*'], 'logs_page', (int) ($filters['logs_page'] ?? 1))
            ->appends($request->query())->fragment('food-item-logs');
    }

    /** Group nested saves of an item into one atomic activity entry. */
    public function track(?int $id, Request $request, Closure $save): mixed
    {
        if ($this->depth > 0) {
            return $save();
        }

        return DB::transaction(function () use ($id, $request, $save) {
            $this->depth++;
            try {
                $before = [];
                if ($id !== null) {
                    $item = FoodItem::withoutGlobalScope('rating_summary')->findOrFail($id);
                    // Match the restaurant-first lock order used by the owner API.
                    if ($item->restaurant_id) {
                        Restaurant::whereKey($item->restaurant_id)->lockForUpdate()->firstOrFail();
                    }
                    $item = FoodItem::withoutGlobalScope('rating_summary')->lockForUpdate()->findOrFail($id);
                    $before = $this->snapshot($item);
                }
                $result = $save();
                $item = FoodItem::withoutGlobalScope('rating_summary')->findOrFail($id ?? $result->id);
                $after = $this->snapshot($item);
                $changes = $this->changes($before, $after);
                if ($changes !== []) {
                    $actor = $request->user('admin') ?? $request->user();
                    $item->histories()->create([
                        'restaurant_id' => $item->restaurant_id,
                        'actor_type' => $actor?->getMorphClass(),
                        'actor_id' => $actor?->getAuthIdentifier(),
                        'actor_name' => $actor?->name,
                        'action' => $id === null ? 'created' : 'updated',
                        'source' => $request->is('api/*') ? 'api' : 'web',
                        'changes' => $changes,
                        'created_at' => now(),
                    ]);
                }
                return $result;
            } finally {
                $this->depth--;
            }
        });
    }

    public function changes(array $before, array $after): array
    {
        $changes = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if ($old !== $new) {
                $changes[$key] = ['old' => $old, 'new' => $new];
            }
        }
        return $changes;
    }

    public function snapshot(FoodItem $item): array
    {
        $item->load(['categories', 'tags', 'optionGroups', 'options', 'servingOptions', 'featureValues.feature.description', 'featureValues.variant.description']);
        $snapshot = $item->only($item->getFillable());
        foreach (['categories', 'tags', 'optionGroups'] as $relation) {
            $snapshot[$relation] = $item->{$relation}->sortBy('id')->map(fn ($row) => $row->only(['id', 'name']))->values()->all();
        }
        $snapshot['options'] = $item->options->sortBy('id')->map(fn ($row) => [
            'id' => $row->id, 'name' => $row->name, 'price' => $row->pivot?->price,
        ])->values()->all();
        $snapshot['serving_options'] = $item->servingOptions->map(fn ($row) => $row->only([
            'serving_name', 'serve_type', 'min_guests', 'max_guests', 'quantity', 'unit', 'serves',
            'price', 'discount_price', 'is_available', 'sort_order',
        ]))->all();
        $snapshot['features'] = $item->featureValues->sortBy(fn ($row) => $row->feature_id.'|'.$row->variant_id.'|'.$row->lang_code)
            ->map(fn ($row) => [
                'feature' => $row->feature?->description?->name ?? $row->feature_id,
                'option' => $row->variant?->description?->description ?? $row->variant_id,
                'value' => $row->getRawOriginal('value'),
                'value_int' => $row->value_int, 'language' => $row->lang_code,
            ])->values()->all();
        $snapshot['images'] = FileLink::with('file')->whereIn('object_type', ['food_image', 'food_image_single'])->where('object_id', $item->id)
            ->orderBy('id')->get()->map(fn ($link) => [
                'type' => $link->object_type === 'food_image_single' ? 'Primary image' : 'Gallery image',
                'file_id' => $link->file_id, 'name' => $link->file?->original_name ?? 'Image',
            ])->all();
        return $snapshot;
    }
}
