(() => {
    document.querySelectorAll('[data-suggest-password]').forEach(button => {
        const form = button.closest('form');
        const password = form?.elements.namedItem('password');
        const confirmation = form?.elements.namedItem('password_confirmation');
        const status = form?.querySelector('[data-password-suggestion-status]');
        if (!password || !confirmation || !status) return;

        button.addEventListener('click', async () => {
            if (password.disabled || confirmation.disabled || button.disabled) return;
            if ((password.value || confirmation.value) && !window.confirm('Replace the entered password with a generated password?')) return;
            const previousPassword = password.value;
            const previousConfirmation = confirmation.value;
            button.disabled = true;
            status.textContent = 'Generating a strong password…';
            try {
                const response = await fetch(button.dataset.suggestPassword, {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ length: 12 }),
                });
                const result = await response.json();
                const value = result.data?.password;
                if (!response.ok || result.success !== true || typeof value !== 'string' || value.length !== 12
                    || !/[A-Z]/.test(value) || !/[a-z]/.test(value) || !/[0-9]/.test(value) || !/[^a-zA-Z0-9\s]/.test(value)) {
                    throw new Error('Unable to generate a password. Please try again.');
                }
                // A pending request must not overwrite a form that has since been submitted.
                if (password.disabled || confirmation.disabled) {
                    status.textContent = 'Please wait for the current form action, then try again.';
                    return;
                }
                if (password.value !== previousPassword || confirmation.value !== previousConfirmation) {
                    status.textContent = 'Your password was edited while generating. Click Suggest strong password to try again.';
                    return;
                }
                [password, confirmation].forEach(input => {
                    input.value = value;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                });
                status.textContent = 'A strong 12-character password has been filled in both fields. Save it in your password manager.';
            } catch {
                status.textContent = 'Unable to generate a password. Please try again.';
            } finally {
                button.disabled = false;
            }
        });
    });
})();
