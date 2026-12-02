@extends('backend::layouts.app')

@section('title', 'Notifications')
@section('content-class', 'px-4 md:px-8 py-6')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Notifications'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Notifications" />
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/notification-inbox.css') }}?v={{ filemtime(public_path('css/notification-inbox.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/notification-inbox.js') }}?v={{ filemtime(public_path('js/notification-inbox.js')) }}" defer></script>
@endpush

@section('content')
<div class="ni-inbox" data-notification-inbox data-total="{{ $notifications->total() }}" data-unread-count="{{ $unreadCount ?? 0 }}" data-count-url="{{ route('notifications.bell.unread-count') }}">
    <header class="ni-toolbar">
        <div><h2>Your inbox <span class="ni-total">{{ $notifications->total() }}</span></h2><p>Stay up to date with your latest activity.<span data-inbox-unread>@if(isset($unreadCount)) {{ $unreadCount }} unread.@endif</span></p></div>
        <button type="button" class="notification-mark-all-read ni-button" data-url="{{ route('notifications.bell.mark-all-as-read') }}" data-read="{{ ($hasUnreadNotifications ?? false) ? 'true' : 'false' }}" @disabled($notifications->total() === 0)>{{ ($hasUnreadNotifications ?? false) ? 'Mark all as read' : 'Mark all as unread' }}</button>
    </header>
    @if($notifications->isEmpty())
        <div class="ni-empty ni-empty-inbox"><span class="material-icons-outlined" aria-hidden="true">notifications_none</span><h3>You’re all caught up</h3><p>Your notifications will appear here.</p></div>
    @else
        <div class="ni-workspace">
            <section class="ni-list-pane" aria-label="Notification list">
                <div class="ni-list-heading"><span>All notifications</span><span>Newest first</span></div>
                <ul class="ni-list">
                    @foreach($notifications as $notification)
                        @php
                            $content = \Modules\Notifications\Support\NotificationContent::forDisplay($notification);
                            $unread = is_null($notification->read_at);
                        @endphp
                        <li class="ni-item {{ $unread ? 'is-unread' : '' }}" data-notification-id="{{ $notification->id }}">
                            <a href="{{ route('system.notification-show', $notification->id) }}" class="ni-open" data-notification-open aria-controls="notification-reader">
                                <span class="ni-item-icon material-icons-outlined" aria-hidden="true">{{ $unread ? 'mark_email_unread' : 'drafts' }}</span>
                                <span class="ni-item-copy"><span class="ni-item-title">{{ $content['title'] }}</span><span class="ni-item-preview">{{ \Illuminate\Support\Str::limit($content['preview'], 140) }}</span><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d M, h:i A') }}</time></span>
                                <span class="ni-unread-dot" aria-hidden="true"></span><span class="ni-sr-only" data-read-description>{{ $unread ? 'Unread' : 'Read' }}</span>
                            </a>
                            <button type="button" class="notification-read-toggle ni-toggle" data-url="{{ route('notifications.bell.toggle-read-status', $notification->id) }}" aria-label="{{ $unread ? 'Mark as read' : 'Mark as unread' }}" title="{{ $unread ? 'Mark as read' : 'Mark as unread' }}"><span class="material-icons-outlined" aria-hidden="true">{{ $unread ? 'mark_email_read' : 'mark_email_unread' }}</span></button>
                        </li>
                    @endforeach
                </ul>
                <div class="ni-pagination">@include('notifications::components.pagination', ['paginator' => $notifications])</div>
            </section>
            <section class="ni-reader-pane" aria-label="Notification details" id="notification-reader">
                <div class="ni-reader-toolbar"><button type="button" class="ni-button ni-reader-back" data-reader-back><span aria-hidden="true">←</span> Back to inbox</button><span class="ni-reader-caption">Message details</span></div>
                <p class="ni-sr-only" role="status" aria-live="polite" data-reader-status></p>
                <div class="ni-reader-content" data-reader-content>
                    <div class="ni-empty"><span class="material-icons-outlined" aria-hidden="true">mark_email_read</span><h3>Select a notification</h3><p>Choose a message from your inbox to read it here.</p></div>
                </div>
            </section>
        </div>
    @endif
</div>
@include('notifications::components.read_actions')
@endsection
