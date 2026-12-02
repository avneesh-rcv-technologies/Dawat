<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Modules\Restaurant\Http\Requests\CustomerRestaurantFilters;
use Modules\Restaurant\Services\RestaurantService;
use Modules\Filemanager\Services\FileService;
use Modules\Rating\Models\Rating;
use Modules\Restaurant\Models\Restaurant;
use Throwable;

class RestaurantController extends Controller
{
    public function __construct(
        protected RestaurantService $restaurantService,
        protected FileService $fileService
    ) {}

    /**
     * get restaurant list
     */
    public function index(CustomerRestaurantFilters $request)
    {
        // Get admin gallery images for home screen
        $adminGalleryRaw = $this->fileService->getFiles('admin_gallery', 1);

        // Format admin gallery
        $adminGallery = collect($adminGalleryRaw)->map(function ($image) {
            return [
                'id' => $image['id'],
                'url' => $image['url'],
                'position' => $image['position'] ?? 0,
            ];
        })->values()->all();

        // Get restaurants with filters
        $filters = $request->validated();
        $filters['user_lat']  = $request->input('latitude');
        $filters['user_lng']  = $request->input('longitude');
        $filters['radius_miles'] = $request->input('radius_miles') ?? (float) fn_get_setting('general.restaurant_radius_miles', 0);

        $restaurants = $this->restaurantService->getAllRestaurants($filters);
        $restaurantIds = $restaurants->getCollection()->pluck('id');
        $ratingSummaries = Rating::query()
            ->selectRaw('ratable_id, ROUND(AVG(rating), 1) as average_rating, COUNT(*) as rating_count')
            ->where('ratable_type', Restaurant::class)
            ->whereIn('ratable_id', $restaurantIds)
            ->where('admin_status', 'approved')
            ->where('status', true)
            ->groupBy('ratable_id')
            ->get()
            ->keyBy('ratable_id');

        $items = $restaurants->getCollection()->map(function ($restaurant) use ($ratingSummaries) {
            $image = fn_get_image('restaurant', $restaurant->id);
            \Log::info('Restaurant ID: ' . $restaurant->id . ' - Image: ' . ($image ? $image['url'] : 'No image'));
            // Get today's hours and check if currently open
            $todayHours = $this->getTodayHours($restaurant);
            $isOpen = $this->isRestaurantOpen($restaurant);

            return [
                'id'          => $restaurant->id,
                'name'        => $restaurant->name,
                ...app(\Modules\Restaurant\Services\OrderAdvanceNotice::class)->policy($restaurant),
                'description' => $restaurant->description,
                'average_rating' => (float) ($ratingSummaries->get($restaurant->id)?->average_rating ?? 0),
                'rating_count' => (int) ($ratingSummaries->get($restaurant->id)?->rating_count ?? 0),
                'image'       => $image ? $image['url'] : null,
                // 'gallery_images' => $galleryImages,
                "food_type"  => $restaurant->food_type,
                "is_takeaway" => $restaurant->is_takeaway,
                "is_delivery" => $restaurant->is_delivery,
                "is_accepting_orders" => $restaurant->is_accepting_orders,
                "is_open" => $isOpen,
                "today_hours" => $todayHours,
                "holidays" => $restaurant->holidays ?? [],

                'distance_miles' => isset($restaurant->distance_miles)
                    ? round($restaurant->distance_miles, 2)
                    : null,

            ];
        });

        return response()->json([
            'success'      => true,
            'message'      => 'Restaurants fetched successfully.',
            'data'         => [
                'admin_gallery' => $adminGallery,
                'restaurants' => [
                    'items' => $items,
                    'current_page' => $restaurants->currentPage(),
                    'per_page'     => $restaurants->perPage(),
                    'total'        => $restaurants->total(),
                    'last_page'    => $restaurants->lastPage(),
                    'next_page' => $restaurants->appends($request->validated())->nextPageUrl(),
                    'prev_page' => $restaurants->previousPageUrl(),
                    'applied_filters' => $request->validated(),
                ],
            ],
        ]);
    }

