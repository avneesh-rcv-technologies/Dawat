<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use Modules\Restaurant\Http\Requests\RestaurantAnalyticsFilters;
use Modules\Restaurant\Services\RestaurantAnalyticsService;

class RestaurantAnalyticsController
{
    public function __construct(private RestaurantAnalyticsService $service) {}

    public function __invoke(RestaurantAnalyticsFilters $request)
    {
        $restaurant = $this->service->ownedRestaurant($request->user());
        $data = $this->service->report($restaurant, $request->validated());
        if ($request->input('format') === 'html' || $request->boolean('include_html')) {
            $html = view('restaurant::analytics.mobile', ['analytics' => $data])->render();
            if ($request->input('format') === 'html') {
                return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
            }
            $data['html'] = $html;
        }

        return response()->json(['success' => true, 'message' => 'Restaurant analytics retrieved successfully.', 'data' => $data]);
    }
}
