{{-- Expanded player — album art left, controls right, Up Next below --}}
<div
    x-show="playerExpanded"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="bm-expanded bm-offset-panel fixed inset-0 z-[300] flex flex-col"
    @keydown.escape.window="closeExpanded()"
>
    <div class="bm-expanded-bg" aria-hidden="true"></div>

    <header class="bm-expanded-header relative z-10 flex shrink-0 items-center justify-between gap-4 px-4 py-3 md:px-8">
        <span class="w-10 shrink-0" aria-hidden="true"></span>
        <span class="text-xs font-bold uppercase tracking-[0.2em] text-raspberry">Now playing</span>
        <button
            type="button"
            @click.stop="closeExpanded()"
            class="bm-expand-btn shrink-0"
            title="Close"
            aria-label="Close"
        >
            <i class="fa-solid fa-chevron-down"></i>
        </button>
    </header>

    <div class="bm-now-playing-view bm-scrollbar relative z-10 min-h-0 flex-1 overflow-y-auto overflow-x-hidden px-4 pb-10 md:px-8">
        <div class="bm-np-layout mx-auto w-full max-w-5xl pt-2 md:pt-6">
            <div class="bm-np-main-card">
                <div class="bm-np-art-column">
                    <div class="bm-np-album-wrap" :class="isPlaying && 'bm-np-is-playing'">
                        <div class="bm-np-album-glow" aria-hidden="true"></div>
                        <div class="bm-np-album-frame">
                            <img
                                :src="displayTrack?.image_url"
                                :alt="displayTrack?.title"
                                class="bm-np-album"
                                loading="eager"
                                decoding="async"
                            />
                        </div>
                    </div>
                </div>

                <div class="bm-np-controls-column">
                    <h1 class="bm-np-song-title" x-text="displayTrack?.title || 'Unknown track'"></h1>
                    <p class="bm-np-artist-line" x-text="displayTrack?.artist || displayArtist?.name || 'Unknown artist'"></p>
                    <p
                        class="bm-np-album-line"
                        x-show="displayTrack?.album && displayTrack.album !== 'BMusic'"
                        x-text="displayTrack?.album"
                    ></p>

                    <p x-show="loading" class="bm-np-status">
                        <i class="fa-solid fa-spinner fa-spin text-raspberry"></i>
                        <span>Buffering…</span>
                    </p>
                    <p x-show="errorMessage && !loading" class="bm-np-status text-raspberry" x-text="errorMessage"></p>

                    <div class="bm-np-transport">
                        <button type="button" @click.stop="prev()" class="bm-icon-btn bm-np-transport-btn" title="Previous">
                            <i class="fa-solid fa-backward-step"></i>
                        </button>
                        <button type="button" @click.stop="togglePlay()" class="bm-play-btn bm-np-play-btn" title="Play / Pause">
                            <i
                                class="fa-solid"
                                :class="loading ? 'fa-spinner fa-spin' : (isPlaying ? 'fa-pause' : 'fa-play ml-0.5')"
                            ></i>
                        </button>
                        <button type="button" @click.stop="next()" class="bm-icon-btn bm-np-transport-btn" title="Next">
                            <i class="fa-solid fa-forward-step"></i>
                        </button>
                    </div>

                    <div class="bm-np-progress-block">
                        <span class="bm-np-time" x-text="formatTime(currentTime)"></span>
                        <div class="bm-progress bm-progress-lg flex-1" @click.stop="seek($event)">
                            <div class="bm-progress-fill" :style="`width: ${progressPct()}%`"></div>
                        </div>
                        <span class="bm-np-time bm-np-time-end" x-text="formatTime(duration)"></span>
                    </div>

                    <div class="bm-np-actions">
                        <button
                            type="button"
                            @click.stop="toggleLike()"
                            class="bm-np-action-btn"
                            :class="liked && 'is-active'"
                            title="Like"
                        >
                            <i class="fa-solid fa-heart"></i>
                            <span class="sr-only">Like</span>
                        </button>
                        <button
                            type="button"
                            @click.stop="openAddToPlaylist()"
                            class="bm-np-action-btn"
                            title="Add to playlist"
                        >
                            <i class="fa-solid fa-list-ul"></i>
                            <span class="sr-only">Add to playlist</span>
                        </button>
                        <div class="bm-np-volume">
                            <i class="fa-solid fa-volume-low text-bm-muted"></i>
                            <input
                                type="range"
                                min="0"
                                max="1"
                                step="0.01"
                                class="bm-volume bm-np-volume-slider"
                                :value="volume"
                                @input.stop="setVolume($event)"
                            />
                            <i class="fa-solid fa-volume-high text-bm-muted"></i>
                        </div>
                    </div>
                </div>
            </div>

            <section class="bm-np-upnext" x-show="upNext.length">
                <h2 class="bm-np-upnext-title">Up Next</h2>
                <ul class="bm-np-upnext-list">
                    <template x-for="(item, i) in upNext" :key="item.id + '-' + item.queueIndex">
                        <li>
                            <button
                                type="button"
                                class="bm-np-upnext-row"
                                @click.stop="playQueueIndex(item.queueIndex)"
                            >
                                <img
                                    :src="item.image_url"
                                    :alt="item.title"
                                    class="bm-np-upnext-thumb"
                                    loading="lazy"
                                    decoding="async"
                                />
                                <div class="bm-np-upnext-meta min-w-0 flex-1 text-left">
                                    <p class="bm-np-upnext-song truncate" x-text="item.title"></p>
                                    <p class="bm-np-upnext-artist truncate" x-text="item.artist"></p>
                                </div>
                                <span class="bm-np-upnext-dur tabular-nums" x-text="item.duration_formatted || '—'"></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</div>
