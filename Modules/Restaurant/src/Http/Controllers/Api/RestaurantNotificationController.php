<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use Illuminate\Http\Request;
use Modules\Restaurant\Http\Requests\RestaurantNotificationFilters;
use Modules\Restaurant\Services\RestaurantNotificationService;

class RestaurantNotificationController
{
    public function __construct(private RestaurantNotificationService $service) {}

    public function index(RestaurantNotificationFilters $request)
    {
        $owner = $this->service->owner($request->user());
        $filters = $request->validated();
        $rows = $this->service->query($owner, $filters)
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc')
            ->orderBy('id', $filters['sort_dir'] ?? 'desc')->paginate($filters['per_page'] ?? 20);

        return response()->json(['success' => true, 'data' => [
            'notifications' => $rows->getCollection()->map(fn ($row) => $this->service->present($row))->values(),
            'unread_count' => $this->service->unreadCount($owner),
            'filters' => array_merge(['status' => 'all', 'sort_by' => 'created_at', 'sort_dir' => 'desc'], $filters),
            'pagination' => ['current_page' => $rows->currentPage(), 'per_page' => $rows->perPage(),
                'total' => $rows->total(), 'last_page' => $rows->lastPage(), 'from' => $rows->firstItem(), 'to' => $rows->lastItem()],
            'filter_options' => ['statuses' => ['all', 'read', 'unread'],
                'types' => $this->service->query($owner)->distinct()->orderBy('type')->pluck('type')],
        ]]);
    }

    public function unreadCount(Request $request)
    {
        $owner = $this->service->owner($request->user());

        return response()->json(['success' => true, 'data' => ['unread_count' => $this->service->unreadCount($owner)]]);
    }

    public function markAsRead(Request $request, int $id)
    {
        return $this->setRead($request, $id, true);
    }

    public function markAsUnread(Request $request, int $id)
    {
        return $this->setRead($request, $id, false);
    }

    private function setRead(Request $request, int $id, bool $read)
    {
        $owner = $this->service->owner($request->user());
        $notification = $this->service->setRead($owner, $id, $read);

        return response()->json(['success' => true, 'message' => $read ? 'Notification marked as read.' : 'Notification marked as unread.',
            'data' => ['notification' => $this->service->present($notification), 'unread_count' => $this->service->unreadCount($owner)]]);
    }

    public function markAllAsRead(Request $request)
    {
        return $this->setAllRead($request, true);
    }

    public function markAllAsUnread(Request $request)
    {
        return $this->setAllRead($request, false);
    }

    private function setAllRead(Request $request, bool $read)
    {
        $owner = $this->service->owner($request->user());
        $updated = $this->service->setAllRead($owner, $read);

        return response()->json(['success' => true, 'message' => $read ? 'All notifications marked as read.' : 'All notifications marked as unread.',
            'data' => ['updated_count' => $updated, 'unread_count' => $this->service->unreadCount($owner)]]);
    }
}
