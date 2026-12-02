<?php

namespace Modules\FoodManagements\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\FoodManagements\Models\FoodItemServingOption;

class MenuFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('dietary_label_ids'))) {
            $this->merge(['dietary_label_ids' => array_map(
                fn ($id) => is_scalar($id) ? (string) $id : $id,
                $this->input('dietary_label_ids')
            )]);
        }
    }

    public function rules(): array
    {
        return [
            'restaurant_id' => 'nullable|integer|min:1|exists:restaurants,id',
            'search' => 'nullable|string|max:150',
            'food_type' => 'nullable|in:all,veg,non_veg,vegan',
            'category_ids' => 'nullable|array|max:50',
            'category_ids.*' => 'required|integer|min:1|distinct|exists:food_categories,id',
            'dietary_label_ids' => 'nullable|array|max:50',
            'dietary_label_ids.*' => ['required', 'string', 'max:64', 'distinct', Rule::exists('dietary_labels', 'id')->where('is_active', true)],
            'dietary_match' => 'nullable|in:any,all',
            'min_price' => 'nullable|numeric|min:0|max:99999999.99',
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'tags' => 'nullable|array|max:50',
            'tags.*' => 'required|integer|min:1|distinct|exists:food_tags,id',
            'variant_id' => 'nullable|integer|min:1|exists:food_feature_variants,variant_id',
            'variant_ids' => 'nullable|array|max:50',
            'variant_ids.*' => 'required|integer|min:1|distinct|exists:food_feature_variants,variant_id',
            'exclude_variant_ids' => 'nullable|array|max:50',
            'exclude_variant_ids.*' => 'required|integer|min:1|distinct|exists:food_feature_variants,variant_id',
            'features' => 'nullable|array|max:20',
            'features.*' => 'required|array:feature_id,variant_ids,values,min,max',
            'features.*.feature_id' => 'required|integer|min:1|distinct|exists:food_features,feature_id',
            'features.*.variant_ids' => 'nullable|array|min:1|max:50',
            'features.*.variant_ids.*' => 'required|integer|min:1|distinct|exists:food_feature_variants,variant_id',
            'features.*.values' => 'nullable|array|min:1|max:50',
            'features.*.values.*' => 'required|string|max:255',
            'features.*.min' => 'nullable|numeric',
            'features.*.max' => 'nullable|numeric',
            'serve_types' => 'nullable|array|max:20',
            'serve_types.*' => ['required', 'string', 'distinct', Rule::in(array_keys(FoodItemServingOption::SERVE_TYPES))],
            'guest_count' => 'nullable|integer|min:1|max:100000',
            'on_offer' => 'nullable|boolean',
            'min_rating' => 'nullable|numeric|min:0|max:5',
            'sort_by' => ['nullable', Rule::in(['name', 'price_low_high', 'price_high_low', 'rating', 'newest'])],
            'page' => 'nullable|integer|min:1|max:100000',
            'per_page' => 'nullable|integer|min:1|max:50',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            foreach ((array) $this->input('features', []) as $index => $feature) {
                if (! is_array($feature)) {
                    continue;
                }
                if (empty($feature['variant_ids']) && empty($feature['values'])
                    && ! isset($feature['min']) && ! isset($feature['max'])) {
                    $validator->errors()->add("features.$index", 'Select a value, variant, or numeric range.');
                }
                if (isset($feature['min'], $feature['max']) && is_numeric($feature['min']) && is_numeric($feature['max'])
                    && $feature['max'] < $feature['min']) {
                    $validator->errors()->add("features.$index.max", 'The maximum must be at least the minimum.');
                }
            }
        }];
    }
}
