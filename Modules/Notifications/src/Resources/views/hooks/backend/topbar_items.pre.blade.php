@php
    use Modules\Notifications\Models\Notification;
    $admin = auth($guard)->user();
    $notifications = collect([]);
    $notifCount = 0;
    if ($admin) {
        $notifications = Notification::where('notifiable_type', get_class($admin))
            ->where('notifiable_id', $admin->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
            
        $notifCount = Notification::where('notifiable_type', get_class($admin))
            ->where('notifiable_id', $admin->id)
            ->whereNull('read_at')
            ->count();
    }
@endphp

<link rel="stylesheet" href="{{ asset('css/notification-bell.css') }}?v={{ filemtime(public_path('css/notification-bell.css')) }}">
<div class="relative" id="notifications-dropdown">
    <button id="notifications-btn" type="button" aria-label="Notifications, {{ $notifCount }} unread" aria-expanded="false" aria-controls="notifications-dropdown-menu">
        <span class="material-icons-outlined" aria-hidden="true">notifications</span>
        <span id="notification-unread-indicator" aria-hidden="true" style="display: {{ $notifCount > 0 ? 'block' : 'none' }};"></span>
    </button>
    <div id="notifications-dropdown-menu" class="notification-popover hidden" role="region" aria-labelledby="notification-popover-title">
        <div id="notification-bell-content">@include('notifications::components.bell-content')</div>
    </div>
    <span id="notification-bell-announcement" role="status" aria-live="polite"></span>
</div>
<script>
(() => {
    const button = document.getElementById('notifications-btn');
    const dropdown = document.getElementById('notifications-dropdown-menu');
    const container = document.getElementById('notifications-dropdown');
    if (!button || !dropdown || !container) return;
    let loading = false;
    let refreshAgain = false;
    const refresh = async () => {
        if (document.hidden) return;
        if (loading) { refreshAgain = true; return; }
        loading = true;
        try {
            const response = await fetch(@js(route('notifications.bell.recent', ['fragment' => 1])), {
                credentials: 'same-origin', headers: { Accept: 'application/json' }
            });
            if (response.status === 401) {
                const data = await response.json();
                if (data.redirect_url) window.location.assign(data.redirect_url);
                return;
            }
            if (!response.ok) return;
            const data = await response.json();
            if (typeof data.html !== 'string') return;
            document.getElementById('notification-bell-content').innerHTML = data.html;
            document.getElementById('notification-unread-indicator').style.display = data.count > 0 ? 'block' : 'none';
            button.setAttribute('aria-label', `Notifications, ${data.count} unread`);
        } catch (_) {
            // Keep the current content when the connection is interrupted.
        } finally {
            loading = false;
            if (refreshAgain) { refreshAgain = false; refresh(); }
        }
    };
    const close = () => { dropdown.classList.add('hidden'); button.setAttribute('aria-expanded', 'false'); };
    button.addEventListener('click', event => {
        event.stopPropagation();
        const opening = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden', !opening);
        button.setAttribute('aria-expanded', String(opening));
        if (opening) refresh();
    });
    document.addEventListener('click', event => { if (!container.contains(event.target)) close(); });
    container.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !dropdown.classList.contains('hidden')) {
            event.preventDefault(); close(); button.focus();
        }
    });
    document.addEventListener('notifications:updated', event => {
        if (!container.contains(event.detail.button)) return;
        event.preventDefault();
        document.getElementById('notification-bell-announcement').textContent = 'Notification read status updated.';
        refresh();
    });
    setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
</script>
@include('notifications::components.read_actions')
