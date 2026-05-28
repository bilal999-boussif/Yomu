const CACHE_PREFIX = 'yomu_search_v3_';
const CACHE_TTL_MS = 60 * 60 * 1000;
const DEBOUNCE_MS = 300;

function cacheKey(q, type) {
    return CACHE_PREFIX + type + '_' + q.trim().toLowerCase();
}

function getCached(q, type) {
    try {
        const raw = sessionStorage.getItem(cacheKey(q, type));
        if (!raw) return null;
        const entry = JSON.parse(raw);
        if (!entry?.ts || Date.now() - entry.ts > CACHE_TTL_MS) {
            sessionStorage.removeItem(cacheKey(q, type));
            return null;
        }
        return entry.data;
    } catch {
        return null;
    }
}

function setCached(q, type, data) {
    try {
        sessionStorage.setItem(
            cacheKey(q, type),
            JSON.stringify({ ts: Date.now(), data })
        );
    } catch {
        /* quota */
    }
}

function esc(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/"/g, '&quot;');
}

function placeholder(title) {
    return `https://ui-avatars.com/api/?name=${encodeURIComponent(title || 'Yomu')}&background=1e1b4b&color=a78bfa&size=512`;
}

function mangaCard(item) {
    const url = item.url || `/manga/${encodeURIComponent(item.id)}`;
    const cover = item.cover_url_thumb || item.cover_url || placeholder(item.title);
    return `<a href="${esc(url)}" class="yomu-manga-card group">
        <div class="yomu-manga-cover-wrap">
            <img src="${esc(cover)}" alt="${esc(item.title)}" class="yomu-manga-cover" loading="lazy" decoding="async" referrerpolicy="no-referrer"
                onerror="this.src='${placeholder(item.title)}'"/>
            <span class="yomu-manga-hover"><i class="fa-solid fa-arrow-right"></i></span>
        </div>
        <h3 class="yomu-manga-title">${esc(item.title)}</h3>
        <p class="yomu-manga-meta">${esc(item.author || 'Unknown')}</p>
    </a>`;
}

function animeCard(item) {
    const url = item.url || `/anime/${item.mal_id}`;
    const cover = item.cover_url || placeholder(item.title);
    const score = item.score
        ? `<i class="fa-solid fa-star text-amber-400"></i> ${esc(item.score)}`
        : 'Anime';
    return `<a href="${esc(url)}" class="yomu-manga-card group">
        <div class="yomu-manga-cover-wrap">
            <img src="${esc(cover)}" alt="${esc(item.title)}" class="yomu-manga-cover" loading="lazy" decoding="async" referrerpolicy="no-referrer"/>
            <span class="yomu-manga-hover"><i class="fa-solid fa-play"></i></span>
        </div>
        <h3 class="yomu-manga-title">${esc(item.title)}</h3>
        <p class="yomu-manga-meta">${score}</p>
    </a>`;
}

export async function fetchYomuSearch(q, type, { signal, skipClientCache = false } = {}) {
    const query = q.trim();
    if (query.length < 2) {
        return { q: query, type, count: 0, items: [], error: null };
    }

    if (!skipClientCache) {
        const cached = getCached(query, type);
        if (cached) {
            return cached;
        }
    }

    const params = new URLSearchParams({ q: query, type });
    const res = await fetch(`/api/search?${params}`, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        signal,
    });

    let data;
    try {
        data = await res.json();
    } catch {
        throw new Error('Invalid search response from server.');
    }

    if (!res.ok && !data.error) {
        throw new Error(data.message || `Search failed (${res.status})`);
    }

    setCached(query, type, data);

    return data;
}

function showError(root, message) {
    const box = root.querySelector('[data-search-error]');
    const empty = root.querySelector('[data-search-empty]');
    if (box) {
        if (message) {
            box.textContent = message;
            box.classList.remove('hidden');
        } else {
            box.textContent = '';
            box.classList.add('hidden');
        }
    }
    if (empty) {
        empty.classList.toggle('hidden', Boolean(message));
    }
}

