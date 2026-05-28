@props(['anime'])

<a href="{{ $anime['url'] ?? route('anime.show', $anime['mal_id']) }}" class="yomu-manga-card group" data-loader-label="Loading anime…">
    <div class="yomu-manga-cover-wrap">
        <img
            src="{{ $anime['cover_url'] ?? 'https://ui-avatars.com/api/?name=Anime&background=0c1929&color=38bdf8&size=512' }}"
            alt="{{ $anime['title'] }}"
            class="yomu-manga-cover"
            loading="lazy"
            referrerpolicy="no-referrer"
        />
        <span class="yomu-manga-hover"><i class="fa-solid fa-play"></i></span>
    </div>
    <h3 class="yomu-manga-title">{{ $anime['title'] }}</h3>
    <p class="yomu-manga-meta">
        @if (!empty($anime['score']))
            <i class="fa-solid fa-star text-amber-400"></i> {{ $anime['score'] }}
        @else
            Anime
        @endif
    </p>
</a>
