/**
 * Instant feedback on navigation and form submits (full page loads).
 */
export function initNavigationLoading() {
    const loader = document.getElementById('yomu-page-loader');
    if (!loader) {
        return;
    }

    let armed = false;

    const show = (label = 'Loading…') => {
        armed = true;
        const text = loader.querySelector('[data-loader-text]');
        if (text) {
            text.textContent = label;
        }
        loader.hidden = false;
        loader.setAttribute('aria-busy', 'true');
        document.documentElement.classList.add('yomu-is-loading');
    };

    const hide = () => {
        armed = false;
        loader.hidden = true;
        loader.setAttribute('aria-busy', 'false');
        document.documentElement.classList.remove('yomu-is-loading');
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }
        if (link.origin !== window.location.origin) {
            return;
        }
        if (link.hash && link.pathname === window.location.pathname) {
            return;
        }
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        if (link.dataset.noLoader !== undefined) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) {
            return;
        }

        show(link.dataset.loaderLabel || 'Loading…');
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        if (form.target === '_blank' || form.dataset.noLoader !== undefined) {
            return;
        }
        if (form.method.toLowerCase() === 'get' && !form.action) {
            return;
        }

        show(form.dataset.loaderLabel || 'Submitting…');
    }, true);

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            hide();
        }
    });

    window.addEventListener('beforeunload', () => {
        if (armed) {
            show();
        }
    });
}
