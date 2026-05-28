@extends('layouts.app')

@section('title', $manga['title'])

@section('content')
<article class="grid gap-10 lg:grid-cols-[280px_1fr]">
    <div class="mx-auto w-full max-w-[280px]">
        <img
            src="{{ $manga['cover_url'] }}"
            alt="{{ $manga['title'] }}"
            class="yomu-detail-cover rounded-2xl shadow-2xl"
            loading="eager"
            referrerpolicy="no-referrer"
            onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($manga['title']) }}&background=1e1b4b&color=a78bfa&size=512'"
        />
        <button
            type="button"
            id="favorite-btn"
            data-url="{{ route('manga.favorite', $manga['id']) }}"
            data-favorited="{{ $isFavorite ? '1' : '0' }}"
            class="yomu-btn mt-4 w-full"
        >
            <i class="fa-{{ $isFavorite ? 'solid' : 'regular' }} fa-heart mr-2"></i>
            <span id="favorite-label">{{ $isFavorite ? 'In favorites' : 'Add to favorites' }}</span>
        </button>
    </div>

    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-violet-400">{{ $manga['status'] }} · {{ $manga['year'] ?? '—' }}</p>
        <h1 class="mt-2 text-3xl font-black md:text-4xl">{{ $manga['title'] }}</h1>
        <p class="mt-2 text-slate-400">by {{ $manga['author'] }}</p>

        @if (!empty($manga['tags']))
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($manga['tags'] as $tag)
                    <span class="yomu-tag">{{ $tag }}</span>
                @endforeach
            </div>
        @endif

        <p class="mt-6 leading-relaxed text-slate-300">{{ Str::limit($manga['description'], 600) }}</p>

        <section class="mt-10">
            <h2 class="yomu-section-title mb-4 text-xl">Chapters</h2>
            @if ($chapterPaginator->isEmpty())
                <p class="text-slate-500">No English chapters available. Try again later.</p>
            @else
                <ul class="yomu-chapter-list max-h-[480px] overflow-y-auto">
                    @foreach ($chapterPaginator as $chapter)
                        <li>
                            <a href="{{ route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $chapter['id']]) }}" class="yomu-chapter-link" data-loader-label="Opening chapter…">
                                <span>{{ $chapter['title'] }}</span>
                                <i class="fa-solid fa-chevron-right text-slate-600"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($chapterPaginator->hasPages())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($chapterPaginator->onFirstPage())
                            <span class="yomu-btn-outline pointer-events-none opacity-40">← Newer</span>
                        @else
                            <a href="{{ $chapterPaginator->previousPageUrl() }}" class="yomu-btn-outline">← Newer</a>
                        @endif
                        <span class="self-center text-xs text-slate-500">Page {{ $chapterPaginator->currentPage() }} / {{ $chapterPaginator->lastPage() }}</span>
                        @if ($chapterPaginator->hasMorePages())
                            <a href="{{ $chapterPaginator->nextPageUrl() }}" class="yomu-btn-outline">Older →</a>
                        @else
                            <span class="yomu-btn-outline pointer-events-none opacity-40">Older →</span>
                        @endif
                    </div>
                @endif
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
    if (!res.ok) return;
    const data = await res.json();
    const on = !!data.favorited;
    btn.dataset.favorited = on ? '1' : '0';
    btn.querySelector('i').className = on ? 'fa-solid fa-heart mr-2' : 'fa-regular fa-heart mr-2';
    document.getElementById('favorite-label').textContent = on ? 'In favorites' : 'Add to favorites';
});
</script>
@endsection
