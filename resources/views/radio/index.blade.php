@extends('layouts.app')

@section('title', 'Radio')

@section('content')
<div class="bmusic-fade-in space-y-10">
    <div>
        <h1 class="text-3xl font-bold">Radio</h1>
        <p class="mt-1" style="color:#b3b3b3;">Stations and trending music</p>
    </div>

    <section>
        <h2 class="bm-section-title">Stations</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($stations as $station)
                <button
                    type="button"
                    @click="fetch('/api/music/search?q={{ urlencode($station['query']) }}').then(r=>r.json()).then(d=>{const s=d.results?.find(x=>x.song)?.song;if(s)playSong(s)})"
                    class="bm-card group flex items-center gap-4 p-4 text-left"
                    style="background:linear-gradient(135deg,#0a0a0a,#1a0a12);border:1px solid rgba(181,9,56,0.35);"
                >
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl shadow-lg" style="background:linear-gradient(135deg,#B50938,#0a0a0a);">
                        <i class="fa-solid fa-tower-broadcast text-2xl text-white"></i>
                    </div>
                    <div>
                        <p class="font-bold group-hover:text-raspberry">{{ $station['name'] }}</p>
                        <p class="text-xs" style="color:#b3b3b3;">Tap to play station</p>
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    <section class="bm-spotlight-panel">
        <h2 class="bm-section-title">Trending on Radio</h2>
        <div id="radio-trending" class="rounded-xl p-2 animate-pulse" style="background:#0a0a0a;min-height:160px;"></div>
    </section>
</div>

<script>
(function () {
    const el = document.getElementById('radio-trending');
    const fallback = 'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=256';
    function esc(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;'); }
    fetch('{{ route('radio.feed') }}', { credentials:'same-origin', headers:{Accept:'application/json'} })
        .then(r => r.json())
        .then(d => {
            if (!d.trending?.length) return;
            el.className = 'rounded-xl p-2';
            el.style.background = '#0a0a0a';
            el.innerHTML = d.trending.slice(0, 15).map((s, i) => {
                const p = JSON.stringify(s).replace(/'/g,'&#39;');
                return `<div class="bm-track-row group" data-bmusic-play='${p}'>
                    <span class="w-6 text-center text-sm" style="color:#b3b3b3;">${i+1}</span>
                    <img src="${esc(s.image_url||fallback)}" class="h-10 w-10 rounded object-cover" loading="lazy"/>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${esc(s.title)}</p><p class="truncate text-xs" style="color:#b3b3b3;">${esc(s.artist)}</p></div>
                </div>`;
            }).join('');
        }).catch(() => {});
})();
</script>
@endsection
