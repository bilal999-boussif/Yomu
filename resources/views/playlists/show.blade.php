@extends('layouts.app')

@section('title', $playlist->name)

@section('content')
@php
    $mins = (int) floor($playlist->totalDuration() / 60);
    $followKey = 'bmusic_follow_pl_'.md5($playlist->name);
@endphp

<div class="bmusic-fade-in -mx-4 md:-mx-8" x-data="{ following: localStorage.getItem('{{ $followKey }}') === '1' }">
    <div class="relative mb-8 flex min-h-[280px] flex-col justify-end bg-gradient-to-b from-raspberry/30 to-[#0b1d3a] px-6 pb-8 pt-16 md:min-h-[320px] md:px-10">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end">
            <div class="flex h-44 w-44 shrink-0 items-center justify-center rounded-lg bg-[#282828] shadow-2xl sm:h-52 sm:w-52">
                @if ($playlist->cover_url)
                    <img src="{{ $playlist->cover_url }}" class="h-full w-full rounded-lg object-cover" alt="" />
                @else
                    <i class="fa-solid fa-music text-6xl text-white/40"></i>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-widest text-white/70">Playlist</p>
                <h1 class="mt-2 text-3xl font-black md:text-6xl">{{ $playlist->name }}</h1>
                <p class="mt-3 text-sm text-white/60">
                    <span class="font-semibold text-white">{{ auth()->user()->name }}</span>
                    · {{ $playlist->songs->count() }} songs
                    @if ($mins > 0), {{ $mins }} min @endif
                </p>
                @if ($playlist->description)
                    <p class="mt-2 max-w-xl text-sm text-white/50">{{ $playlist->description }}</p>
                @endif
                <div class="mt-6 flex flex-wrap gap-4">
                    @if (count($tracks))
                        <button @click="playQueue(@js($tracks), 0)" class="flex h-14 w-14 items-center justify-center rounded-full bg-raspberry text-xl text-white shadow-2xl transition hover:scale-105">
                            <i class="fa-solid fa-play ml-0.5"></i>
                        </button>
                    @endif
                    <button
                        type="button"
                        @click="following = !following; localStorage.setItem('{{ $followKey }}', following ? '1' : '0')"
                        class="rounded-full border border-white/40 px-8 py-3 text-sm font-bold transition hover:scale-105"
                        :class="following && 'bg-white/10'"
                    >
                        <span x-text="following ? 'Following' : 'Follow'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="px-4 md:px-8">
        @if (count($tracks))
            <div id="playlist-tracks" data-playlist-id="{{ $playlist->id }}">
                @include('partials.track-list', ['tracks' => $tracks])
            </div>
            @if ($hasMore ?? false)
                <button type="button" id="playlist-load-more" class="mt-6 w-full rounded-full py-2 text-sm font-semibold" style="border:1px solid #404040;color:#b3b3b3;">
                    Load more ({{ ($totalSongs ?? 0) - count($tracks) }} remaining)
                </button>
            @endif
        @else
            <div class="rounded-lg bg-[#181818] py-16 text-center text-white/45">
                <p>This playlist is empty. Add songs using + in the player.</p>
            </div>
        @endif
    </div>
</div>

@if ($hasMore ?? false)
<script>
(function () {
    const btn = document.getElementById('playlist-load-more');
    const list = document.getElementById('playlist-tracks');
    if (!btn || !list) return;
    const playlistId = list.dataset.playlistId;
    let page = 2;
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        btn.textContent = 'Loading…';
        try {
            const res = await fetch(`/api/playlists/${playlistId}/songs?page=${page}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await res.json();
            const start = list.querySelectorAll('[data-bmusic-play]').length;
            data.songs?.forEach((song, i) => {
                const row = document.createElement('div');
                row.className = 'bm-track-row group';
                row.setAttribute('data-bmusic-play', JSON.stringify(song));
                row.innerHTML = `
                    <span class="w-6 text-center text-sm group-hover:hidden" style="color:#b3b3b3;">${start + i + 1}</span>
                    <span class="hidden w-6 text-center group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
                    <img src="${song.image_url || ''}" class="h-10 w-10 shrink-0 rounded object-cover" loading="lazy" decoding="async"/>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">${song.title || ''}</p><p class="truncate text-xs" style="color:#b3b3b3;">${song.artist || ''}</p></div>
                    <span class="text-xs tabular-nums" style="color:#b3b3b3;">—</span>`;
                list.appendChild(row);
            });
            page += 1;
            if (!data.has_more) btn.remove();
            else { btn.disabled = false; btn.textContent = 'Load more songs'; }
        } catch {
            btn.disabled = false;
            btn.textContent = 'Load more songs';
        }
    });
})();
</script>
@endif
@endsection
