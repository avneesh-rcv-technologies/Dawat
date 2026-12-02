<?php

namespace Modules\Restaurant\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Acl\Models\Admin;
use Modules\Orders\Enums\OrderStatus;
use Modules\Orders\Models\Order;
use Modules\Orders\Support\CommissionRefundAmounts;
use Modules\Payments\Enums\PaymentStatus;
use Modules\Rating\Models\Rating;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Support\RestaurantAnalyticsPeriod;
use Modules\Restaurant\Support\KpiPercentageChange;

class RestaurantAnalyticsService
{
    public function __construct(private RestaurantOwnerRoleResolver $roles) {}

    public function ownedRestaurant($actor): Restaurant
    {
        abort_unless($actor instanceof Admin && $actor->status && $actor->email_verified_at && $this->roles->isOwner($actor),
            403, 'An active, verified restaurant owner account is required.');

        return Restaurant::where('admin_id', $actor->id)->orderBy('id')->firstOrFail();
    }

    public function report(Restaurant $restaurant, array $filters): array
    {
        $timezone = $filters['timezone'] ?? config('app.timezone', 'UTC');
        $period = RestaurantAnalyticsPeriod::from($filters, $timezone);
        $previous = $period->previous();
        $currency = strtoupper($filters['currency'] ?? (string) fn_get_setting('general.currency', 'USD'));
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            $currency = 'USD';
        }
        $filters['currency'] = $currency;
        $orders = $this->records($restaurant, $filters, $period);
        $oldOrders = $this->records($restaurant, $filters, $previous);
        $ratings = $this->ratings($restaurant, $filters, $period);
        $oldRatings = $this->ratings($restaurant, $filters, $previous);
        $current = $this->totals($orders);
        $old = $this->totals($oldOrders);
        $todayPeriod = RestaurantAnalyticsPeriod::from(['period' => 'today'], $timezone);
        $today = $period->start->equalTo($todayPeriod->start) && $period->end->equalTo($todayPeriod->end)
            ? $current : $this->totals($this->records($restaurant, $filters, $todayPeriod));
        $money = fn ($amount) => fn_format_currency_amount($amount, $currency);
        $points = $this->trend($orders, $period);
        foreach ($points as &$point) {
            $point['formatted_revenue'] = $money($point['revenue']);
        }
        unset($point);
        $rating = (float) ($ratings['average'] ?? 0);
        $oldRating = (float) ($oldRatings['average'] ?? 0);
        $kpis = [
            'total_orders' => $this->kpi('Total Orders', $current['orders'], $old['orders'], number_format($current['orders'])),
            'total_revenue' => $this->kpi('Restaurant Earnings', $current['revenue'], $old['revenue'], $money($current['revenue'])),
            'total_customers' => $this->kpi('Total Customers', $current['customers'], $old['customers'], number_format($current['customers'])),
            'average_rating' => $this->kpi('Average Rating', $ratings['count'] ? $rating : null, $oldRatings['count'] ? $oldRating : null,
                $ratings['count'] ? number_format($rating, 1).' / 5' : 'No ratings'),
            'total_reviews' => $this->kpi('Total Reviews', $ratings['count'], $oldRatings['count'], number_format($ratings['count'])),
        ];
        $kpis['average_rating']['review_count'] = $ratings['count'];
        $percentageChanges = array_map(fn ($kpi) => $kpi['change_percent'], $kpis);
        $percentageDirections = array_map(fn ($kpi) => $kpi['direction'], $kpis);
        $kpis['percentage_changes'] = $percentageChanges;
        $kpis['percentage_directions'] = $percentageDirections;

