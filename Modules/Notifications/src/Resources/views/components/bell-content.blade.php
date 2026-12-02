<div class="nb-header">
    <div><h3 id="notification-popover-title">Recent notifications <span class="nb-count">{{ $notifCount }}</span></h3><p>{{ $notifCount > 0 ? $notifCount.' unread messages' : 'You’re all caught up' }}</p></div>
    @if($notifications->isNotEmpty())
        <button type="button" class="notification-mark-all-read nb-bulk" data-url="{{ route('notifications.bell.mark-all-as-read') }}" data-read="{{ $notifCount > 0 ? 'true' : 'false' }}">{{ $notifCount > 0 ? 'Mark all read' : 'Mark all unread' }}</button>
    @endif
</div>
<div class="nb-list">
    @forelse($notifications as $notification)
        @php
            $content = \Modules\Notifications\Support\NotificationContent::forDisplay($notification);
            $unread = is_null($notification->read_at);
        @endphp
        <div class="nb-item {{ $unread ? 'is-unread' : '' }}">
            <a href="{{ route('system.notifications', ['notification' => $notification->id]) }}" class="nb-message">
                <span class="nb-icon material-icons-outlined" aria-hidden="true">{{ $unread ? 'mark_email_unread' : 'drafts' }}</span>
                <span class="nb-copy"><span class="nb-title">{{ $content['title'] }}</span><span class="nb-preview">{{ \Illuminate\Support\Str::limit($content['preview'], 110) }}</span><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d M, h:i A') }}</time></span>
                @if($unread)<span class="nb-unread-dot" aria-label="Unread"></span>@endif
            </a>
            <button type="button" class="notification-read-toggle nb-toggle" data-url="{{ route('notifications.bell.toggle-read-status', $notification->id) }}" aria-label="{{ $unread ? 'Mark as read' : 'Mark as unread' }}" title="{{ $unread ? 'Mark as read' : 'Mark as unread' }}"><span class="material-icons-outlined" aria-hidden="true">{{ $unread ? 'mark_email_read' : 'mark_email_unread' }}</span></button>
        </div>
    @empty
        <div class="nb-empty"><span class="material-icons-outlined" aria-hidden="true">notifications_none</span><strong>No notifications yet</strong><p>Your latest updates will appear here.</p></div>
    @endforelse
</div>
<a class="nb-footer" href="{{ route('system.notifications') }}">Open notification inbox <span class="material-icons-outlined" aria-hidden="true">arrow_forward</span></a>
