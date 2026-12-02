<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Acl\Models\Admin;
use Modules\Orders\Models\OrderCommission;
use Modules\Orders\Support\CommissionRefundAmounts;
use Modules\Restaurant\Exports\RestaurantPayoutExport;
use Modules\Restaurant\Http\Requests\RestaurantPayoutFilters;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Services\RestaurantOwnerRoleResolver;
use Modules\Restaurant\Services\RestaurantPayoutReport;

class RestaurantPayoutController
{
    public function __construct(private RestaurantPayoutReport $report, private RestaurantOwnerRoleResolver $roles) {}

    private function restaurant(RestaurantPayoutFilters $request): Restaurant
    {
        $actor = $request->user();
        abort_unless($actor instanceof Admin && $actor->status && $actor->email_verified_at && $this->roles->isOwner($actor),
            403, 'An active, verified restaurant owner account is required.');

        return Restaurant::where('admin_id', $actor->id)->orderBy('id')->firstOrFail();
    }

    public function index(RestaurantPayoutFilters $request)
    {
        $restaurant = $this->restaurant($request);
        $report = $this->report->page($restaurant->id, $request->user(), $request->reportFilters());
        $rows = $report['rows'];
        $items = $rows->getCollection()->map(fn ($row) => [
            'id' => $row->id, 'order_id' => $row->order_id, 'order_number' => $row->order_number,
            ...$row->settlementData(), 'net_commission' => $row->effective_commission,
            'calculated_at' => $row->calculated_at?->toIso8601String(),
            'processed_at' => $row->processed_at?->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'message' => 'Restaurant payouts retrieved successfully.', 'data' => [
            'restaurant' => ['id' => $restaurant->id, 'name' => $restaurant->name],
            'filters' => array_merge(['sort_by' => 'date', 'sort_dir' => 'desc', 'per_page' => 5], $request->validated()),
            'payouts' => $items,
            'totals' => $report['totals']->map(fn ($total) => [
                'currency' => $total->currency, 'record_count' => (int) $total->record_count,
                ...collect((array) $total)->except(['currency', 'record_count'])->map(fn ($amount) => CommissionRefundAmounts::money(CommissionRefundAmounts::cents($amount)))->all(),
            ]),
            'pagination' => ['current_page' => $rows->currentPage(), 'per_page' => $rows->perPage(),
                'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'from' => $rows->firstItem(), 'to' => $rows->lastItem()],
            'filter_options' => ['statuses' => OrderCommission::STATUSES, 'sort_by' => array_keys(RestaurantPayoutReport::SORTS),
                'currencies' => OrderCommission::where('restaurant_id', $restaurant->id)->distinct()->orderBy('currency')->pluck('currency')],
        ]]);
    }

    public function export(RestaurantPayoutFilters $request)
    {
        $restaurant = $this->restaurant($request);
        $query = $this->report->query($restaurant->id, $request->user(), $request->reportFilters());
        $filename = (Str::slug($restaurant->name) ?: 'restaurant-'.$restaurant->id).'-payouts-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(new RestaurantPayoutExport($query, 'xlsx'), $filename,
            \Maatwebsite\Excel\Excel::XLSX, ['Cache-Control' => 'private, no-store']);
    }
}
