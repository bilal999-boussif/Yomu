import {
    SEARCH_DEBOUNCE_MS,
    fetchSearchResults,
    getCachedSearch,
    setCachedSearch,
} from './search-client';

const HISTORY_KEY = 'bmusic_search_history';
const MAX_HISTORY = 8;

export function searchBar() {
    return {
        query: '',
        results: [],
        open: false,
        loading: false,
        history: [],
        debounceTimer: null,
        abortController: null,

        init() {
            try {
                this.history = JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
            } catch {
                this.history = [];
            }

            const params = new URLSearchParams(window.location.search);
            const q = params.get('q');
            if (q && window.location.pathname.includes('/search')) {
                this.query = q;
            }
        },

        onInput() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.search(), SEARCH_DEBOUNCE_MS);
        },

        onEnter(e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            this.goToSearchPage();
        },

        goToSearchPage() {
            const q = this.query.trim();
            if (q.length < 1) return;
            this.saveHistory(q);
            this.open = false;

            if (!getCachedSearch(q, 1)) {
                this.loading = true;
                fetchSearchResults(q, { endpoint: 'results', page: 1 })
                    .then((data) => setCachedSearch(q, data, 1))
                    .catch(() => {})
                    .finally(() => {
                        this.loading = false;
                        window.location.href = `/search?q=${encodeURIComponent(q)}`;
                    });
                return;
            }

            window.location.href = `/search?q=${encodeURIComponent(q)}`;
        },

        async search() {
            const q = this.query.trim();
            if (q.length < 2) {
                this.results = [];
                this.open = q.length > 0;
                this.loading = false;
                return;
            }

            const cached = getCachedSearch(q);
            if (cached?.results) {
                this.results = cached.results;
                this.open = true;
                this.loading = false;
                return;
            }

            this.loading = true;
            this.open = true;

            this.abortController?.abort();
            this.abortController = new AbortController();

            try {
                const data = await fetchSearchResults(q, {
                    signal: this.abortController.signal,
                    endpoint: 'music',
                });
                this.results = data.results ?? [];
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.results = [];
                }
            }

            this.loading = false;
        },

        selectItem(item) {
            this.saveHistory(this.query);
            this.open = false;

            if (item.type === 'song' && item.song) {
                window.bmusicPlay?.(item.song);
                return;
            }

            if (item.url) {
                window.location.href = item.url;
                return;
            }

            if (item.type === 'playlist' && item.id && !String(item.id).includes('|')) {
                window.location.href = `/playlists/${item.id}`;
                return;
            }

            if (item.type === 'artist' && item.title) {
                window.location.href = `/artist/${encodeURIComponent(item.title)}`;
                return;
            }

            if (item.type === 'album' && item.title) {
                window.location.href = `/album/${encodeURIComponent(item.title)}`;
                return;
            }

            this.goToSearchPage();
        },

        selectHistory(term) {
            this.query = term;
            this.goToSearchPage();
        },

        saveHistory(term) {
            const t = term.trim();
            if (!t) return;
            this.history = [t, ...this.history.filter((h) => h !== t)].slice(0, MAX_HISTORY);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(this.history));
        },

        clearHistory() {
            this.history = [];
            localStorage.removeItem(HISTORY_KEY);
        },
    };
}
