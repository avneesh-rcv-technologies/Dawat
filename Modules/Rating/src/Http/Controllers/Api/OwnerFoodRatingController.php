<?php

namespace Modules\Rating\Http\Controllers\Api;

use Illuminate\Http\Request;
use Modules\Rating\Http\Requests\OwnerRatingFilters;
use Modules\Rating\Http\Resources\OwnerFoodRatingResource;
use Modules\Rating\Services\OwnerFoodRatingService;

class OwnerFoodRatingController
{
    public function __construct(private OwnerFoodRatingService $service) {}

    public function index(OwnerRatingFilters $request)
    {
        $restaurant = $this->service->ownedRestaurant($request->user());
        $filters = $request->validated();
        $page = $this->service->listing($restaurant, $filters);

        return response()->json([
            'success' => true, 'message' => 'Food item ratings retrieved successfully.',
            'data' => $page->getCollection()->map(fn ($rating) => (new OwnerFoodRatingResource($rating))->resolve($request)),
            'meta' => ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(),
                'total' => $page->total(), 'last_page' => $page->lastPage(),
                'next_page' => $page->nextPageUrl(), 'prev_page' => $page->previousPageUrl()],
            'counts' => $this->service->counts($restaurant, $filters),
            'filters' => $filters,
            'filter_options' => ['status' => ['pending', 'approved', 'rejected']],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $restaurant = $this->service->ownedRestaurant($request->user());

        return response()->json(['success' => true, 'message' => 'Food item rating retrieved successfully.',
            'data' => (new OwnerFoodRatingResource($this->service->find($restaurant, $id)))->resolve($request)]);
    }

    public function updateStatus(Request $request, int $id)
    {
        $restaurant = $this->service->ownedRestaurant($request->user());
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['required_if:status,rejected', 'nullable', 'string', 'max:2000'],
            'restaurant_id' => ['prohibited'], 'ratable_type' => ['prohibited'], 'ratable_id' => ['prohibited'],
            'admin_status' => ['prohibited'], 'is_approved' => ['prohibited'], 'restaurant_approved_by' => ['prohibited'],
        ]);
        $rating = $this->service->decide($restaurant, $id, $request->user(), $data['status'], $data['rejection_reason'] ?? null);

        return response()->json(['success' => true, 'message' => 'Food item rating decision saved.',
            'data' => (new OwnerFoodRatingResource($rating))->resolve($request)]);
    }

    public function destroy(Request $request, int $id)
    {
        $restaurant = $this->service->ownedRestaurant($request->user());
        $this->service->delete($restaurant, $id);

        return response()->json(['success' => true, 'message' => 'Food item rating deleted successfully.', 'data' => ['id' => $id]]);
    }
}
