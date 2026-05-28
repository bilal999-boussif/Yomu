@extends('layouts.app')

@section('title', $name)

@section('content')
@php
    $displayName = $canonical ?? $name;
    $followKey = 'bmusic_follow_'.md5($displayName);
    $bannerFallback = 'https://ui-avatars.com/api/?name='.urlencode($displayName).'&background=0A0A0A&color=B50938&size=512&bold=true';
    $listeners = $monthlyListeners ?: '—';
@endphp

<div class="bmusic-fade-in -mx-4 md:-mx-8" x-data="{ following: localStorage.getItem('{{ $followKey }}') === '1', popular: [], allTracks: [] }" id="artist-page" data-slug="{{ $slug }}">
    <div class="relative mb-8 min-h-[340px] overflow-hidden md:min-h-[380px]" style="background:linear-gradient(135deg,#0a0a0a 0%,#1a0510 50%,#0a0a0a 100%);">
        @if ($image)
            <img src="{{ $image }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-50" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ $bannerFallback }}';" />
            <div class="absolute inset-0" style="background:linear-gradient(to top,#0a0a0a 0%,rgba(181,9,56,0.35) 50%,transparent 100%);"></div>
        @else
            <div class="absolute inset-0" style="background:linear-gradient(135deg,#B50938 0%,#0a0a0a 60%);"></div>
        @endif

        <div class="relative flex h-full min-h-[340px] flex-col justify-end px-6 pb-8 pt-24 md:px-10 md:min-h-[380px]">
            <p class="text-xs font-semibold uppercase tracking-widest" style="color:#B50938;">Verified artist</p>
            <h1 class="mt-2 text-4xl font-black tracking-tight md:text-7xl">{{ $displayName }}</h1>
            <p class="mt-3 text-sm" style="color:#b3b3b3;" id="artist-listeners">
                {{ $listeners }} monthly listeners
                @if (!empty($country)) · {{ $country }} @endif
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <button type="button" @click="popular.length && playQueue(popular, 0)" class="flex h-14 w-14 items-center justify-center rounded-full text-xl text-white shadow-2xl transition hover:scale-105" style="background:#B50938;">
                    <i class="fa-solid fa-play ml-0.5"></i>
                </button>
                <button type="button" @click="following = !following; localStorage.setItem('{{ $followKey }}', following ? '1' : '0')" class="rounded-full border px-8 py-3 text-sm font-bold uppercase tracking-wide transition" style="border-color:#B50938;">
                    <span x-text="following ? 'Following' : 'Follow'"></span>
                </button>
            </div>
        </div>
    </div>

    <div class="space-y-12 px-4 md:px-8">
        <section class="bm-spotlight-panel">
            <h2 class="mb-4 text-2xl font-bold">Popular</h2>
            <div id="artist-popular" class="animate-pulse rounded-xl p-6" style="background:#0a0a0a;min-height:80px;"></div>
        </section>

        <section class="bm-spotlight-panel">
            <h2 class="mb-4 text-2xl font-bold">About</h2>
            <div class="max-w-3xl rounded-lg p-6" style="background:#0a0a0a;border:1px solid rgba(181,9,56,0.3);">
                <p class="leading-relaxed" style="color:#b3b3b3;" id="artist-bio">Loading…</p>
            </div>
        </section>

        <section class="bm-spotlight-panel">
            <h2 class="mb-4 text-2xl font-bold">All songs</h2>
            <div id="artist-all-tracks" class="animate-pulse rounded-xl p-6" style="background:#0a0a0a;min-height:120px;"></div>
        </section>
    </div>
</div>

<script>
(function () {
    const slug = document.getElementById('artist-page').dataset.slug;
    const fallback = 'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=256';
    function esc(s) { return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;'); }
    function trackRow(s, i, showPlay) {
        const p = JSON.stringify(s).replace(/'/g,'&#39;');
        const plays = showPlay && s.play_count ? `<span class="text-xs tabular-nums" style="color:#b3b3b3;">${esc(s.play_count)}</span>` : '';
        return `<div class="bm-track-row group" data-bmusic-play='${p}'>
            <span class="w-6 text-center text-sm group-hover:hidden" style="color:#b3b3b3;">${i+1}</span>
            <span class="hidden w-6 group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
            <img src="${esc(s.image_url||fallback)}" class="h-10 w-10 shrink-0 rounded object-cover" loading="lazy"/>
            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${esc(s.title)}</p><p class="truncate text-xs" style="color:#b3b3b3;">${esc(s.artist)}</p></div>
            ${plays}
        </div>`;
    }
    fetch(`{{ url('/api/artist') }}/${encodeURIComponent(slug)}/tracks`, { credentials:'same-origin', headers:{Accept:'application/json'} })
        .then(r => r.json())
        .then(d => {
            const root = document.querySelector('[data-bmusic-player-root]');
            const alpine = root && typeof Alpine !== 'undefined' ? Alpine.$data(root) : null;
            if (alpine) {
                alpine.popular = d.popular || [];
                alpine.allTracks = d.allTracks || [];
            }
            if (d.monthlyListeners) document.getElementById('artist-listeners').textContent = d.monthlyListeners + ' monthly listeners';
            if (d.bio) document.getElementById('artist-bio').textContent = d.bio;
            const pop = document.getElementById('artist-popular');
            pop.className = 'rounded-xl p-2';
            pop.style.background = '#0a0a0a';
            pop.innerHTML = (d.popular||[]).map((s,i) => trackRow(s,i,true)).join('') || '<p style="color:#b3b3b3;">No tracks yet.</p>';
            const all = document.getElementById('artist-all-tracks');
            all.className = 'rounded-xl p-2';
            all.style.background = '#0a0a0a';
            all.innerHTML = (d.allTracks||[]).map((s,i) => trackRow(s,i,true)).join('') || '<p style="color:#b3b3b3;">No tracks yet.</p>';
        }).catch(() => {
            document.getElementById('artist-bio').textContent = 'Could not load artist catalog.';
        });
})();
</script>
@endsection
