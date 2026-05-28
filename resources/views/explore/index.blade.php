@extends('layouts.app')

@section('title', 'Explore')

@section('content')
<div class="space-y-10">
    <div>
        <h1 class="text-3xl font-bold">Explore</h1>
        <p class="mt-1" style="color:#b3b3b3;">New releases, charts, and genres</p>
    </div>

    <section>
        <h2 class="bm-section-title">Browse Genres</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($genres as $genre)
                <a href="{{ route('search', ['q' => $genre['query']]) }}" class="bm-card flex aspect-square flex-col justify-end" style="background:linear-gradient(135deg,#B50938 0%,#0a0a0a 100%);border:1px solid rgba(181,9,56,0.4);">
                    <span class="text-lg font-bold">{{ $genre['name'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="bm-spotlight-panel">
        <h2 class="bm-section-title">New Releases</h2>
        <div id="explore-new" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @for ($i = 0; $i < 6; $i++)
                <div class="home-song-card animate-pulse"><div class="home-card-art" style="background:#282828;"></div></div>
            @endfor
        </div>
    </section>

    <section class="bm-spotlight-panel">
        <h2 class="bm-section-title">Top Charts</h2>
        <div id="explore-charts" class="rounded-xl p-2 animate-pulse" style="background:#0a0a0a;min-height:120px;"></div>
    </section>

    <section class="bm-spotlight-panel">
        <h2 class="bm-section-title">Featured</h2>
        <div id="explore-featured" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="home-song-card animate-pulse"><div class="home-card-art" style="background:#282828;"></div></div>
            @endfor
        </div>
    </section>
</div>

<script>
(function () {
    const fallback = 'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=256';
    function esc(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;'); }
    function card(s) {
        const img = esc(s.image_url || fallback);
        const p = JSON.stringify(s).replace(/'/g,'&#39;');
        return `<button type="button" data-bmusic-play='${p}' class="home-song-card group w-full text-left">
            <div class="home-card-art"><img src="${img}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async" onerror="this.src='${fallback}'"/>
            <span class="home-card-play"><i class="fa-solid fa-play ml-0.5"></i></span></div>
            <p class="mt-3 truncate text-sm font-semibold text-white">${esc(s.title)}</p>
            <p class="truncate text-xs" style="color:#b3b3b3;">${esc(s.artist)}</p></button>`;
    }
    function trackRow(s, i) {
        const p = JSON.stringify(s).replace(/'/g,'&#39;');
        return `<div class="bm-track-row group" data-bmusic-play='${p}'>
            <span class="w-6 text-center text-sm group-hover:hidden" style="color:#b3b3b3;">${i+1}</span>
            <span class="hidden w-6 group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
            <img src="${esc(s.image_url||fallback)}" class="h-10 w-10 shrink-0 rounded object-cover" loading="lazy"/>
            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${esc(s.title)}</p><p class="truncate text-xs" style="color:#b3b3b3;">${esc(s.artist)}</p></div>
        </div>`;
    }
    fetch('{{ route('explore.feed') }}', { credentials:'same-origin', headers:{Accept:'application/json'} })
        .then(r => r.json())
        .then(d => {
            const newEl = document.getElementById('explore-new');
            const featEl = document.getElementById('explore-featured');
            const chartsEl = document.getElementById('explore-charts');
            if (d.newReleases?.length) newEl.innerHTML = d.newReleases.map(card).join('');
            if (d.featured?.length) featEl.innerHTML = d.featured.map(card).join('');
            if (d.topCharts?.length) {
                chartsEl.className = 'rounded-xl p-2';
                chartsEl.style.background = '#0a0a0a';
                chartsEl.innerHTML = d.topCharts.slice(0,10).map(trackRow).join('');
            }
        }).catch(() => {});
})();
</script>
@endsection
