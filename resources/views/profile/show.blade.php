@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="mx-auto max-w-4xl">
    <header class="yomu-profile-header mb-10 flex flex-col items-center gap-6 rounded-2xl border border-white/10 bg-slate-900/50 p-8 text-center sm:flex-row sm:text-left">
        <x-user-avatar :user="$user" size="h-28 w-28" text="text-3xl" />
        <div class="flex-1">
            <h1 class="text-3xl font-black">{{ $user->name }}</h1>
            <p class="mt-1 text-slate-400">{{ $user->email }}</p>
            <p class="mt-2 text-sm text-slate-500">
                <i class="fa-regular fa-calendar mr-1"></i>
                Member since {{ $user->created_at->format('F j, Y') }}
            </p>
        </div>
        <a href="{{ route('profile.edit') }}" class="yomu-btn shrink-0">
            <i class="fa-solid fa-pen"></i> Edit profile
        </a>
    </header>

    <section class="mb-10">
        <h2 class="yomu-section-title mb-4 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-heart text-violet-400"></i> Favorite manga
        </h2>
        @if ($favoriteManga->isEmpty())
            <p class="yomu-empty rounded-xl p-8 text-center text-slate-500">No favorite manga yet.</p>
        @else
            <div class="yomu-grid">
                @foreach ($favoriteManga as $fav)
                    @include('partials.manga-card', ['manga' => [
                        'id' => $fav->manga_id,
                        'title' => $fav->title,
                        'author' => $fav->author,
                        'cover_url' => $fav->cover_url,
                        'url' => route('manga.show', $fav->manga_id),
                    ]])
                @endforeach
            </div>
        @endif
    </section>

    <section class="mb-10">
        <h2 class="yomu-section-title mb-4 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-heart text-cyan-400"></i> Favorite anime
        </h2>
        @if ($favoriteAnime->isEmpty())
            <p class="yomu-empty rounded-xl p-8 text-center text-slate-500">No favorite anime yet.</p>
        @else
            <div class="yomu-grid">
                @foreach ($favoriteAnime as $fav)
                    @include('partials.anime-card', ['anime' => [
                        'mal_id' => $fav->anime_mal_id,
                        'title' => $fav->title,
                        'cover_url' => $fav->cover_url,
                        'url' => route('anime.show', $fav->anime_mal_id),
                    ]])
                @endforeach
            </div>
        @endif
    </section>

    <section class="mb-10" data-reading-history-section>
        <h2 class="yomu-section-title mb-4 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-book-open text-violet-400"></i> Reading history
        </h2>
        <p
            data-reading-history-empty
            class="yomu-empty rounded-xl p-8 text-center text-slate-500 {{ $readingHistory->isNotEmpty() ? 'hidden' : '' }}"
        >No reading history yet. Start reading some manga!</p>
        <ul class="yomu-chapter-list {{ $readingHistory->isEmpty() ? 'hidden' : '' }}" data-reading-history-list>
            @foreach ($readingHistory as $item)
                <li class="yomu-history-item" data-history-item data-history-id="{{ $item->id }}">
                    <div class="yomu-chapter-link flex flex-wrap items-center justify-between gap-4">
                        <a href="{{ $item->continueUrl() }}" class="group flex min-w-0 flex-1 items-center gap-3">
                            @if ($item->manga_cover)
                                <img src="{{ $item->manga_cover }}" alt="" class="h-16 w-12 shrink-0 rounded object-cover" loading="lazy" referrerpolicy="no-referrer" />
                            @else
                                <span class="flex h-16 w-12 shrink-0 items-center justify-center rounded bg-violet-500/20 text-violet-400">
                                    <i class="fa-solid fa-book"></i>
                                </span>
                            @endif
                            <span class="min-w-0">
                                <span class="font-medium text-white group-hover:text-violet-300">{{ $item->manga_title }}</span>
                                @if ($label = $item->chapterDisplayLabel())
                                    <span class="mt-0.5 block text-xs text-slate-500">Last chapter read: {{ $label }}</span>
                                @endif
                                <span class="mt-0.5 block text-xs text-slate-600">{{ $item->read_at->format('M j, Y g:i A') }}</span>
                            </span>
                        </a>
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($item->hasValidChapterId())
                                <a href="{{ $item->continueUrl() }}" class="yomu-btn yomu-btn--sm">
                                    Continue reading
                                </a>
                            @endif
                            <button
                                type="button"
                                class="yomu-history-delete"
                                data-history-delete
                                data-url="{{ route('profile.reading-history.destroy', $item) }}"
                                aria-label="Remove from reading history"
                                title="Remove from history"
                            >
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
    <section class="mb-10" data-watching-history-section>
        <h2 class="yomu-section-title mb-4 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-clapperboard text-cyan-400"></i> Watching history
        </h2>
        <p
            data-watching-history-empty
            class="yomu-empty rounded-xl p-8 text-center text-slate-500 {{ $watchingHistory->isNotEmpty() ? 'hidden' : '' }}"
        >No watching history yet. Start watching some anime!</p>
        <ul class="yomu-chapter-list {{ $watchingHistory->isEmpty() ? 'hidden' : '' }}" data-watching-history-list>
            @foreach ($watchingHistory as $item)
                <li class="yomu-history-item" data-watching-item data-watching-id="{{ $item->id }}">
                    <div class="yomu-chapter-link flex flex-wrap items-center justify-between gap-4">
                        <a href="{{ $item->continueUrl() }}" class="group flex min-w-0 flex-1 items-center gap-3">
                            @if ($item->cover_url)
                                <img src="{{ $item->cover_url }}" alt="" class="h-16 w-12 shrink-0 rounded object-cover" loading="lazy" referrerpolicy="no-referrer" />
                            @else
                                <span class="flex h-16 w-12 shrink-0 items-center justify-center rounded bg-cyan-500/20 text-cyan-400">
                                    <i class="fa-solid fa-tv"></i>
                                </span>
                            @endif
                            <span class="min-w-0">
                                <span class="font-medium text-white group-hover:text-cyan-300">{{ $item->title }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">Last episode watched: {{ $item->episodeDisplayLabel() }}</span>
                                <span class="mt-0.5 block text-xs text-slate-600">{{ $item->viewed_at->format('M j, Y g:i A') }}</span>
                            </span>
                        </a>
                        <div class="flex shrink-0 items-center gap-2">
                            <a href="{{ $item->continueUrl() }}" class="yomu-btn yomu-btn--sm yomu-btn--cyan">
                                Continue watching
                            </a>
                            <button
                                type="button"
                                class="yomu-history-delete"
                                data-watching-delete
                                data-url="{{ route('profile.watching-history.destroy', $item) }}"
                                aria-label="Remove from watching history"
                                title="Remove from history"
                            >
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <section id="send-feedback" class="mb-10 scroll-mt-8 rounded-2xl border border-white/10 bg-slate-900/50 p-6">
        <h2 class="yomu-section-title mb-2 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-paper-plane text-violet-400"></i> Send Feedback
        </h2>
        <p class="mb-6 text-sm text-slate-500">Share bugs, ideas, or rate your experience on Yomu.</p>

        <form method="POST" action="{{ route('feedback.store') }}" class="space-y-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-400">Name</label>
                    <input type="text" value="{{ $user->name }}" readonly class="yomu-input w-full cursor-not-allowed opacity-70" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-400">Email</label>
                    <input type="email" value="{{ $user->email }}" readonly class="yomu-input w-full cursor-not-allowed opacity-70" />
                </div>
            </div>

            <div>
                <label for="feedback-subject" class="mb-1 block text-sm font-medium text-slate-300">Subject</label>
                <input
                    id="feedback-subject"
                    type="text"
                    name="subject"
                    value="{{ old('subject') }}"
                    required
                    maxlength="255"
                    class="yomu-input w-full"
                    placeholder="Brief summary"
                />
                @error('subject')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="feedback-message" class="mb-1 block text-sm font-medium text-slate-300">Message</label>
                <textarea
                    id="feedback-message"
                    name="message"
                    rows="5"
                    required
                    minlength="10"
                    maxlength="5000"
                    class="yomu-input w-full resize-y"
                    placeholder="Tell us what you think…"
                >{{ old('message') }}</textarea>
                @error('message')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @php
                $feedbackRating = (int) old('rating');
            @endphp
            <div class="star-rating-field">
                <span class="mb-2 block text-sm font-medium text-slate-300">Rating <span class="text-slate-500">(optional)</span></span>
                <div
                    id="feedback-star-rating"
                    class="star-rating"
                    role="group"
                    aria-label="Rating from 1 to 5 stars"
                    data-star-rating
                    data-initial-rating="{{ $feedbackRating }}"
                >
                    <input
                        type="hidden"
                        name="rating"
                        id="feedback-rating-value"
                        value="{{ old('rating') }}"
                    />
                    <div class="star-rating__track">
                        @for ($star = 1; $star <= 5; $star++)
                            <button
                                type="button"
                                class="star-rating__btn {{ $feedbackRating >= $star ? 'is-lit' : '' }}"
                                data-star-value="{{ $star }}"
                                aria-label="Rate {{ $star }} out of 5"
                                aria-pressed="{{ $feedbackRating >= $star ? 'true' : 'false' }}"
                                title="{{ $star }} star{{ $star > 1 ? 's' : '' }}"
                            >
                                <i
                                    class="star-rating__icon fa-star {{ $feedbackRating >= $star ? 'fa-solid' : 'fa-regular' }}"
                                    aria-hidden="true"
                                ></i>
                            </button>
                        @endfor
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500" data-rating-hint>
                    @if ($feedbackRating > 0)
                        {{ $feedbackRating }} star{{ $feedbackRating > 1 ? 's' : '' }} selected
                    @else
                        Click a star to rate (optional)
                    @endif
                </p>
                @error('rating')
                    <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="yomu-btn">
                <i class="fa-solid fa-paper-plane"></i> Submit feedback
            </button>
        </form>
    </section>

    <section id="my-feedback" class="mb-10 scroll-mt-8">
        <h2 class="yomu-section-title mb-4 flex items-center gap-2 text-xl">
            <i class="fa-solid fa-comments text-cyan-400"></i> My Feedback
        </h2>

        @if ($myFeedback->isEmpty())
            <p class="yomu-empty rounded-xl p-8 text-center text-slate-500">You have not sent any feedback yet.</p>
        @else
            <ul class="space-y-4">
                @foreach ($myFeedback as $item)
                    <li class="rounded-xl border border-white/10 bg-slate-900/50 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="font-semibold text-white">{{ $item->subject }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $item->created_at->format('M j, Y H:i') }}</p>
                            </div>
                            @php
                                $badge = match ($item->status) {
                                    'resolved' => 'yomu-badge--active',
                                    'read' => 'yomu-badge--user',
                                    default => 'yomu-badge--new',
                                };
                            @endphp
                            <span class="yomu-badge {{ $badge }}">{{ $item->statusLabel() }}</span>
                        </div>

                        <p class="mt-2 text-sm text-amber-400">
                            @if ($item->rating)
                                <span class="text-slate-500">Rating:</span>
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="fa-{{ $i <= $item->rating ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                                @endfor
                                <span class="text-slate-500">({{ $item->rating }}/5)</span>
                            @else
                                <span class="text-slate-500">No rating</span>
                            @endif
                        </p>

                        <p class="mt-3 whitespace-pre-wrap text-sm text-slate-400">{{ $item->message }}</p>

                        @if ($item->admin_reply)
                            <div class="mt-4 rounded-lg border border-violet-500/20 bg-violet-500/5 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-violet-400">Admin reply</p>
                                <p class="mt-2 whitespace-pre-wrap text-sm text-slate-300">{{ $item->admin_reply }}</p>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function clampRating(raw) {
        var n = parseInt(String(raw || ''), 10);
        return !isNaN(n) && n >= 1 && n <= 5 ? n : 0;
    }

    function setStarButton(btn, lit) {
        var icon = btn.querySelector('.star-rating__icon');
        if (!icon) return;
        icon.classList.toggle('fa-solid', lit);
        icon.classList.toggle('fa-regular', !lit);
        btn.classList.toggle('is-lit', lit);
        btn.setAttribute('aria-pressed', lit ? 'true' : 'false');
    }

    function initStarRating() {
        document.querySelectorAll('[data-star-rating]:not([data-star-rating-ready])').forEach(function (group) {
            var hidden = group.querySelector('input[type="hidden"][name="rating"]');
            var stars = Array.prototype.slice.call(group.querySelectorAll('.star-rating__btn[data-star-value]'));
            stars.sort(function (a, b) {
                return parseInt(a.getAttribute('data-star-value'), 10) - parseInt(b.getAttribute('data-star-value'), 10);
            });
            var display = group.querySelector('[data-rating-display]');
            var field = group.closest('.star-rating-field');
            var hint = field ? field.querySelector('[data-rating-hint]') : null;

            if (!hidden || stars.length === 0) return;

            group.setAttribute('data-star-rating-ready', '1');

            var selected = clampRating(hidden.value || group.getAttribute('data-initial-rating') || 0);

            function updateDisplay(value) {
                if (display) {
                    display.textContent = value > 0 ? '(' + value + '/5)' : '';
                    display.classList.toggle('star-rating__score--empty', value === 0);
                }
                if (hint) {
                    hint.textContent = value > 0
                        ? value + ' star' + (value > 1 ? 's' : '') + ' selected'
                        : 'Click a star to rate (optional)';
                }
            }

            function paint(value) {
                stars.forEach(function (btn) {
                    var starNum = parseInt(btn.getAttribute('data-star-value'), 10);
                    setStarButton(btn, value > 0 && starNum <= value);
                });
                updateDisplay(value);
            }

            function commit(value) {
                selected = clampRating(value);
                hidden.value = selected > 0 ? String(selected) : '';
                paint(selected);
            }

            stars.forEach(function (btn) {
                var starNum = parseInt(btn.getAttribute('data-star-value'), 10);
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    commit(starNum);
                });
                btn.addEventListener('mouseenter', function () { paint(starNum); });
                btn.addEventListener('focus', function () { paint(starNum); });
            });

            group.addEventListener('mouseleave', function () { paint(selected); });
            group.addEventListener('focusout', function (e) {
                if (!group.contains(e.relatedTarget)) paint(selected);
            });

            commit(selected);
        });
    }

    function initHistorySection(config) {
        var section = document.querySelector(config.section);
        if (!section) return;

        var list = section.querySelector(config.list);
        var empty = section.querySelector(config.empty);
        var csrf = document.querySelector('meta[name="csrf-token"]');
        var token = csrf ? csrf.getAttribute('content') : '';

        function syncEmptyState() {
            var hasItems = list && list.querySelector(config.item);
            if (list) list.classList.toggle('hidden', !hasItems);
            if (empty) empty.classList.toggle('hidden', !!hasItems);
        }

        section.addEventListener('click', function (event) {
            var button = event.target.closest(config.deleteBtn);
            if (!button) return;

            event.preventDefault();
            event.stopPropagation();

            if (!window.confirm(config.confirmMessage)) return;

            var item = button.closest(config.item);
            var url = button.getAttribute('data-url');
            if (!item || !url) return;

            button.disabled = true;

            fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('delete failed');
                    item.remove();
                    syncEmptyState();
                })
                .catch(function () {
                    button.disabled = false;
                    window.alert('Could not remove this entry. Please try again.');
                });
        });
    }

    function initProfilePage() {
        initStarRating();
        initHistorySection({
            section: '[data-reading-history-section]',
            list: '[data-reading-history-list]',
            empty: '[data-reading-history-empty]',
            item: '[data-history-item]',
            deleteBtn: '[data-history-delete]',
            confirmMessage: 'Remove this from reading history?'
        });
        initHistorySection({
            section: '[data-watching-history-section]',
            list: '[data-watching-history-list]',
            empty: '[data-watching-history-empty]',
            item: '[data-watching-item]',
            deleteBtn: '[data-watching-delete]',
            confirmMessage: 'Remove this from watching history?'
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfilePage);
    } else {
        initProfilePage();
    }
})();
</script>
@endpush
