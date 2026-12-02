<?php

namespace Modules\Restaurant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Services\RestaurantApprovalAccess;
use Modules\Restaurant\Services\RestaurantPayoutReport;

class OwnerPayoutController extends Controller
{
    public function index(Request $request, RestaurantPayoutReport $report)
    {
        $owner = $request->user('admin');
        abort_unless($owner && $owner->status && app(RestaurantApprovalAccess::class)->isOwner($owner)
            && $owner->hasPermission('admin.restaurant.payouts.index'), 403);
        $restaurant = Restaurant::where('admin_id', $owner->id)->orderBy('id')->firstOrFail();
        $payoutData = $report->page($restaurant->id, $owner, $report->filters($request));
        $payoutData['rows']->appends(['tab' => null]);

        return response()->view('restaurant::admin.payouts', [
            'restaurant' => $restaurant, 'payoutData' => $payoutData, 'ownerPayoutPage' => true,
        ])->header('Cache-Control', 'no-store, private');
    }
}
