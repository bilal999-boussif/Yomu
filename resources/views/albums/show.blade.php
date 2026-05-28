@extends('layouts.app')

@section('title', $name)

@section('content')
@php
    $followKey = 'bmusic_follow_al_'.md5($name.$artist);
@endphp

<div class="bmusic-fade-in -mx-4 md:-mx-8" x-data="{ following: localStorage.getItem('{{ $followKey }}') === '1', tracks: [], cover: null, mins: 0 }" id="album-page" data-slug="{{ $slug }}" data-artist="{{ urlencode($artist) }}">
    <div class="relative mb-8 flex min-h-[280px] flex-col justify-end px-6 pb-8 pt-16 md:min-h-[320px] md:px-10" style="background:linear-gradient(135deg,#0a0a0a,#1a0510);">
        <div class="absolute inset-0 opacity-30" id="album-banner-bg" style="background:linear-gradient(135deg,#B50938 0%,#0a0a0a 70%);"></div>
        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end">
            <div id="album-cover-wrap" class="flex h-44 w-44 shrink-0 items-center justify-center rounded-lg sm:h-52 sm:w-52" style="background:#282828;">
                <i class="fa-solid fa-compact-disc text-6xl" style="color:#B50938;"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-widest" style="color:#B50938;">Album</p>
                <h1 class="mt-2 text-3xl font-black md:text-6xl">{{ $name }}</h1>
                <a href="{{ route('artist.show', ['slug' => urlencode($artist)]) }}" class="mt-3 inline-block text-lg font-semibold hover:underline" style="color:#b3b3b3;">{{ $artist }}</a>
                <p class="mt-2 text-sm" style="color:#b3b3b3;" id="album-meta">Loading tracks…</p>
                <div class="mt-6 flex flex-wrap gap-4">
                    <button type="button" @click="tracks.length && playQueue(tracks, 0)" class="flex h-14 w-14 items-center justify-center rounded-full text-xl text-white shadow-2xl transition hover:scale-105" style="background:#B50938;">
                        <i class="fa-solid fa-play ml-0.5"></i>
                    </button>
                    <button type="button" @click="following = !following; localStorage.setItem('{{ $followKey }}', following ? '1' : '0')" class="rounded-full px-8 py-3 text-sm font-bold transition" style="border:1px solid #B50938;" :class="following && 'bg-[#B50938]/20'">
                        <span x-text="following ? 'Following' : 'Save'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="px-4 md:px-8" id="album-tracks">
        <div class="animate-pulse rounded-xl p-8 text-center" style="background:#181818;color:#b3b3b3;">Loading album…</div>
    </div>
</div>

<script>
(function () {
    const page = document.getElementById('album-page');
    const slug = page.dataset.slug;
    const artist = decodeURIComponent(page.dataset.artist || '');
    const url = `{{ url('/api/album') }}/${encodeURIComponent(slug)}/tracks?artist=${encodeURIComponent(artist)}`;
    fetch(url, { credentials:'same-origin', headers:{Accept:'application/json'} })
        .then(r => r.json())
        .then(d => {
            const root = document.querySelector('[data-bmusic-player-root]');
            const alpine = root && typeof Alpine !== 'undefined' ? Alpine.$data(root) : null;
            if (alpine) {
                alpine.tracks = d.tracks || [];
                alpine.cover = d.cover;
                alpine.mins = Math.floor((d.totalDuration || 0) / 60);
            }
            document.getElementById('album-meta').textContent = `${(d.tracks||[]).length} songs` + (alpine?.mins ? ` · ${alpine.mins} min` : '');
            const wrap = document.getElementById('album-cover-wrap');
            if (d.cover) wrap.innerHTML = `<img src="${d.cover}" alt="" class="h-full w-full rounded-lg object-cover shadow-2xl" loading="lazy"/>`;
            const list = document.getElementById('album-tracks');
            const fallback = 'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=256';
            list.innerHTML = (d.tracks||[]).map((s,i) => {
                const p = JSON.stringify(s).replace(/'/g,'&#39;');
                return `<div class="bm-track-row group" data-bmusic-play='${p}'>
                    <span class="w-6 text-center text-sm" style="color:#b3b3b3;">${i+1}</span>
                    <img src="${s.image_url||fallback}" class="h-10 w-10 rounded object-cover" loading="lazy"/>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${s.title||''}</p><p class="truncate text-xs" style="color:#b3b3b3;">${s.artist||''}</p></div>
                </div>`;
            }).join('') || '<p class="text-center" style="color:#b3b3b3;">No tracks found.</p>';
        }).catch(() => {
            document.getElementById('album-tracks').innerHTML = '<p class="text-center text-raspberry">Could not load album.</p>';
        });
})();
</script>
@endsection
