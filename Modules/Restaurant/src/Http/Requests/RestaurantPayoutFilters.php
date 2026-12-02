<?php

namespace Modules\Restaurant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Orders\Models\OrderCommission;
use Modules\Restaurant\Services\RestaurantPayoutReport;

class RestaurantPayoutFilters extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Match the web report: omitted dates default to this month; empty dates clear the range.
        if (! $this->hasAny(['date_from', 'date_to'])) {
            $this->merge(['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->endOfMonth()->toDateString()]);
        }
        if (is_string($this->input('currency'))) {
            $this->merge(['currency' => strtoupper(trim($this->input('currency')))]);
        }
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', ...OrderCommission::STATUSES])],
            'currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
            'sort_by' => ['sometimes', Rule::in(array_keys(RestaurantPayoutReport::SORTS))],
            'sort_dir' => ['sometimes', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'restaurant_id' => ['prohibited'],
        ];
    }

    public function reportFilters(): array
    {
        $filters = $this->validated();
        $mapped = [];
        foreach (['search' => 'search', 'status' => 'status', 'currency' => 'currency', 'date_from' => 'from',
            'date_to' => 'to', 'sort_by' => 'sort', 'sort_dir' => 'direction', 'page' => 'page', 'per_page' => 'per_page'] as $key => $target) {
            if (array_key_exists($key, $filters)) {
                $mapped['payout_'.$target] = $key === 'status' && $filters[$key] === 'all' ? null : $filters[$key];
            }
        }

        return $mapped;
    }
}
