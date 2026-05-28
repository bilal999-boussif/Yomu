{{-- Mini player — chevron expands full player --}}
<footer
    x-show="hasTrack && !playerExpanded"
    x-cloak
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="translate-y-full opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    class="bm-player-bar bm-glass-player bm-offset-panel fixed bottom-0 right-0 z-[200] px-4 py-3"
>
    <p
        x-show="errorMessage"
        x-text="errorMessage"
        class="mx-auto mb-2 max-w-6xl truncate text-center text-xs font-medium text-raspberry"
    ></p>

    <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-4 md:grid-cols-[minmax(200px,1fr)_minmax(0,2fr)_minmax(140px,1fr)]">
        <div class="flex min-w-0 items-center gap-3">
            <div class="bm-mini-art-wrap shrink-0" :class="isPlaying && 'bm-art-playing'">
                <img
                    :src="displayTrack?.image_url"
                    :alt="displayTrack?.title"
                    class="bm-mini-art h-14 w-14 rounded-lg object-cover"
                    loading="lazy"
                    decoding="async"
                />
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-white" x-text="displayTrack?.title || '—'"></p>
                <p class="truncate text-xs text-bm-muted" x-text="displayTrack?.artist || '—'"></p>
            </div>
            <button
                type="button"
                @click.stop="toggleExpanded()"
                class="bm-expand-btn shrink-0"
                title="Expand player"
                aria-label="Expand player"
            >
                <i class="fa-solid fa-chevron-up text-sm"></i>
            </button>
        </div>

        <div class="flex flex-col items-center gap-2">
            <div class="flex items-center gap-4">
                <button type="button" @click.stop="prev()" class="bm-icon-btn" title="Previous">
                    <i class="fa-solid fa-backward-step"></i>
                </button>
                <button type="button" @click.stop="togglePlay()" class="bm-play-btn" title="Play / Pause">
                    <i class="fa-solid text-sm" :class="loading ? 'fa-spinner fa-spin' : (isPlaying ? 'fa-pause' : 'fa-play ml-0.5')"></i>
                </button>
                <button type="button" @click.stop="next()" class="bm-icon-btn" title="Next">
                    <i class="fa-solid fa-forward-step"></i>
                </button>
            </div>
            <div class="flex w-full max-w-lg items-center gap-2">
                <span class="w-10 shrink-0 text-right text-[11px] tabular-nums text-bm-muted" x-text="formatTime(currentTime)"></span>
                <div class="bm-progress min-w-0 flex-1" @click.stop="seek($event)">
                    <div class="bm-progress-fill" :style="`width: ${progressPct()}%`"></div>
                </div>
                <span class="w-10 shrink-0 text-[11px] tabular-nums text-bm-muted" x-text="formatTime(duration)"></span>
            </div>
        </div>

        <div class="hidden items-center justify-end gap-3 md:flex">
            <button type="button" @click.stop="toggleLike()" class="bm-icon-btn text-lg" :class="liked && '!text-raspberry'">
                <i class="fa-solid fa-heart"></i>
            </button>
            <button type="button" @click.stop="openAddToPlaylist()" class="bm-icon-btn text-lg" title="Add to playlist">
                <i class="fa-solid fa-plus"></i>
            </button>
            <i class="fa-solid fa-volume-low text-sm text-bm-muted"></i>
            <input type="range" min="0" max="1" step="0.01" class="bm-volume w-28" :value="volume" @input.stop="setVolume($event)" />
        </div>
    </div>
</footer>
