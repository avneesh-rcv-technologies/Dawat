<?php

namespace Modules\Restaurant\Services;

use Illuminate\Support\Facades\DB;
use Modules\Filemanager\Services\FileService;
use Modules\Orders\Enums\OrderStatus;
use Modules\Orders\Models\Order;
use Modules\Orders\Models\OrderCommission;
use Modules\Orders\Support\CommissionRefundAmounts;
use Modules\Rating\Models\Rating;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Support\KpiPercentageChange;
use Modules\Restaurant\Support\RestaurantAnalyticsPeriod;

class RestaurantDashboardService
{
    public function profile(Restaurant $restaurant, string $currency): array
    {
        $address = $restaurant->addresses()->with(['city', 'state', 'country'])->orderByDesc('is_default')->orderBy('id')->first();
        $addressText = $address?->full_address ?: implode(', ', array_filter([
            $restaurant->address_line1, $restaurant->address_line2, $restaurant->city,
            $restaurant->state, $restaurant->country, $restaurant->postal_code,
        ]));
        $gallery = collect(app(FileService::class)->getFiles('restaurant_gallery', $restaurant->id))
            ->where('is_image', true)->filter(fn ($image) => ! empty($image['url']))
            ->sortBy([['position', 'asc'], ['file_link_id', 'asc']])
            ->map(fn ($image) => [
                'file_id' => $image['id'], 'file_link_id' => $image['file_link_id'],
                'url' => $image['url'], 'position' => (int) $image['position'],
            ])->values();
        $hours = app(RestaurantService::class)->getFormattedHours($restaurant);

        return [
            'success' => true,
            'status' => [
                'account_status' => $restaurant->status,
                'approval_status' => $restaurant->approval_status,
                'onboarding_status' => $restaurant->onboarding_status?->value,
            ],
            'restaurant' => [
                'id' => $restaurant->id, 'name' => $restaurant->name, 'description' => $restaurant->description,
                'logo' => fn_get_image('restaurant', $restaurant->id)['url'] ?? null,
                'cover_image' => $gallery->first()['url'] ?? null,
                'gallery' => $gallery->all(),
                'address' => $addressText ?: null, 'status' => $restaurant->status,
            ],
            'settings' => [
                ...RestaurantProfileData::settings($restaurant),
                'delivery_enabled' => (bool) $restaurant->is_delivery,
                'pickup_enabled' => (bool) $restaurant->is_takeaway,
                'dine_in_enabled' => (bool) ($restaurant->is_dine_in ?? false),
                'minimum_order_amount' => $restaurant->minimum_order_amount !== null ? (float) $restaurant->minimum_order_amount : null,
                // Delivery pricing is distance-based; a fixed fee cannot be quoted without a destination.
                'delivery_charge' => null,
                'minimum_advance_notice_hours' => (int) ($restaurant->minimum_advance_notice_hours ?? RestaurantDeliveryPolicy::DEFAULT_MINIMUM_ADVANCE_NOTICE_HOURS),
                'currency' => $currency, 'timezone' => config('app.timezone'),
            ],
            'hours' => [
                'is_open_whole_day' => (bool) ($hours['is_open_whole_day'] ?? false),
                'hours' => RestaurantProfileData::hours($hours),
            ],
            'kpis' => $this->kpis($restaurant, $currency),
            'recent_orders' => $this->recentOrders($restaurant, $currency),
        ];
    }

    public function recentOrders(Restaurant $restaurant, string $currency): array
    {
        return Order::where('vendor_type', $restaurant->getMorphClass())->where('vendor_id', $restaurant->id)
            ->where('currency', $currency)->orderByDesc('created_at')->orderByDesc('id')->limit(5)
            ->get(['id', 'order_number', 'order_type', 'status', 'payment_status', 'total', 'currency', 'created_at'])
            ->map(fn ($order) => [
                'id' => $order->id, 'order_number' => $order->order_number,
                'order_type' => $order->order_type, 'status' => $order->status,
                'status_name' => OrderStatus::fromCode($order->status)?->label(),
                'payment_status' => $order->payment_status, 'total' => (float) $order->total,
                'currency' => $order->currency, 'created_at' => $order->created_at?->toIso8601String(),
            ])->all();
    }

