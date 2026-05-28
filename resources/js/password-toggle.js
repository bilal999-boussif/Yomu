/**
 * Password visibility toggle (eye icon inside field).
 */
export function initPasswordToggle() {
    document.querySelectorAll('[data-password-toggle]').forEach((wrap) => {
        const input = wrap.querySelector('input[type="password"], input[type="text"][data-password-input]');
        const btn = wrap.querySelector('[data-password-toggle-btn]');
        const icon = btn?.querySelector('i');

        if (!input || !btn || !icon) {
            return;
        }

        if (wrap.dataset.passwordToggleReady) {
            return;
        }
        wrap.dataset.passwordToggleReady = '1';

        const setVisible = (visible) => {
            input.type = visible ? 'text' : 'password';
            btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
            btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            icon.classList.toggle('fa-eye', !visible);
            icon.classList.toggle('fa-eye-slash', visible);
            icon.classList.toggle('fa-regular', !visible);
            icon.classList.toggle('fa-solid', visible);
        };

        btn.addEventListener('click', () => {
            setVisible(input.type === 'password');
        });
    });
}
