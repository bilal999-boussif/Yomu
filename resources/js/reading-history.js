export function initReadingHistory() {
    const section = document.querySelector('[data-reading-history-section]');
    if (!section) {
        return;
    }

    const list = section.querySelector('[data-reading-history-list]');
    const empty = section.querySelector('[data-reading-history-empty]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const syncEmptyState = () => {
        const hasItems = list && list.querySelector('[data-history-item]');
        list?.classList.toggle('hidden', !hasItems);
        empty?.classList.toggle('hidden', Boolean(hasItems));
    };

    section.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-history-delete]');
        if (!button) {
            return;
        }

        event.preventDefault();

        if (!window.confirm('Remove this from reading history?')) {
            return;
        }

        const item = button.closest('[data-history-item]');
        const url = button.dataset.url;

        if (!item || !url) {
            return;
        }

        button.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Delete failed');
            }

            item.remove();
            syncEmptyState();
        } catch {
            button.disabled = false;
            window.alert('Could not remove this entry. Please try again.');
        }
    });
}
