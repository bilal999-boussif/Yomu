/** Shared search: debounce, 1h cache, pagination, load more */

export const SEARCH_DEBOUNCE_MS = 300;
export const SEARCH_CACHE_TTL_MS = 60 * 60 * 1000;
const SEARCH_CACHE_PREFIX = 'bmusic_search_v3_';

function cacheKey(query, page = 1) {
    return SEARCH_CACHE_PREFIX + query.trim().toLowerCase() + '_p' + page;
}

export function getCachedSearch(query, page = 1) {
    const q = query.trim();
    if (q.length < 1) return null;

    try {
        const raw = sessionStorage.getItem(cacheKey(q, page));
        if (!raw) return null;
        const entry = JSON.parse(raw);
        if (!entry?.ts || Date.now() - entry.ts > SEARCH_CACHE_TTL_MS) {
            sessionStorage.removeItem(cacheKey(q, page));
            return null;
        }
        return entry.data;
    } catch {
        return null;
    }
}

export function setCachedSearch(query, data, page = 1) {
    const q = query.trim();
    if (q.length < 1) return;

    try {
        sessionStorage.setItem(
            cacheKey(q, page),
            JSON.stringify({ ts: Date.now(), data })
        );
    } catch {
        /* quota */
    }
}

/**
 * @param {string} query
 * @param {{ signal?: AbortSignal, page?: number, endpoint?: 'music'|'results', skipCache?: boolean }} opts
 */
export async function fetchSearchResults(query, opts = {}) {
    const q = query.trim();
    if (q.length < 1) {
        return opts.endpoint === 'results'
            ? { songs: [], artists: [], albums: [], topResult: null, has_more: false }
            : { results: [] };
    }

    const page = opts.page ?? 1;

    if (!opts.skipCache) {
        const cached = getCachedSearch(q, page);
        if (cached) {
            return cached;
        }
    }

    const url =
        opts.endpoint === 'results'
            ? `/api/search/results?q=${encodeURIComponent(q)}&page=${page}`
            : `/api/music/search?q=${encodeURIComponent(q)}`;

    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        signal: opts.signal,
    });

    if (!res.ok) {
        throw new Error('Search failed');
    }

    const data = await res.json();
    setCachedSearch(q, data, page);

    return data;
}

const FALLBACK_IMG =
    'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=256';

function esc(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/"/g, '&quot;');
}