        return [
            'restaurant' => ['id' => $restaurant->id, 'name' => $restaurant->name],
            'filters' => [...$filters, ...$period->metadata()],
            'comparison' => [...$previous->metadata(), 'label' => 'Previous '.((int) $period->start->diffInDays($period->end->startOfDay()) + 1).' days'],
            'currency' => ['code' => $currency, 'symbol' => fn_get_currency_symbol($currency) ?: $currency],
            'kpis' => $kpis,
            'sales_trend' => ['unit' => $period->period === 'today' ? 'hour' : 'day', 'currency' => $currency,
                'labels' => array_column($points, 'label'), 'values' => array_column($points, 'revenue'), 'points' => $points,
                'total_revenue' => $current['revenue'], 'formatted_total_revenue' => $money($current['revenue'])],
            'today' => ['date' => $todayPeriod->start->toDateString(), 'orders' => $today['orders'],
                'revenue' => $today['revenue'], 'formatted_revenue' => $money($today['revenue'])],
            'definitions' => [
                'revenue_basis' => 'restaurant_payable',
                'revenue' => 'Restaurant final payable after platform commission and successful refund deductions, grouped by order creation date; includes amounts awaiting payout. Orders without a matching commission record contribute zero.',
                'customers' => 'Distinct customer type and ID among matching orders.',
                'rating' => 'Public restaurant reviews submitted in the selected period. Order filters, when supplied, restrict linked orders.',
                'comparison' => 'Immediately preceding equal-length calendar date range.',
            ],
            'filter_options' => ['periods' => ['today', 'week', 'month', 'custom'],
                'order_types' => ['all', 'delivery', 'pickup', 'dine_in'],
                'order_statuses' => array_map(fn ($status) => ['value' => $status->code(), 'label' => $status->label()], OrderStatus::cases()),
                'payment_statuses' => array_map(fn ($status) => ['value' => $status->value, 'label' => $status->label()], PaymentStatus::cases()),
                'currencies' => Order::where('vendor_type', $restaurant->getMorphClass())->where('vendor_id', $restaurant->id)
                    ->whereNotNull('currency')->distinct()->pluck('currency')->push($currency)->unique()->values()->all()],
            'generated_at' => CarbonImmutable::now($timezone)->toIso8601String(),
        ];
    }

    public function orders(Restaurant $restaurant, array $filters): Builder
    {
        $query = Order::where('vendor_type', $restaurant->getMorphClass())->where('vendor_id', $restaurant->id)
            ->where('currency', $filters['currency']);
        foreach (['status', 'payment_status', 'payment_method'] as $field) {
            if (isset($filters[$field]) && $filters[$field] !== 'all') {
                $query->where($field, $filters[$field]);
            }
        }
        if (! empty($filters['order_type']) && $filters['order_type'] !== 'all') {
            $query->where('order_type', $filters['order_type'] === 'pickup' ? 'takeaway' : $filters['order_type']);
        }

        return $query;
    }

    private function records(Restaurant $restaurant, array $filters, RestaurantAnalyticsPeriod $period): Collection
    {
        return $this->orders($restaurant, $filters)->whereBetween('created_at', $period->bounds())
            ->select(['id', 'customer_type', 'customer_id', 'created_at'])
            ->with(['commission' => fn ($query) => $query->where('restaurant_id', $restaurant->id)
                ->where('currency', $filters['currency'])])->get();
    }

    private function ratings(Restaurant $restaurant, array $filters, RestaurantAnalyticsPeriod $period): array
    {
        $query = Rating::where('ratable_type', $restaurant->getMorphClass())->where('ratable_id', $restaurant->id)
            ->approved()->active()->whereBetween('created_at', $period->bounds());
        if (collect(['order_type', 'status', 'payment_status', 'payment_method'])->contains(fn ($key) => ! empty($filters[$key]) && $filters[$key] !== 'all')) {
            $query->whereIn('order_id', $this->orders($restaurant, $filters)->select('id'));
        }
        $result = $query->selectRaw('COUNT(*) AS count, ROUND(AVG(rating), 1) AS average')->first();

        return ['count' => (int) $result->count, 'average' => $result->average === null ? null : (float) $result->average];
    }

    public function revenueCents($order): int
    {
        return $order->commission ? CommissionRefundAmounts::cents($order->commission->final_payable_amount) : 0;
    }

    public function totals(Collection $orders): array
    {
        return ['orders' => $orders->count(),
            'customers' => $orders->filter(fn ($row) => $row->customer_id !== null && $row->customer_type !== null)
                ->unique(fn ($row) => $row->customer_type.'#'.$row->customer_id)->count(),
            'revenue' => $orders->sum(fn ($row) => $this->revenueCents($row)) / 100];
    }

    public function kpi(string $label, int|float|null $current, int|float|null $previous, string $formatted): array
    {
        return ['label' => $label, 'value' => $current, 'formatted' => $formatted, 'previous_value' => $previous,
            'change_percent' => KpiPercentageChange::between($current, $previous),
            'direction' => KpiPercentageChange::direction($current, $previous)];
    }

    public function trend(Collection $orders, RestaurantAnalyticsPeriod $period): array
    {
        $hourly = $period->period === 'today';
        $points = [];
        for ($date = $period->start; $date <= $period->end; $date = $hourly ? $date->addRealHour() : $date->addDay()) {
            $key = $date->format($hourly ? 'Y-m-d\TH:00P' : 'Y-m-d');
            $points[$key] = ['date' => $date->toIso8601String(), 'label' => $date->format($hourly ? 'g A' : 'D'),
                'day' => $date->format('j'), 'full_label' => $date->format($hourly ? 'd M, g A T' : 'd M Y'), 'orders' => 0, 'revenue_cents' => 0];
        }
        foreach ($orders as $order) {
            $date = CarbonImmutable::parse($order->created_at)->setTimezone($period->timezone);
            $key = $date->format($hourly ? 'Y-m-d\TH:00P' : 'Y-m-d');
            if (isset($points[$key])) {
                $points[$key]['orders']++;
                $points[$key]['revenue_cents'] += $this->revenueCents($order);
            }
        }

        return array_values(array_map(function ($point) {
            $point['revenue'] = $point['revenue_cents'] / 100;
            unset($point['revenue_cents']);

            return $point;
        }, $points));
    }
}
