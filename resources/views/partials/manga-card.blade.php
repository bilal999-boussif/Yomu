@props(['manga'])

<a href="{{ $manga['url'] ?? route('manga.show', $manga['id']) }}" class="yomu-manga-card group" data-loader-label="Loading manga…">
    <div class="yomu-manga-cover-wrap">
        <img
            src="{{ $manga['cover_url_thumb'] ?? $manga['cover_url'] }}"
            alt="{{ $manga['title'] }}"
            class="yomu-manga-cover"
            loading="lazy"
            referrerpolicy="no-referrer"
            onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($manga['title']) }}&background=1e1b4b&color=a78bfa&size=512'"
        />
        <span class="yomu-manga-hover"><i class="fa-solid fa-arrow-right"></i></span>
    </div>
    <h3 class="yomu-manga-title">{{ $manga['title'] }}</h3>
    <p class="yomu-manga-meta">{{ $manga['author'] ?? 'Unknown' }}</p>
</a>