function trackRow(song, i) {
    const p = JSON.stringify(song).replace(/'/g, '&#39;');
    return `<div class="bm-track-row group" data-bmusic-play='${p}'>
            <span class="w-6 text-center text-sm group-hover:hidden" style="color:#b3b3b3;">${i + 1}</span>
            <span class="hidden w-6 text-center group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
            <img src="${esc(song.image_url || FALLBACK_IMG)}" class="h-10 w-10 shrink-0 rounded object-cover" loading="lazy" decoding="async"/>
            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${esc(song.title)}</p><p class="truncate text-xs" style="color:#b3b3b3;">${esc(song.artist)}</p></div>
            <span class="text-xs tabular-nums" style="color:#b3b3b3;">${esc(song.duration_formatted || '—')}</span>
        </div>`;
}

function artistsSection(artists, total) {
    if (!artists?.length) return '';
    let html = `<section class="bm-spotlight-panel" data-search-artists>
        <h2 class="bm-section-title">Artists <span class="text-sm font-normal" style="color:#b3b3b3;">(${total ?? artists.length})</span></h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">`;
    artists.forEach((a) => {
        html += `<a href="/artist/${encodeURIComponent(a.name)}" class="bm-artist-card block p-4 text-center">
            <img src="${esc(a.image_url || FALLBACK_IMG)}" class="mx-auto mb-3 aspect-square w-full max-w-[140px] rounded-full object-cover" loading="lazy"/>
            <p class="truncate font-semibold">${esc(a.name)}</p></a>`;
    });
    html += `</div></section>`;
    return html;
}

function songsSection(songs, total, startIndex = 0) {
    if (!songs?.length) return '';
    return `<section class="bm-spotlight-panel" data-search-songs>
        <h2 class="bm-section-title">Songs <span class="text-sm font-normal" style="color:#b3b3b3;">(${total ?? songs.length})</span></h2>
        <div class="rounded-xl p-2" style="background:#0a0a0a;">${songs.map((s, i) => trackRow(s, startIndex + i)).join('')}</div>
    </section>`;
}

function albumsSection(albums) {
    if (!albums?.length) return '';
    let html = `<section class="bm-spotlight-panel"><h2 class="bm-section-title">Albums</h2><div class="grid grid-cols-2 gap-4 sm:grid-cols-4">`;
    albums.forEach((a) => {
        html += `<a href="/album/${encodeURIComponent(a.name)}" class="bm-artist-card block p-4 text-center">
            <img src="${esc(a.image_url || FALLBACK_IMG)}" class="mx-auto mb-3 aspect-square w-full max-w-[140px] rounded object-cover" loading="lazy"/>
            <p class="truncate font-semibold">${esc(a.name)}</p>
            <p class="truncate text-xs" style="color:#b3b3b3;">${esc(a.artist)}</p></a>`;
    });
    html += `</div></section>`;
    return html;
}

function topResultBlock(tr) {
    if (!tr) return '';
    let html = `<section class="bm-spotlight-panel"><h2 class="bm-section-title text-xl">Top result</h2><div class="rounded-xl p-4" style="background:#0a0a0a;">`;
    if (tr.type === 'artist') {
        html += `<a href="${esc(tr.url)}" class="block"><img src="${esc(tr.image_url || FALLBACK_IMG)}" class="mb-4 aspect-square w-full max-w-[180px] rounded-full object-cover" loading="lazy"/>
            <p class="text-2xl font-bold">${esc(tr.name)}</p><p class="mt-1 text-sm" style="color:#b3b3b3;">${esc(tr.subtitle)}</p></a>`;
    } else {
        const p = JSON.stringify(tr.song).replace(/'/g, '&#39;');
        html += `<div class="flex gap-4"><img src="${esc(tr.image_url || FALLBACK_IMG)}" class="h-28 w-28 rounded-md object-cover" loading="lazy"/>
            <div><p class="text-xl font-bold">${esc(tr.name)}</p><p class="text-sm" style="color:#b3b3b3;">${esc(tr.subtitle)}</p>
            <button type="button" data-bmusic-play='${p}' class="bm-play-btn mt-4"><i class="fa-solid fa-play ml-0.5"></i></button></div></div>`;
    }
    html += `</div></section>`;
    return html;
}

function loadMoreButton(state) {
    if (!state.has_more && !state.has_more_songs && !state.has_more_artists) {
        return '';
    }
    const parts = [];
    if (state.total_artists) parts.push(`${state.total_artists} artists`);
    if (state.total_songs) parts.push(`${state.total_songs} songs`);
    return `<div class="flex flex-col items-center gap-3 py-6" data-search-load-more-wrap>
        <p class="text-sm" style="color:#b3b3b3;">Showing page ${state.page} · ${parts.join(' · ')}</p>
        <button type="button" data-search-load-more class="admin-btn admin-btn-primary" style="padding:0.65rem 1.5rem;border-radius:9999px;background:#b50938;color:#fff;font-weight:600;">
            <i class="fa-solid fa-arrow-down"></i> Load more
        </button>
    </div>`;
}

export function renderSearchResultsPage(el, d, { append = false } = {}) {
    if (!el) return;

    const state = {
        page: d.page ?? 1,
        has_more: d.has_more,
        has_more_songs: d.has_more_songs,
        has_more_artists: d.has_more_artists,
        total_songs: d.total_songs ?? d.songs?.length ?? 0,
        total_artists: d.total_artists ?? d.artists?.length ?? 0,
    };

    if (append && el._searchState) {
        const prev = el._searchState;
        prev.songs = [...(prev.songs || []), ...(d.songs || [])];
        prev.artists = [...(prev.artists || []), ...(d.artists || [])];
        prev.albums = [...(prev.albums || []), ...(d.albums || [])];
        prev.page = state.page;
        prev.has_more = state.has_more;
        prev.has_more_songs = state.has_more_songs;
        prev.has_more_artists = state.has_more_artists;
        prev.total_songs = state.total_songs ?? prev.total_songs;
        prev.total_artists = state.total_artists ?? prev.total_artists;
        renderSearchResultsPage(el, prev, { append: false });
        return;
    } else {
        el._searchState = {
            songs: d.songs || [],
            artists: d.artists || [],
            albums: d.albums || [],
            topResult: d.topResult,
            ...state,
        };
        d = el._searchState;
    }

    let html = '';
    if (d.topResult && !append) {
        html += topResultBlock(d.topResult);
    }
    html += artistsSection(d.artists, d.total_artists);
    html += songsSection(d.songs, d.total_songs, append ? (el._searchState._songStart ?? 0) : 0);
    if (!append) {
        el._searchState._songStart = (d.songs || []).length;
    } else {
        el._searchState._songStart = (el._searchState._songStart || 0) + (d.songs?.length || 0);
    }
    html += albumsSection(d.albums);

    if (!html.replace(/\s/g, '')) {
        html = `<div class="bm-spotlight-panel py-16 text-center" style="color:#b3b3b3;">No results. Try another spelling or artist name.</div>`;
    }

    html += loadMoreButton(d);

    el.innerHTML = html;
    bindLoadMore(el);
}

function bindLoadMore(el) {
    const btn = el.querySelector('[data-search-load-more]');
    if (!btn || btn._bound) return;
    btn._bound = true;

    btn.addEventListener('click', async () => {
        const root = document.getElementById('search-page');
        const q = root?.dataset.query?.trim() || '';
        const state = el._searchState;
        if (!q || !state?.has_more) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading…';

        try {
            const next = await fetchSearchResults(q, {
                page: (state.page || 1) + 1,
                endpoint: 'results',
                skipCache: false,
            });
            renderSearchResultsPage(el, next, { append: true });
        } catch {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-arrow-down"></i> Load more';
        }
    });
}

/** Search results page (/search?q=) */
export function initSearchPage() {
    const root = document.getElementById('search-page');
    const el = document.getElementById('search-results');
    const q = root?.dataset.query?.trim() || '';
    if (!q || !el) return;

    const cached = getCachedSearch(q, 1);
    if (cached?.songs !== undefined || cached?.artists !== undefined) {
        renderSearchResultsPage(el, cached);
    }

    const controller = new AbortController();

    fetchSearchResults(q, { signal: controller.signal, endpoint: 'results', page: 1 })
        .then((d) => renderSearchResultsPage(el, d))
        .catch((err) => {
            if (err.name === 'AbortError') return;
            if (!cached) {
                el.innerHTML = '<p class="text-raspberry">Search failed. Try again.</p>';
            }
        });

    return () => controller.abort();
}

const NAV_ROUTES = ['/dashboard', '/explore', '/library', '/settings', '/search'];

/** Prefetch main app routes for snappier navigation */
export function initNavigationPrefetch() {
    const prefetched = new Set();

    const prefetchHref = (href) => {
        if (!href || !href.startsWith('/') || href.startsWith('//') || prefetched.has(href)) {
            return;
        }
        prefetched.add(href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = href;
        document.head.appendChild(link);
    };

    NAV_ROUTES.forEach((href) => prefetchHref(href));

    document.addEventListener(
        'mouseenter',
        (e) => {
            const a = e.target.closest('a[href]');
            if (!a || a.target === '_blank') return;
            prefetchHref(a.getAttribute('href'));
        },
        true
    );
}
