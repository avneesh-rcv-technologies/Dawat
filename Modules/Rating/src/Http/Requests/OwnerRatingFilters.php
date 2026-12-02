<?php

namespace Modules\Rating\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OwnerRatingFilters extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])],
            'restaurant_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'admin_status' => ['nullable', Rule::in(['pending', 'approved', 'rejected'])],
            'food_item_id' => ['nullable', 'integer', 'min:1'],
            'order_id' => ['nullable', 'integer', 'min:1'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'min_rating' => ['nullable', 'integer', 'between:1,5'],
            'max_rating' => ['nullable', 'integer', 'between:1,5', ...($this->filled('min_rating') ? ['gte:min_rating'] : [])],
            'is_active' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort_by' => ['nullable', Rule::in(['id', 'created_at', 'updated_at', 'rating'])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'restaurant_id' => ['prohibited'],
            'ratable_type' => ['prohibited'],
            'ratable_id' => ['prohibited'],
        ];
    }
}