function renderResults(root, data, type) {
    const meta = root.querySelector('[data-search-meta]');
    const grid = root.querySelector('[data-search-grid]');
    if (!meta || !grid) return;

    const q = data.q || '';
    const count = data.count ?? (data.items?.length ?? 0);
    const label = type === 'anime' ? 'anime' : 'manga';

    if (data.error) {
        meta.textContent = data.error;
        showError(root, data.error);
        grid.innerHTML = '';
        grid.hidden = true;
        return;
    }

    showError(root, null);

    if (!q) {
        meta.textContent = `Enter a keyword to search ${label}.`;
        grid.innerHTML = '';
        grid.hidden = true;
        return;
    }

    const sourceHint = data.source ? ` via ${data.source}` : '';
    meta.textContent = count > 0
        ? `${count} results for “${q}”${sourceHint}`
        : `No ${label} found for “${q}”.`;

    if (!data.items?.length) {
        grid.innerHTML = '';
        grid.hidden = true;
        const empty = root.querySelector('[data-search-empty]');
        if (empty) {
            empty.textContent = `No ${label} found. Try another spelling.`;
            empty.classList.remove('hidden');
        }
        return;
    }

    const empty = root.querySelector('[data-search-empty]');
    if (empty) {
        empty.classList.add('hidden');
    }

    const card = type === 'anime' ? animeCard : mangaCard;
    grid.innerHTML = data.items.map(card).join('');
    grid.hidden = false;
}

function setLoading(root, loading) {
    const spinner = root.querySelector('[data-search-loading]');
    const meta = root.querySelector('[data-search-meta]');

    if (spinner) {
        // Tailwind `inline-flex` wins over the HTML `hidden` attribute — toggle class instead.
        spinner.classList.toggle('hidden', !loading);
        spinner.setAttribute('aria-hidden', loading ? 'false' : 'true');
    }

    if (loading && meta) {
        const type = root.querySelector('[name="type"]')?.value === 'anime' ? 'anime' : 'manga';
        meta.textContent = `Searching ${type}…`;
    }

    root.querySelectorAll('button[type="submit"]').forEach((btn) => {
        btn.disabled = loading;
        if (loading) {
            if (!btn.dataset.prevHtml) {
                btn.dataset.prevHtml = btn.innerHTML;
            }
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Searching…';
        } else if (btn.dataset.prevHtml) {
            btn.innerHTML = btn.dataset.prevHtml;
        }
    });
}

export function initYomuSearchPage() {
    const root = document.getElementById('yomu-search-page');
    if (!root) return;

    const form = root.querySelector('form');
    const qInput = form?.querySelector('[name="q"]');
    const typeSelect = form?.querySelector('[name="type"]');
    if (!form || !qInput) return;

    let debounceTimer = null;
    let abortController = null;
    let searchGeneration = 0;

    const runSearch = async (pushUrl = false, forceNetwork = false) => {
        const generation = ++searchGeneration;
        const q = qInput.value.trim();
        const type = typeSelect?.value === 'anime' ? 'anime' : 'manga';

        if (pushUrl) {
            const url = new URL(window.location.href);
            if (q) {
                url.searchParams.set('q', q);
                url.searchParams.set('type', type);
            } else {
                url.searchParams.delete('q');
                url.searchParams.set('type', type);
            }
            window.history.replaceState({}, '', url);
        }

        if (q.length < 2) {
            setLoading(root, false);
            renderResults(root, { q, type, count: 0, items: [], error: null }, type);
            return;
        }

        const cached = !forceNetwork ? getCached(q, type) : null;

        abortController?.abort();
        abortController = new AbortController();

        setLoading(root, true);

        if (cached) {
            renderResults(root, cached, type);
        }

        try {
            const data = await fetchYomuSearch(q, type, {
                signal: abortController.signal,
                skipClientCache: Boolean(cached),
            });
            renderResults(root, data, type);
            delete root.dataset.serverRendered;
        } catch (err) {
            if (err.name === 'AbortError') return;
            const msg = err.message || 'Search failed. Please try again.';
            if (!cached && !root.dataset.serverRendered) {
                renderResults(root, { q, type, count: 0, items: [], error: msg }, type);
            } else if (!cached) {
                showError(root, msg);
            }
        } finally {
            if (generation === searchGeneration) {
                setLoading(root, false);
            }
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(debounceTimer);
        runSearch(true, true);
    });

    typeSelect?.addEventListener('change', () => {
        runSearch(true, true);
    });

    qInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => runSearch(true, true), DEBOUNCE_MS);
    });

    const initialQ = root.dataset.query?.trim() || '';
    const initialType = root.dataset.type === 'anime' ? 'anime' : 'manga';

    if (initialQ.length >= 2 && !root.dataset.serverRendered) {
        runSearch(false, true);
    }
}

/** Nav search: ensure type is sent on mobile. */
export function initNavSearch() {
    document.querySelectorAll('.yomu-search').forEach((form) => {
        if (form.dataset.navBound) return;
        form.dataset.navBound = '1';

        form.addEventListener('submit', (e) => {
            const q = form.querySelector('[name="q"]')?.value?.trim() || '';
            if (q.length < 2) {
                e.preventDefault();
                alert('Enter at least 2 characters to search.');
            }
        });
    });
}
