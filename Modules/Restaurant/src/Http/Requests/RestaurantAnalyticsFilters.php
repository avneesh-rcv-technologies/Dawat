<?php

namespace Modules\Restaurant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Orders\Enums\OrderStatus;
use Modules\Payments\Enums\PaymentStatus;

class RestaurantAnalyticsFilters extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('period')) {
            $this->merge(['period' => $this->filled('date_from') || $this->filled('date_to') ? 'custom' : 'week']);
        }
        if (is_string($this->input('currency'))) {
            $this->merge(['currency' => strtoupper(trim($this->input('currency')))]);
        }
    }

    public function rules(): array
    {
        return [
            'period' => ['required', Rule::in(['today', 'week', 'month', 'custom'])],
            'date_from' => ['exclude_unless:period,custom', 'required_if:period,custom', 'date_format:Y-m-d'],
            'date_to' => ['exclude_unless:period,custom', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'order_type' => ['nullable', Rule::in(['all', 'delivery', 'pickup', 'takeaway', 'dine_in'])],
            'status' => ['nullable', Rule::in(['all', ...array_map(fn ($status) => $status->code(), OrderStatus::cases())])],
            'payment_status' => ['nullable', Rule::in(['all', ...array_column(PaymentStatus::cases(), 'value')])],
            'payment_method' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', Rule::in(['json', 'html'])],
            'include_html' => ['nullable', 'boolean'],
            'restaurant_id' => ['prohibited'],
        ];
    }
}
