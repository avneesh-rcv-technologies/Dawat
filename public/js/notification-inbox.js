(() => {
    const inbox = document.querySelector('[data-notification-inbox]');
    if (!inbox) return;
    const reader = inbox.querySelector('[data-reader-content]');
    if (!reader) return;
    const status = inbox.querySelector('[data-reader-status]');
    const allRead = inbox.querySelector('.notification-mark-all-read');
    let requestVersion = 0;
    let countVersion = 0;
    let unreadCount = Number(inbox.dataset.unreadCount) || 0;
    let selectedLink = null;

    function applyUnreadCount(count) {
        unreadCount = count;
        inbox.querySelector('[data-inbox-unread]').textContent = ` ${count} unread.`;
        allRead.dataset.read = count > 0 ? 'true' : 'false';
        allRead.textContent = count > 0 ? 'Mark all as read' : 'Mark all as unread';
        const indicator = document.getElementById('notification-unread-indicator');
        if (indicator) indicator.style.display = count > 0 ? 'flex' : 'none';
    }

    function setReaderRead(read) {
        const label = reader.querySelector('.ni-read-label');
        if (!label) return;
        label.textContent = read ? 'Read' : 'Unread';
        label.classList.toggle('is-unread', !read);
    }

    function setRead(row, read) {
        row.classList.toggle('is-unread', !read);
        row.querySelector('[data-read-description]').textContent = read ? 'Read' : 'Unread';
        row.querySelector('.ni-item-icon').textContent = read ? 'drafts' : 'mark_email_unread';
        const toggle = row.querySelector('.notification-read-toggle');
        const label = read ? 'Mark as unread' : 'Mark as read';
        toggle.title = label;
        toggle.setAttribute('aria-label', label);
        toggle.querySelector('span').textContent = read ? 'mark_email_unread' : 'mark_email_read';
    }

    async function updateUnreadCount() {
        const version = ++countVersion;
        try {
            const response = await fetch(inbox.dataset.countUrl, {
                credentials: 'same-origin', headers: { Accept: 'application/json' }
            });
            if (!response.ok) return;
            const data = await response.json();
            if (version !== countVersion || !Number.isInteger(data.count) || data.count < 0) return;
            applyUnreadCount(data.count);
        } catch (_) { /* Keep the inbox usable if the badge refresh fails. */ }
    }

    async function openNotification(link) {
        const version = ++requestVersion;
        selectedLink = link;
        inbox.querySelectorAll('.ni-item').forEach(row => row.classList.remove('is-selected'));
        inbox.querySelectorAll('[data-notification-open]').forEach(item => item.removeAttribute('aria-current'));
        const row = link.closest('.ni-item');
        row.classList.add('is-selected');
        link.setAttribute('aria-current', 'true');
        inbox.classList.add('is-reading');
        reader.setAttribute('aria-busy', 'true');
        status.textContent = 'Loading notification…';
        reader.innerHTML = '<div class="ni-empty"><span class="material-icons-outlined" aria-hidden="true">hourglass_empty</span><h3>Loading message…</h3><p>Your notification will appear here.</p></div>';
        const url = new URL(link.href);
        url.searchParams.set('preview', '1');
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            if (!response.ok || result.success !== true || typeof result.html !== 'string') {
                throw new Error('Unable to load this notification.');
            }
            // Even a superseded request may have marked its message as read on the server.
            const wasUnread = row.classList.contains('is-unread');
            setRead(row, true);
            applyUnreadCount(Math.max(0, unreadCount - (wasUnread ? 1 : 0)));
            updateUnreadCount();
            if (version !== requestVersion) return;
            reader.innerHTML = result.html;
            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.set('notification', row.dataset.notificationId);
            window.history.replaceState(null, '', pageUrl);
            status.textContent = 'Notification loaded.';
            reader.scrollTop = 0;
            reader.querySelector('[data-reader-title]')?.focus({ preventScroll: true });
        } catch (_) {
            if (version !== requestVersion) return;
            status.textContent = 'Unable to load notification.';
            reader.innerHTML = '<div class="ni-empty"><span class="material-icons-outlined" aria-hidden="true">error_outline</span><h3>Unable to load this message</h3><p>Please try loading this notification again.</p><button type="button" class="ni-button" data-reader-retry style="margin-top:16px">Try again</button></div>';
        } finally {
            if (version === requestVersion) reader.removeAttribute('aria-busy');
        }
    }

    inbox.addEventListener('click', event => {
        const link = event.target.closest('[data-notification-open]');
        if (link) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            event.preventDefault();
            openNotification(link);
        } else if (event.target.closest('[data-reader-back]')) {
            ++requestVersion;
            reader.removeAttribute('aria-busy');
            inbox.classList.remove('is-reading');
            selectedLink?.focus({ preventScroll: true });
        } else if (event.target.closest('[data-reader-retry]') && selectedLink) {
            openNotification(selectedLink);
        }
    });

    document.addEventListener('notifications:updated', event => {
        const { button, result } = event.detail;
        if (!inbox.contains(button)) return;
        event.preventDefault();
        ++countVersion;
        if (button.classList.contains('notification-mark-all-read')) {
            const read = result.read !== false;
            inbox.querySelectorAll('.ni-item').forEach(row => setRead(row, read));
            setReaderRead(read);
            applyUnreadCount(result.unread_count ?? (read ? 0 : Number(inbox.dataset.total)));
        } else {
            const row = button.closest('.ni-item');
            const wasUnread = row.classList.contains('is-unread');
            setRead(row, result.read);
            applyUnreadCount(Math.max(0, unreadCount + ((result.read ? 0 : 1) - (wasUnread ? 1 : 0))));
            if (row.classList.contains('is-selected')) {
                setReaderRead(result.read);
            }
        }
        status.textContent = 'Notification read status updated.';
        updateUnreadCount();
    });

    const initialId = new URL(window.location.href).searchParams.get('notification');
    applyUnreadCount(unreadCount);
    if (initialId) {
        const row = Array.from(inbox.querySelectorAll('.ni-item')).find(item => item.dataset.notificationId === initialId);
        const link = row?.querySelector('[data-notification-open]');
        if (link) openNotification(link);
    }
})();
