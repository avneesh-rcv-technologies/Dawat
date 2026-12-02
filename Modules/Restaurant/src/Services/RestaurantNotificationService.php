<?php

namespace Modules\Restaurant\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Modules\Acl\Models\Admin;
use Modules\Notifications\Models\Notification;
use Modules\Restaurant\Models\Restaurant;

class RestaurantNotificationService
{
    public function __construct(private RestaurantOwnerRoleResolver $roles) {}

    public function owner($actor): Admin
    {
        abort_unless($actor instanceof Admin && $actor->status && $actor->email_verified_at && $this->roles->isOwner($actor),
            403, 'An active, verified restaurant owner account is required.');
        abort_unless(Restaurant::where('admin_id', $actor->id)->exists(), 404, 'Restaurant not found.');

        return $actor;
    }

    public function query(Admin $owner, array $filters = []): Builder
    {
        $query = Notification::where('notifiable_id', $owner->id)
            ->whereIn('notifiable_type', array_unique([$owner->getMorphClass(), get_class($owner)]));
        if (($filters['status'] ?? null) === 'read') {
            $query->whereNotNull('read_at');
        } elseif (($filters['status'] ?? null) === 'unread') {
            $query->whereNull('read_at');
        }
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (trim($filters['search'] ?? '') !== '') {
            $search = '%'.addcslashes(trim($filters['search']), '%_\\').'%';
            $query->where(fn ($query) => $query->where('data', 'like', $search)->orWhere('type', 'like', $search));
        }
        foreach (['date_from' => '>=', 'date_to' => '<='] as $key => $operator) {
            if (! empty($filters[$key])) {
                $query->whereDate('created_at', $operator, $filters[$key]);
            }
        }

        return $query;
    }

    public function unreadCount(Admin $owner): int
    {
        return $this->query($owner)->whereNull('read_at')->count();
    }

    public function setRead(Admin $owner, int $id, bool $read): Notification
    {
        $query = $this->query($owner)->whereKey($id);
        (clone $query)->firstOrFail();
        // Conditional updates preserve the first read timestamp, including concurrent requests.
        if ($read) {
            (clone $query)->whereNull('read_at')->update(['read_at' => now()]);
        } else {
            (clone $query)->whereNotNull('read_at')->update(['read_at' => null]);
        }

        return $query->firstOrFail();
    }

    public function setAllRead(Admin $owner, bool $read): int
    {
        $query = $this->query($owner);

        return $read ? $query->whereNull('read_at')->update(['read_at' => now()])
            : $query->whereNotNull('read_at')->update(['read_at' => null]);
    }

    public function present(Notification $notification): array
    {
        $data = $notification->data ?? $notification->getRawOriginal('data');
        for ($depth = 0; is_string($data) && $depth < 2; $depth++) {
            $decoded = json_decode($data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }
            $data = $decoded;
        }
        $text = fn ($value) => is_scalar($value) ? trim(strip_tags(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) : '';
        $fallback = Str::headline(preg_replace('/Notification$/', '', class_basename($notification->type))) ?: 'Notification';

        return [
            'id' => $notification->id, 'type' => $notification->type,
            'title' => $text(is_array($data) ? ($data['title'] ?? $data['subject'] ?? $fallback) : $fallback),
            'message' => $text(is_array($data) ? ($data['message'] ?? $data['body'] ?? $data['content'] ?? '') : $data),
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
