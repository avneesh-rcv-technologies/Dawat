<?php

namespace Modules\Restaurant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRestaurantFilters extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:150',
            'food_type' => 'nullable|in:all,veg,non_veg,vegan',
            'city' => 'nullable|string|max:100',
            'is_delivery' => 'nullable|boolean',
            'is_takeaway' => 'nullable|boolean',
            'is_accepting_orders' => 'nullable|boolean',
            'free_delivery_enabled' => 'nullable|boolean',
            'open_now' => 'nullable|boolean',
            'min_rating' => 'nullable|numeric|min:0|max:5',
            'latitude' => 'nullable|required_with:longitude,radius_miles|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude,radius_miles|numeric|between:-180,180',
            'radius_miles' => 'nullable|numeric|gt:0|max:500',
            'sort_by' => 'nullable|in:nearest,name,newest,rating',
            'page' => 'nullable|integer|min:1|max:100000',
            'per_page' => 'nullable|integer|min:1|max:50',
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($this->input('sort_by') === 'nearest' && (! $this->filled('latitude') || ! $this->filled('longitude'))) {
                $validator->errors()->add('sort_by', 'Nearest sorting requires latitude and longitude.');
            }
        }];
    }
}
