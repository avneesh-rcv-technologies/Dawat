@php($content = \Modules\Notifications\Support\NotificationContent::forDisplay($notification))
<article class="ni-message">
    <header class="ni-message-header">
        <span class="ni-label">NOTIFICATION</span>
        <h2 tabindex="-1" data-reader-title>{{ $content['title'] }}</h2>
        <div class="ni-message-meta"><time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('d M Y, h:i A') }}</time><span class="ni-read-label">Read</span></div>
    </header>
    @if($content['isHtml'])
        <iframe title="Notification message" srcdoc="{{ $content['body'] }}" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" class="ni-email"></iframe>
    @else
        <iframe title="Notification message" srcdoc="{{ \Modules\Notifications\Support\NotificationMessageLayout::render($content['title'], $content['body'] ?: 'No additional details.') }}" sandbox="allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" class="ni-email"></iframe>
    @endif
    @if($content['contactQueryId'])
        <div class="ni-message-actions"><a class="ni-button ni-button-primary" href="{{ route('website.contact-queries.show', $content['contactQueryId']) }}">View contact query <span aria-hidden="true">↗</span></a></div>
    @endif
</article>
