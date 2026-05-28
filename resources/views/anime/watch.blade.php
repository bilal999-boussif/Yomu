@extends('layouts.app')

@section('title', $anime['title'].' — Episode '.$episodeNumber)

@section('content')
<div class="yomu-watch-toolbar sticky top-16 z-40 mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-white/10 bg-slate-900/95 px-4 py-3 backdrop-blur-xl">
    <a href="{{ route('anime.show', $anime['mal_id']) }}" class="text-sm text-cyan-400 hover:text-violet-400">
        <i class="fa-solid fa-arrow-left"></i> {{ Str::limit($anime['title'], 28) }}
    </a>

    <label class="sr-only" for="episode-jump">Jump to episode</label>
    <select id="episode-jump" class="yomu-select max-w-[200px] flex-1">
        @foreach ($episodes as $ep)
            <option value="{{ route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $ep['number']]) }}" @selected((int)$ep['number'] === $episodeNumber)>
                {{ $ep['title'] }}
            </option>
        @endforeach
    </select>

    <div class="ml-auto flex gap-2">
        @if ($prevEpisode)
            <a href="{{ route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $prevEpisode]) }}" class="yomu-btn-outline text-sm">
                <i class="fa-solid fa-chevron-left"></i> Prev
            </a>
        @endif
        @if ($nextEpisode)
            <a href="{{ route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $nextEpisode]) }}" class="yomu-btn text-sm">
                Next <i class="fa-solid fa-chevron-right"></i>
            </a>
        @endif
    </div>
</div>

<h1 class="mb-2 text-xl font-bold">{{ $episode['title'] ?? 'Episode '.$episodeNumber }}</h1>
<p class="mb-4 text-sm text-slate-500">
    @if ($provider === 'weeb-cli')
        Streaming via HiAnime
    @elseif ($provider === 'consumet')
        Streaming via Consumet
    @elseif (str_starts_with($provider, 'hianime') || str_starts_with($provider, 'consumet-'))
        Direct stream via {{ str_starts_with($provider, 'consumet-') ? 'Consumet' : 'HiAnime' }} API
    @elseif ($provider === '4animo')
        Embedded player (4animo — minimal ads)
    @elseif ($streamUrl)
        Direct video stream
    @else
        Streaming coming soon
    @endif
</p>

<div id="watch-loading" class="yomu-reader-loading mb-4 flex items-center justify-center gap-3 rounded-xl border border-cyan-500/20 bg-cyan-500/10 py-6">
    <i class="fa-solid fa-circle-notch fa-spin text-cyan-400"></i>
    <span>Loading video…</span>
</div>

<div class="yomu-player-wrap aspect-video overflow-hidden rounded-2xl border border-white/10 bg-black shadow-2xl">
    @if ($streamUrl && ! $isM3u8)
        <video id="yomu-video" class="h-full w-full" controls playsinline poster="{{ $anime['cover_url'] }}">
            <source src="{{ $streamUrl }}" type="video/mp4" />
            Your browser does not support video playback.
        </video>
    @elseif ($streamUrl && $isM3u8)
        <video id="yomu-video" class="h-full w-full" controls playsinline poster="{{ $anime['cover_url'] }}"></video>
    @elseif ($embedUrl)
        <iframe
            id="yomu-embed"
            src="{{ $embedUrl }}"
            class="h-full w-full"
            allowfullscreen
            allow="autoplay; encrypted-media; picture-in-picture"
            referrerpolicy="no-referrer"
            title="{{ $anime['title'] }} Episode {{ $episodeNumber }}"
        ></iframe>
    @else
        <div class="flex h-full min-h-[240px] flex-col items-center justify-center gap-2 p-8 text-center text-slate-400">
            <i class="fa-solid fa-clock text-3xl text-violet-400"></i>
            <p class="font-medium text-slate-300">Streaming isn’t available for this episode yet.</p>
            <p class="text-sm">We’re fixing it — check back soon.</p>
        </div>
    @endif
</div>

@if ($streamUrl && $isM3u8)
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.7"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const video = document.getElementById('yomu-video');
        const src = @json($streamUrl);
        if (video && window.Hls && Hls.isSupported()) {
            const hls = new Hls();
            hls.loadSource(src);
            hls.attachMedia(video);
        } else if (video) {
            video.src = src;
        }
        document.getElementById('watch-loading')?.remove();
    });
    </script>
@else
    <script>
    document.getElementById('yomu-video')?.addEventListener('loadeddata', () => document.getElementById('watch-loading')?.remove());
    document.getElementById('yomu-embed')?.addEventListener('load', () => document.getElementById('watch-loading')?.remove());
    setTimeout(() => document.getElementById('watch-loading')?.remove(), 4000);
    </script>
@endif

<script>
document.getElementById('episode-jump')?.addEventListener('change', function () {
    if (this.value) window.location.href = this.value;
});
</script>
@endsection