    /**
     * Return primary address for the authenticated restaurant
     */
    public function address(Request $request)
    {
        try {
            $admin = $request->user('sanctum');
            if (!$admin) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            $restaurantModel = \Modules\Restaurant\Models\Restaurant::where('admin_id', $admin->id)->first();
            if (!$restaurantModel) {
                return response()->json(['success' => false, 'message' => 'Restaurant not found.'], 404);
            }

            $restaurant = $this->restaurantService->findRestaurantById($restaurantModel->id, ['addresses']);

            // Prefer the first (primary) address if exists
            $addressRecord = null;
            if (!empty($restaurant->addresses) && $restaurant->addresses->isNotEmpty()) {
                $addressRecord = $restaurant->addresses->first();
            }

            $address = [
                'address_line1' => $addressRecord->address_line_1 ?? $restaurant->address_line1 ?? null,
                'address_line2' => $addressRecord->address_line_2 ?? $restaurant->address_line2 ?? null,
                'city' => $addressRecord->city_name ?? $restaurant->city ?? null,
                'state' => $addressRecord->state_name ?? $restaurant->state ?? null,
                'country' => $addressRecord->country_name ?? $restaurant->country ?? null,
                'postal_code' => $addressRecord->zip_code ?? $restaurant->postal_code ?? null,
                'latitude' => $addressRecord->latitude ?? $restaurant->latitude ?? null,
                'longitude' => $addressRecord->longitude ?? $restaurant->longitude ?? null,
            ];

            return response()->json([
                'success' => true,
                'message' => 'Restaurant address fetched successfully.',
                'data' => ['restaurant_id' => $restaurant->id, 'address' => $address],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Restaurant not found or an error occurred.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Return public info (name, phone, description) for the authenticated restaurant
     */
    public function info(Request $request)
    {
        try {
            $admin = $request->user('sanctum');
            if (!$admin) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            $restaurantModel = \Modules\Restaurant\Models\Restaurant::where('admin_id', $admin->id)->first();
            if (!$restaurantModel) {
                return response()->json(['success' => false, 'message' => 'Restaurant not found.'], 404);
            }

            $restaurant = $this->restaurantService->findRestaurantById($restaurantModel->id);

            return response()->json([
                'success' => true,
                'message' => 'Restaurant info fetched successfully.',
                'data' => [
                    'id' => $restaurant->id,
                    'name' => $restaurant->name,
                    'phone' => $restaurant->phone,
                    'description' => $restaurant->description,
                    'image' => fn_get_image('restaurant', $restaurant->id)['url'] ?? null,
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Restaurant not found or an error occurred.',
            ], 404);
        }
    }

    /**
     * Return restaurant gallery images for the authenticated restaurant
     */
    public function gallery(Request $request)
    {
        try {
            $admin = $request->user('sanctum');
            if (!$admin) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }

            $restaurantModel = \Modules\Restaurant\Models\Restaurant::where('admin_id', $admin->id)->first();
            if (!$restaurantModel) {
                return response()->json(['success' => false, 'message' => 'Restaurant not found.'], 404);
            }

            $images = fn_get_images('restaurant_gallery', $restaurantModel->id) ?: [];

            return response()->json([
                'success' => true,
                'message' => 'Restaurant gallery fetched successfully.',
                'data' => ['restaurant_id' => $restaurantModel->id, 'images' => $images],
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch gallery images.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get the admin platform commission percentage.
     * Default is always 10 if the setting is missing or invalid.
     */
    public function getCommissionPercentage()
    {
        $value = fn_get_setting('general.platform_commission_percentage', 10);

        if ($value === null || $value === '' || !is_numeric($value)) {
            $value = 10;
        }

        $percentage = round(max(0, min(100, (float) $value)), 2);

        $displayLabel = sprintf('%s%% platform fee on each order', rtrim(rtrim(number_format($percentage, 2, '.', ''), '0'), '.'));

        return response()->json([
            'success' => true,
            'message' => 'Commission percentage fetched successfully.',
            'data' => [
                'commission_percentage' => $percentage,
                'default_percentage' => 10,
                'setting_key' => 'general.platform_commission_percentage',
                'label_text' => $displayLabel,
            ],
        ]);
    }

    private function getTodayHours($restaurant): ?array
    {
        return app(\Modules\Restaurant\Services\RestaurantAvailability::class)->todayHours($restaurant);
    }

    private function isRestaurantOpen($restaurant): bool
    {
        return app(\Modules\Restaurant\Services\RestaurantAvailability::class)->isOpen($restaurant);
    }
}
