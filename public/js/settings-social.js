(() => {
    const initialize = () => document.querySelectorAll('[data-social-settings]').forEach(panel => {
        if (panel.dataset.socialInitialized) return;
        panel.dataset.socialInitialized = 'true';
        const rows = panel.querySelector('[data-social-rows]');
        const add = panel.querySelector('[data-add-social]');
        const empty = panel.querySelector('[data-social-empty]');
        const status = panel.querySelector('[data-social-status]');
        const template = panel.querySelector('[data-social-row-template]');
        let nextIndex = Number(rows.dataset.nextIndex);
        const update = () => {
            const count = rows.querySelectorAll('[data-social-row]').length;
            empty.hidden = count > 0;
            add.disabled = count >= 30;
            status.textContent = count >= 30 ? 'You can save up to 30 social links.' : '';
        };
        add.addEventListener('click', () => {
            if (add.disabled) return;
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
            update();
            rows.lastElementChild.querySelector('input').focus();
        });
        rows.addEventListener('click', event => {
            const remove = event.target.closest('[data-remove-social]');
            if (!remove) return;
            remove.closest('[data-social-row]').remove();
            update();
            add.focus();
        });
        panel.closest('form').addEventListener('invalid', event => {
            if (panel.contains(event.target)) document.querySelector('button[data-tab="social"]')?.click();
        }, true);
        // Keep the Social tab selected after the existing AJAX save redirects.
        panel.closest('form').addEventListener('submit', () => {
            const form = panel.closest('form');
            const tab = document.getElementById('tab-social');
            const url = new URL(form.action, window.location.origin);
            if (!tab.classList.contains('hidden')) url.searchParams.set('tab', 'social');
            else url.searchParams.delete('tab');
            form.action = url.toString();
        }, true);
        update();
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
