function initAdminShell() {
    const shell = document.querySelector('[data-admin-shell]');
    if (!shell) return;

    const backdrop = shell.querySelector('[data-admin-backdrop]');
    const toggleButtons = Array.from(document.querySelectorAll('[data-admin-mobile-toggle]'));
    const sidebar = shell.querySelector('#admin-sidebar');

    const setShellOpen = (open) => {
        const isDesktop = window.innerWidth >= 1024;
        shell.classList.toggle('pc-nav-open', open);
        shell.classList.toggle('sidebar-collapsed', !open && isDesktop);
        backdrop?.classList.toggle('is-active', open && !isDesktop);
        toggleButtons.forEach((btn) => btn.setAttribute('aria-expanded', String(open)));
        if (sidebar) {
            sidebar.setAttribute('aria-hidden', String(!open));
            sidebar.style.transform = open ? 'translateX(0)' : 'translateX(-100%)';
            sidebar.style.left = open || !isDesktop ? '0' : '-260px';
        }
    };

    const closeShell = () => setShellOpen(false);

    const isShellOpen = () => {
        const isDesktop = window.innerWidth >= 1024;
        return isDesktop ? !shell.classList.contains('sidebar-collapsed') : shell.classList.contains('pc-nav-open');
    };

    toggleButtons.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            setShellOpen(!isShellOpen());
        });
    });

    backdrop?.addEventListener('click', closeShell);

    shell.querySelectorAll('.yomu-admin-sidebar .yomu-nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) closeShell();
        });
    });
}

function initAdminToasts() {
    const stack = document.querySelector('[data-admin-toasts]');
    if (!stack) return;

    const flash = stack.dataset.flash ? JSON.parse(stack.dataset.flash) : [];
    const errors = stack.dataset.errors ? JSON.parse(stack.dataset.errors) : [];

    flash.forEach((msg) => pushToast(stack, msg, 'success'));
    errors.forEach((msg) => pushToast(stack, msg, 'error'));
}

function pushToast(stack, message, type) {
    const el = document.createElement('div');
    el.className = 'yomu-toast yomu-toast--' + type;
    el.setAttribute('role', 'alert');

    const icon = type === 'success' ? 'fa-circle-check text-emerald-400' : 'fa-circle-xmark text-red-400';

    el.innerHTML =
        '<i class="fa-solid ' +
        icon +
        ' mt-0.5"></i>' +
        '<span class="flex-1 text-sm leading-snug text-slate-200">' +
        escapeHtml(message) +
        '</span>' +
        '<button type="button" class="text-slate-500 hover:text-white" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>';

    el.querySelector('button')?.addEventListener('click', () => dismissToast(el));
    stack.appendChild(el);
    setTimeout(() => dismissToast(el), 5000);
}

function dismissToast(el) {
    el.style.opacity = '0';
    el.style.transform = 'translateX(1rem)';
    el.style.transition = 'opacity 0.25s, transform 0.25s';
    setTimeout(() => el.remove(), 250);
}

function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    initAdminShell();
    initAdminToasts();
});
