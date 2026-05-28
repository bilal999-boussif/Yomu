@extends('layouts.app')

@section('content')
<div class="home-page space-y-10">
    <div class="flex gap-2 overflow-x-auto pb-1 home-scroll">
        @foreach ($moods as $mood)
            <a
                href="{{ route('search', ['q' => $moodQueries[$mood] ?? $mood]) }}"
                class="home-mood-chip shrink-0"
            >{{ $mood }}</a>
        @endforeach
    </div>

    <section id="home-country-section" class="bm-spotlight-panel">
        <h2 class="home-section-title">Suggested for you in {{ $suggestionsSectionCountry }}</h2>
        <div id="home-country-grid" class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-4">
            @forelse ($countrySuggestions ?? [] as $song)
                <button
                    type="button"
                    data-bmusic-play='@json($song)'
                    class="home-song-card home-card-shrink group text-left"
                >
                    <div class="home-card-art">
                        <img
                            src="{{ $song['image_url'] ?? '' }}"
                            alt=""
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                            referrerpolicy="no-referrer"
                        />
                        <span class="home-card-play"><i class="fa-solid fa-play ml-0.5"></i></span>
                    </div>
                    <p class="mt-3 truncate text-sm font-semibold text-white">{{ $song['title'] ?? 'Track' }}</p>
                    <p class="truncate text-xs" style="color:#b3b3b3;">{{ $song['artist'] ?? 'Artist' }}</p>
                </button>
            @empty
                @for ($i = 0; $i < 4; $i++)
                    <div class="home-song-card home-card-shrink animate-pulse">
                        <div class="home-card-art" style="background:#282828;"></div>
                        <div class="mt-3 h-4 rounded" style="background:#282828;width:80%;"></div>
                        <div class="mt-2 h-3 rounded" style="background:#282828;width:50%;"></div>
                    </div>
                @endfor
            @endforelse
        </div>
    </section>

    <section>
        <h2 class="home-section-title">Recently Played</h2>
        <div id="home-recent-row" class="flex gap-4 overflow-x-auto pb-2 home-scroll"></div>
        <p id="home-recent-empty" class="text-sm" style="color:#b3b3b3;">Play a song and it will appear here.</p>
    </section>

    <section id="home-trending-section">
        <h2 class="home-section-title">Trending Now</h2>
        <div id="home-trending-grid" class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
            @for ($i = 0; $i < 6; $i++)
                <div class="home-song-card animate-pulse">
                    <div class="home-card-art" style="background:#282828;"></div>
                </div>
            @endfor
        </div>
    </section>

    <section id="home-recommended-section">
        <h2 class="home-section-title">Recommended For You</h2>
        <div id="home-recommended-grid" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="home-song-card animate-pulse">
                    <div class="home-card-art" style="background:#282828;"></div>
                </div>
            @endfor
        </div>
    </section>
</div>

<script>
(function () {
    const RECENT_KEY = 'bmusic_recently_played';
    const row = document.getElementById('home-recent-row');
    const empty = document.getElementById('home-recent-empty');
    const fallbackImg = 'https://ui-avatars.com/api/?name=BMusic&background=0B1D3A&color=B50938&size=256';

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function cardHtml(song, extraClass) {
        const img = esc(song.image_url || fallbackImg);
        const payload = JSON.stringify(song).replace(/'/g, '&#39;');
        const cls = extraClass ? ` ${extraClass}` : '';
        return `<button type="button" data-bmusic-play='${payload}' class="home-song-card group${cls} text-left">
            <div class="home-card-art">
                <img src="${img}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='${fallbackImg}'"/>
                <span class="home-card-play"><i class="fa-solid fa-play ml-0.5"></i></span>
            </div>
            <p class="mt-3 truncate text-sm font-semibold text-white">${esc(song.title)}</p>
            <p class="truncate text-xs" style="color:#b3b3b3;">${esc(song.artist)}</p>
        </button>`;
    }

    function renderGrid(el, songs, extraClass) {
        if (!el || !songs?.length) {
            return;
        }
        el.innerHTML = songs.map((s) => cardHtml(s, extraClass || '')).join('');
    }

    function fillRecommendedFromLocal() {
        const grid = document.getElementById('home-recommended-grid');
        if (!grid) return;
        let list = [];
        try { list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch (e) {}
        const unique = [];
        const ids = new Set();
        if (Array.isArray(list)) {
            for (const s of list) {
                if (!s || !s.id || ids.has(s.id)) continue;
                ids.add(s.id);
                unique.push(s);
                if (unique.length >= 8) break;
            }
        }
        if (unique.length) {
            renderGrid(grid, unique, '');
        } else {
            grid.innerHTML = '<p class="col-span-full rounded-xl p-6 text-center text-sm" style="background:#181818;color:#b3b3b3;">Play music to see recommendations based on your listening.</p>';
        }
    }

    function refreshRecentRow() {
        let list = [];
        try { list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch (e) {}
        if (list.length) {
            row.innerHTML = list.slice(0, 12).map((s) => cardHtml(s, 'home-card-shrink')).join('');
            empty.classList.add('hidden');
        } else {
            row.innerHTML = '';
            empty.classList.remove('hidden');
        }
    }

    function onRecentStoreChanged() {
        refreshRecentRow();
        fillRecommendedFromLocal();
    }

    let recent = [];
    try { recent = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]'); } catch (e) {}

    refreshRecentRow();
    fillRecommendedFromLocal();
    window.addEventListener('bmusic:recent-updated', onRecentStoreChanged);

    fetch('{{ route('home.feed') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => r.json())
        .then((data) => {
            if (data.countrySuggestions?.length) {
                renderGrid(document.getElementById('home-country-grid'), data.countrySuggestions);
            }
            if (data.trendingNow?.length) {
                renderGrid(document.getElementById('home-trending-grid'), data.trendingNow);
            }
            if (data.recommended?.length) {
                renderGrid(document.getElementById('home-recommended-grid'), data.recommended);
            } else {
                fillRecommendedFromLocal();
            }
            if (data.recentlyPlayed?.length) {
                row.innerHTML = data.recentlyPlayed.map((s) => cardHtml(s, 'home-card-shrink')).join('');
                empty.classList.add('hidden');
            } else if (!recent.length && data.recentSeed?.length) {
                row.innerHTML = data.recentSeed.map((s) => cardHtml(s, 'home-card-shrink')).join('');
                empty.classList.add('hidden');
            }
        })
        .catch(() => {
            const tg = document.getElementById('home-trending-grid');
            if (tg && !tg.querySelector('[data-bmusic-play]')) {
                tg.innerHTML =
                    '<p class="col-span-full text-sm" style="color:#b3b3b3;">Could not load trending. <a href="{{ route('search', ['q' => 'pop hits 2025']) }}" class="text-raspberry hover:underline">Search</a></p>';
            }
        });
})();
</script>
@endsection