    public function kpis(Restaurant $restaurant, string $currency): array
    {
        $orders = Order::where('vendor_type', $restaurant->getMorphClass())
            ->where('vendor_id', $restaurant->id)->where('currency', $currency);
        $period = RestaurantAnalyticsPeriod::from(['period' => 'today'], config('app.timezone', 'UTC'));
        $previous = $period->previous();
        $bounds = [...$period->bounds(), ...$previous->bounds()];
        $orderTotals = (clone $orders)->selectRaw('COUNT(*) AS total_count,
            COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS current_count,
            COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS previous_count', $bounds)->first();
        $customerGroups = (clone $orders)->whereNotNull('customer_id')->whereNotNull('customer_type')
            ->select('customer_type', 'customer_id')
            ->selectRaw('MAX(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS current_customer,
                MAX(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS previous_customer', $bounds)
            ->groupBy('customer_type', 'customer_id');
        $customers = DB::query()->fromSub($customerGroups, 'dashboard_customers')
            ->selectRaw('COUNT(*) AS total_count, COALESCE(SUM(current_customer), 0) AS current_count,
                COALESCE(SUM(previous_customer), 0) AS previous_count')->first();
        $revenue = OrderCommission::join('orders', 'orders.id', '=', 'order_commissions.order_id')
            ->where('order_commissions.restaurant_id', $restaurant->id)->where('order_commissions.currency', $currency)
            ->where('orders.vendor_type', $restaurant->getMorphClass())->where('orders.vendor_id', $restaurant->id)
            ->where('orders.currency', $currency)
            ->selectRaw('COALESCE(SUM(final_payable_amount), 0) AS total_amount,
                COALESCE(SUM(CASE WHEN orders.created_at BETWEEN ? AND ? THEN final_payable_amount ELSE 0 END), 0) AS current_amount,
                COALESCE(SUM(CASE WHEN orders.created_at BETWEEN ? AND ? THEN final_payable_amount ELSE 0 END), 0) AS previous_amount', $bounds)->first();
        $rating = Rating::where('ratable_type', $restaurant->getMorphClass())->where('ratable_id', $restaurant->id)
            ->approved()->active()->selectRaw('AVG(rating) AS average, COUNT(*) AS count,
                AVG(CASE WHEN created_at BETWEEN ? AND ? THEN rating ELSE NULL END) AS current_average,
                AVG(CASE WHEN created_at BETWEEN ? AND ? THEN rating ELSE NULL END) AS previous_average,
                COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS current_count,
                COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS previous_count', [...$bounds, ...$bounds])->first();
        $money = fn ($amount) => CommissionRefundAmounts::cents($amount) / 100;
        $periodValues = [
            'total_orders' => [(int) $orderTotals->current_count, (int) $orderTotals->previous_count],
            'total_customers' => [(int) $customers->current_count, (int) $customers->previous_count],
            'total_revenue' => [$money($revenue->current_amount), $money($revenue->previous_amount)],
            'average_rating' => [$rating->current_average === null ? null : round((float) $rating->current_average, 2),
                $rating->previous_average === null ? null : round((float) $rating->previous_average, 2)],
            'total_reviews' => [(int) $rating->current_count, (int) $rating->previous_count],
        ];

        return [
            'total_orders' => (int) $orderTotals->total_count,
            'total_customers' => (int) $customers->total_count,
            'total_revenue' => $money($revenue->total_amount),
            'average_rating' => $rating->count ? round((float) $rating->average, 2) : null,
            'total_reviews' => (int) $rating->count,
            'percentage_changes' => array_map(fn ($values) => KpiPercentageChange::between(...$values), $periodValues),
            'percentage_directions' => array_map(fn ($values) => KpiPercentageChange::direction(...$values), $periodValues),
        ];
    }
}
