@extends('layouts.app')

@section('title', $anime['title'])

@section('content')
<article class="grid gap-10 lg:grid-cols-[280px_1fr]">
    <div class="mx-auto w-full max-w-[280px]">
        <img
            src="{{ $anime['cover_url'] ?? 'https://ui-avatars.com/api/?name=Anime&background=0c1929&color=38bdf8&size=512' }}"
            alt="{{ $anime['title'] }}"
            class="yomu-detail-cover rounded-2xl shadow-2xl"
            referrerpolicy="no-referrer"
        />
        @if (!empty($episodes))
            <a href="{{ route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $episodes[0]['number']]) }}" class="yomu-btn mt-4 flex w-full items-center justify-center gap-2">
                <i class="fa-solid fa-play"></i> Watch episode 1
            </a>
        @endif
        <button
            type="button"
            id="favorite-btn"
            data-url="{{ route('anime.favorite', $anime['mal_id']) }}"
            data-favorited="{{ ($isFavorite ?? false) ? '1' : '0' }}"
            class="yomu-btn-outline mt-3 flex w-full items-center justify-center gap-2"
        >
            <i class="fa-{{ ($isFavorite ?? false) ? 'solid' : 'regular' }} fa-heart text-cyan-400"></i>
            <span id="favorite-label">{{ ($isFavorite ?? false) ? 'In favorites' : 'Add to favorites' }}</span>
        </button>
    </div>

    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-cyan-400">{{ $anime['status'] }} · {{ $anime['year'] ?? '—' }}</p>
        <h1 class="mt-2 text-3xl font-black md:text-4xl">{{ $anime['title'] }}</h1>
        @if (!empty($anime['title_english']) && $anime['title_english'] !== $anime['title'])
            <p class="mt-1 text-slate-400">{{ $anime['title_english'] }}</p>
        @endif

        <div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-400">
            @if ($anime['score'])
                <span><i class="fa-solid fa-star text-amber-400"></i> {{ $anime['score'] }}</span>
            @endif
            <span>{{ count($episodes) }} episodes listed</span>
        </div>

        @if (!empty($anime['genres']))
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($anime['genres'] as $genre)
                    <span class="yomu-tag">{{ $genre }}</span>
                @endforeach
            </div>
        @endif

        <p class="mt-6 leading-relaxed text-slate-300">{{ $anime['synopsis'] ?: 'No synopsis available.' }}</p>

        @if (!empty($anime['trailer']))
            <section class="mt-10">
                <h2 class="yomu-section-title mb-4 text-xl">Trailer</h2>
                <div class="aspect-video overflow-hidden rounded-2xl border border-white/10 bg-black">
                    <iframe src="{{ $anime['trailer'] }}" class="h-full w-full" allowfullscreen loading="lazy" referrerpolicy="no-referrer" title="Trailer"></iframe>
                </div>
            </section>
        @endif

        <section class="mt-10">
            <h2 class="yomu-section-title mb-4 text-xl">Episodes</h2>
            @if (empty($episodes))
                <p class="text-slate-500">No episodes found.</p>
            @else
                <ul class="yomu-chapter-list max-h-[520px] overflow-y-auto">
                    @foreach ($episodes as $ep)
                        <li>
                            <a href="{{ route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $ep['number']]) }}" class="yomu-chapter-link group">
                                <span>
                                    <span class="font-medium text-white group-hover:text-cyan-300">{{ $ep['title'] }}</span>
                                    @if (!empty($ep['filler']))
                                        <span class="ml-2 text-xs text-amber-500">Filler</span>
                                    @endif
                                </span>
                                <i class="fa-solid fa-play text-cyan-500 opacity-70 group-hover:opacity-100"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</article>

<script>
document.getElementById('favorite-btn')?.addEventListener('click', async function () {
    const btn = this;
    const res = await fetch(btn.dataset.url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    });
    const data = await res.json();
    const on = !!data.favorited;
    btn.dataset.favorited = on ? '1' : '0';
    btn.querySelector('i').className = on ? 'fa-solid fa-heart text-cyan-400' : 'fa-regular fa-heart text-cyan-400';
    document.getElementById('favorite-label').textContent = on ? 'In favorites' : 'Add to favorites';
});
</script>
@endsection
