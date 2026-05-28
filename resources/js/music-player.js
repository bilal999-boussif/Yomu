const RECENT_KEY = 'bmusic_recently_played';
const LYRICS_CACHE_KEY = 'bmusic_lyrics_v1';
const ARTIST_INFO_CACHE_KEY = 'bmusic_artist_info_v1';
const SIDEBAR_COLLAPSED_KEY = 'bm_sidebar_collapsed';
const MAX_RECENT = 12;
const PREFETCH_CACHE = new Map();
const PLAYBACK_CACHE = new Map();
const AUDIO_PRELOAD = new Map();
const LYRICS_MEMORY = new Map();
const LOAD_TIMEOUT_MS = 4500;
const PLAYBACK_FETCH_MS = 3500;
const GENERIC_TITLE_RE = /^(youtube track|unknown title)$/i;
const GENERIC_ARTIST_RE = /^(youtube|unknown artist)$/i;
const LYRICS_FETCH_MS = 5000;
const FALLBACK_ART =
    'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=512&bold=true';

export function musicPlayer(initialQueue = []) {
    return {
        sidebarOpen: false,
        sidebarCollapsed: false,
        playlistsOpen: true,
        artistInfo: null,
        artistInfoLoading: false,
        queue: initialQueue,
        currentIndex: 0,
        audio: null,
        isPlaying: false,
        liked: false,
        likedIds: [],
        currentTime: 0,
        duration: 0,
        volume: 0.8,
        shuffle: false,
        repeat: 'off',
        loading: false,
        playerExpanded: false,
        lyricsText: '',
        lyricsLoading: false,
        errorMessage: '',
        createPlaylistOpen: false,
        addToPlaylistOpen: false,
        newPlaylistName: '',
        newPlaylistDesc: '',
        creatingPlaylist: false,
        userPlaylists: [],
        _playRetry: 0,
        _lyricsAbort: null,
        _lyricsSongKey: null,
        ytPlayer: null,
        useYoutube: false,
        _ytTimer: null,
        _ytReady: false,

        get current() {
            return this.queue[this.currentIndex] ?? null;
        },

        /** Current track with resolved artwork for UI */
        get displayTrack() {
            const track = this.current;
            if (!track) return null;
            return {
                ...track,
                image_url: this.artworkUrl(track),
            };
        },

        get hasTrack() {
            return !!this.current;
        },

        get displayArtist() {
            const track = this.displayTrack;
            const info = this.artistInfo;
            const name = info?.name || track?.artist || 'Unknown artist';

            return {
                name,
                image: info?.image || this.artistAvatarUrl(name),
                bio: info?.bio || '',
                country: info?.country || '',
                monthly_listeners: info?.monthly_listeners || '',
            };
        },

        get upNext() {
            return this.queue
                .slice(this.currentIndex + 1, this.currentIndex + 6)
                .map((song, i) => ({
                    ...this.enrichSong(song),
                    queueIndex: this.currentIndex + 1 + i,
                }));
        },

        artworkUrl(song) {
            if (!song) return FALLBACK_ART;
            const raw = (song.image_url || '').trim();
            if (raw && !raw.includes('ui-avatars.com') && raw.startsWith('http')) {
                return raw;
            }
            const id = String(song.id || '');
            const yt = id.match(/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/);
            if (yt) {
                return `https://i.ytimg.com/vi/${yt[1]}/hqdefault.jpg`;
            }
            const label = encodeURIComponent(`${song.title || 'Track'} ${song.artist || ''}`.trim());
            return `https://ui-avatars.com/api/?name=${label}&background=0A0A0A&color=B50938&size=512&bold=true`;
        },

        artistAvatarUrl(name) {
            const label = encodeURIComponent(name || 'Artist');

            return `https://ui-avatars.com/api/?name=${label}&background=1a0a10&color=B50938&size=512&bold=true`;
        },

        toggleSidebarCollapsed() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            try {
                localStorage.setItem(SIDEBAR_COLLAPSED_KEY, this.sidebarCollapsed ? '1' : '0');
            } catch {
                /* ignore */
            }
        },

        enrichSong(song) {
            if (!song?.id) return song;
            return {
                ...song,
                image_url: this.artworkUrl(song),
            };
        },

        init() {
            this.audio = new Audio();
            this.audio.volume = this.volume;
            this.audio.preload = 'auto';

            this.audio.addEventListener('timeupdate', () => {
                this.currentTime = this.audio.currentTime || 0;
                if (this.audio.duration && !isNaN(this.audio.duration)) {
                    this.duration = this.audio.duration;
                }
            });

            this.audio.addEventListener('durationchange', () => {
                this.duration = this.audio.duration || 0;
            });

            this.audio.addEventListener('loadedmetadata', () => {
                this.duration = this.audio.duration || 0;
            });

            this.audio.addEventListener('ended', () => this.onEnded());

            this.audio.addEventListener('error', () => {
                if (this._playRetry < 4) {
                    this._playRetry += 1;
                    const id = this.current?.id;
                    if (id) {
                        PLAYBACK_CACHE.delete(id);
                    }
                    setTimeout(
                        () => this.loadTrack(this.currentIndex, true, 0, { forceRefresh: true }),
                        200
                    );
                    return;
                }
                this.errorMessage = 'Playback failed — try another track.';
                this.isPlaying = false;
                this.loading = false;
            });

            this.audio.addEventListener('playing', () => {
                this.isPlaying = true;
                this.errorMessage = '';
                this.loading = false;
            });

            this.audio.addEventListener('pause', () => {
                this.isPlaying = false;
            });

            Alpine.store('player').register(this);

            try {
                this.sidebarCollapsed = localStorage.getItem(SIDEBAR_COLLAPSED_KEY) === '1';
            } catch {
                this.sidebarCollapsed = false;
            }

            this.loadLikedIds();
            this.loadUserPlaylists();

            window.addEventListener('bmusic:play-request', (e) => {
                this.playSong(e.detail);
            });

            window.addEventListener('open-create-playlist', () => {
                this.createPlaylistOpen = true;
            });

            this.injectYoutubeApi();
        },

        injectYoutubeApi() {
            if (window.YT?.Player) {
                this._ytReady = true;
                return;
            }
            const prev = window.onYouTubeIframeAPIReady;
            window.onYouTubeIframeAPIReady = () => {
                this._ytReady = true;
                if (typeof prev === 'function') {
                    prev();
                }
            };
            if (!document.getElementById('youtube-iframe-api')) {
                const tag = document.createElement('script');
                tag.id = 'youtube-iframe-api';
                tag.src = 'https://www.youtube.com/iframe_api';
                document.head.appendChild(tag);
            }
        },

        stopYoutube() {
            if (this._ytTimer) {
                clearInterval(this._ytTimer);
                this._ytTimer = null;
            }
            if (this.ytPlayer?.destroy) {
                try {
                    this.ytPlayer.destroy();
                } catch {
                    /* ignore */
                }
            }
            this.ytPlayer = null;
            this.useYoutube = false;
        },

        waitForYoutubeApi() {
            return new Promise((resolve) => {
                if (window.YT?.Player) {
                    resolve();
                    return;
                }
                const tick = setInterval(() => {
                    if (window.YT?.Player) {
                        clearInterval(tick);
                        resolve();
                    }
                }, 40);
                setTimeout(() => {
                    clearInterval(tick);
                    resolve();
                }, 3000);
            });
        },

        startYoutubeProgressTimer() {
            if (this._ytTimer) {
                clearInterval(this._ytTimer);
            }
            this._ytTimer = setInterval(() => {
                if (!this.ytPlayer?.getCurrentTime) {
                    return;
                }
                this.currentTime = this.ytPlayer.getCurrentTime() || 0;
                const d = this.ytPlayer.getDuration?.();
                if (d && !isNaN(d)) {
                    this.duration = d;
                }
            }, 200);
        },

        async playYoutube(videoId, autoplay = true) {
            await this.waitForYoutubeApi();
            this.stopYoutube();
            this.useYoutube = true;
            this.audio.pause();
            this.audio.removeAttribute('src');

            const host = document.getElementById('bm-yt-player-host');
            if (!host || !window.YT?.Player) {
                throw new Error('YouTube player unavailable');
            }
            host.innerHTML = '';

            return new Promise((resolve) => {
                this.ytPlayer = new window.YT.Player(host, {
                    height: '1',
                    width: '1',
                    videoId,
                    playerVars: {
                        autoplay: autoplay ? 1 : 0,
                        controls: 0,
                        disablekb: 1,
                        modestbranding: 1,
                        rel: 0,
                    },
                    events: {
                        onReady: (event) => {
                            try {
                                event.target.setVolume(Math.round(this.volume * 100));
                            } catch {
                                /* ignore */
                            }
                            this.duration = event.target.getDuration() || 0;
                            this.startYoutubeProgressTimer();
                            if (autoplay) {
                                event.target.playVideo();
                            }
                            this.isPlaying = autoplay;
                            this.loading = false;
                            resolve();
                        },
                        onStateChange: (event) => {
                            const YT = window.YT;
                            if (!YT) {
                                return;
                            }
                            if (event.data === YT.PlayerState.PLAYING) {
                                this.isPlaying = true;
                                this.loading = false;
                                this.errorMessage = '';
                            } else if (event.data === YT.PlayerState.PAUSED) {
                                this.isPlaying = false;
                            } else if (event.data === YT.PlayerState.ENDED) {
                                this.onEnded();
                            }
                        },
                        onError: () => {
                            this.errorMessage = 'Playback failed — try another track.';
                            this.loading = false;
                            resolve();
                        },
                    },
                });
            });
        },

        async loadLikedIds() {
            try {
                const res = await fetch('/api/likes', { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.likedIds = data.liked ?? [];
            } catch {
                this.likedIds = [];
            }
        },

        async loadUserPlaylists() {
            try {
                const res = await fetch('/api/playlists', { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.userPlaylists = data.playlists ?? [];
            } catch {
                this.userPlaylists = [];
            }
        },

        isLiked(id) {
            return this.likedIds.includes(id);
        },

        syncLikedState() {
            this.liked = this.current ? this.isLiked(this.current.id) : false;
        },

        formatTime(seconds) {
            if (!seconds || isNaN(seconds) || !isFinite(seconds)) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m}:${s.toString().padStart(2, '0')}`;
        },

        saveRecent(song) {
            if (!song?.id) return;
            const enriched = this.enrichSong(song);
            try {
                let recent = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
                recent = [enriched, ...recent.filter((s) => s.id !== enriched.id)].slice(0, MAX_RECENT);
                localStorage.setItem(RECENT_KEY, JSON.stringify(recent));
                window.dispatchEvent(new CustomEvent('bmusic:recent-updated'));
            } catch {
                /* ignore */
            }

            fetch('/api/music/recent', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    song_id: enriched.id,
                    title: enriched.title || 'Track',
                    artist: enriched.artist || 'Artist',
                    image_url: enriched.image_url || null,
                    duration: enriched.duration || 0,
                }),
            }).catch(() => {});
        },

        playUrlForTrack(track, skip = 0) {
            if (!track?.id) return null;
            const params = new URLSearchParams({
                title: track.title || '',
                artist: track.artist || '',
                skip: String(skip),
            });
            return `/api/music/play/${encodeURIComponent(track.id)}?${params}`;
        },

        prefetchTrack(track) {
            if (!track?.id) return;
            this.prefetchPlayback(track);
            if (PREFETCH_CACHE.has(track.id)) return;
            const params = new URLSearchParams({
                title: track.title || '',
                artist: track.artist || '',
            });
            PREFETCH_CACHE.set(track.id, true);
            fetch(`/api/music/prefetch/${encodeURIComponent(track.id)}?${params}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            }).catch(() => PREFETCH_CACHE.delete(track.id));
        },

        async prefetchPlayback(track) {
            if (!track?.id || PLAYBACK_CACHE.has(track.id)) return;
            const params = new URLSearchParams({
                title: track.title || '',
                artist: track.artist || '',
            });
            try {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), PLAYBACK_FETCH_MS);
                const res = await fetch(
                    `/api/music/playback/${encodeURIComponent(track.id)}?${params}`,
                    {
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    }
                );
                clearTimeout(timer);
                if (res.ok) {
                    const data = await res.json();
                    PLAYBACK_CACHE.set(track.id, data);
                    this.warmAudioFromPlayback(track.id, data);
                }
            } catch {
                /* optional */
            }
        },

        warmAudioFromPlayback(id, playback) {
            if (!playback || AUDIO_PRELOAD.has(id)) return;
            let url = null;
            if (playback.mode === 'direct' && playback.audio_url) {
                url = playback.audio_url;
            } else if (playback.mode === 'audio' && playback.audio_url) {
                url = playback.audio_url;
            }
            if (!url) return;
            const el = new Audio();
            el.preload = 'auto';
            el.src = url;
            AUDIO_PRELOAD.set(id, el);
        },

        preloadNext() {
            const next = this.queue[this.currentIndex + 1];
            if (next) this.prefetchTrack(next);
            this.upNext.forEach((s) => this.prefetchTrack(s));
        },

        playQueueIndex(index) {
            if (index < 0 || index >= this.queue.length) return;
            this.loadTrack(index, true);
        },

        isGenericMeta(song) {
            if (!song) return true;
            const title = String(song.title || '').trim();
            const artist = String(song.artist || '').trim();
            if (!title || GENERIC_TITLE_RE.test(title)) return true;
            if (!artist || GENERIC_ARTIST_RE.test(artist)) return true;
            return false;
        },

        async resolveSongMeta(song) {
            if (!song?.id || !this.isGenericMeta(song)) {
                return song;
            }
            try {
                const res = await fetch(`/api/music/songs/${encodeURIComponent(song.id)}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.song) {
                        return this.enrichSong({ ...data.song, ...song });
                    }
                }
            } catch {
                /* keep card meta */
            }
            return song;
        },

        async playSong(song) {
            if (!song?.id) return;

            this.loading = true;
            this.errorMessage = '';

            this.prefetchTrack(song);

            if (this.isGenericMeta(song)) {
                this.resolveSongMeta(song).then((resolved) => {
                    if (resolved?.id === this.current?.id) {
                        this.queue[this.currentIndex] = this.enrichSong({
                            ...this.queue[this.currentIndex],
                            ...resolved,
                        });
                    }
                });
            }
            const enriched = this.enrichSong(song);
            const existing = this.queue.findIndex((s) => s.id === enriched.id);
            if (existing >= 0) {
                this.currentIndex = existing;
                this.queue[existing] = { ...this.queue[existing], ...enriched };
            } else {
                this.queue.push({ ...enriched });
                this.currentIndex = this.queue.length - 1;
            }

            this.syncLikedState();
            this.saveRecent(this.queue[this.currentIndex]);

            await this.loadTrack(this.currentIndex, true);

            this.fetchSongMetaInBackground(this.queue[this.currentIndex]);
            this.prefetchLyrics(this.queue[this.currentIndex]);
            this.prefetchArtistInfo(this.queue[this.currentIndex]);
            this.preloadNext();
        },

        async fetchSongMetaInBackground(song) {
            if (!song?.id) return;
            try {
                const res = await fetch(`/api/music/songs/${encodeURIComponent(song.id)}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.song && this.queue[this.currentIndex]?.id === song.id) {
                        this.queue[this.currentIndex] = this.enrichSong({
                            ...this.queue[this.currentIndex],
                            ...data.song,
                        });
                    }
                }
            } catch {
                /* optional */
            }
        },

        playQueue(tracks, startIndex = 0) {
            if (!tracks?.length) return;
            this.queue = tracks.map((t) => this.enrichSong(t));
            this.currentIndex = Math.min(startIndex, tracks.length - 1);
            this.playSong(this.queue[this.currentIndex]);
        },

        lyricsCacheKey(song) {
            if (!song) return '';
            if (song.id) return String(song.id);
            return `${(song.title || '').toLowerCase()}|${(song.artist || '').toLowerCase()}`;
        },

        getLyricsCache(song) {
            const key = this.lyricsCacheKey(song);
            if (!key) return undefined;
            if (LYRICS_MEMORY.has(key)) {
                return LYRICS_MEMORY.get(key);
            }
            try {
                const store = JSON.parse(localStorage.getItem(LYRICS_CACHE_KEY) || '{}');
                if (Object.prototype.hasOwnProperty.call(store, key)) {
                    const val = store[key];
                    LYRICS_MEMORY.set(key, val);
                    return val;
                }
            } catch {
                /* ignore */
            }
            return undefined;
        },

        setLyricsCache(song, lyricsOrNull) {
            const key = this.lyricsCacheKey(song);
            if (!key) return;
            LYRICS_MEMORY.set(key, lyricsOrNull);
            try {
                const store = JSON.parse(localStorage.getItem(LYRICS_CACHE_KEY) || '{}');
                store[key] = lyricsOrNull;
                const keys = Object.keys(store);
                if (keys.length > 120) {
                    keys.slice(0, keys.length - 120).forEach((k) => delete store[k]);
                }
                localStorage.setItem(LYRICS_CACHE_KEY, JSON.stringify(store));
            } catch {
                /* ignore */
            }
        },

        lyricsUnavailableText(song) {
            return `Lyrics are not available for "${song?.title || 'this track'}".`;
        },

        applyLyricsForSong(song) {
            if (!song) return;
            const cached = this.getLyricsCache(song);
            if (cached !== undefined) {
                this.lyricsLoading = false;
                this.lyricsText = cached === null ? this.lyricsUnavailableText(song) : cached;
                return;
            }
            this.lyricsLoading = true;
            this.lyricsText = '';
        },

        prefetchLyrics(song) {
            if (!song?.title || this.getLyricsCache(song) !== undefined) return;
            this.fetchLyrics(song, { silent: true });
        },

        getArtistInfoCache(name) {
            if (!name) return undefined;
            const key = name.toLowerCase();
            try {
                const store = JSON.parse(localStorage.getItem(ARTIST_INFO_CACHE_KEY) || '{}');
                if (Object.prototype.hasOwnProperty.call(store, key)) {
                    return store[key];
                }
            } catch {
                /* ignore */
            }
            return undefined;
        },

        setArtistInfoCache(name, data) {
            if (!name) return;
            const key = name.toLowerCase();
            try {
                const store = JSON.parse(localStorage.getItem(ARTIST_INFO_CACHE_KEY) || '{}');
                store[key] = data;
                localStorage.setItem(ARTIST_INFO_CACHE_KEY, JSON.stringify(store));
            } catch {
                /* ignore */
            }
        },

        applyArtistInfoForSong(song) {
            if (!song?.artist) {
                this.artistInfo = null;
                this.artistInfoLoading = false;
                return;
            }
            const cached = this.getArtistInfoCache(song.artist);
            if (cached) {
                this.artistInfo = cached;
                this.artistInfoLoading = false;
                return;
            }
            this.artistInfo = null;
            this.artistInfoLoading = true;
        },

        prefetchArtistInfo(song) {
            if (!song?.artist || this.getArtistInfoCache(song.artist)) return;
            this.fetchArtistInfo(song, { silent: true });
        },

        async fetchArtistInfo(song, options = {}) {
            const { silent = false } = options;
            if (!song?.artist) return;

            const cached = this.getArtistInfoCache(song.artist);
            if (cached) {
                if (!silent && this.current?.id === song.id) {
                    this.artistInfo = cached;
                    this.artistInfoLoading = false;
                }
                return;
            }

            if (!silent && this.current?.id === song.id) {
                this.artistInfoLoading = true;
            }

            try {
                const params = new URLSearchParams({ name: song.artist });
                const res = await fetch(`/api/artist/info?${params}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;

                const data = await res.json();
                const artist = data.artist || {
                    name: song.artist,
                    bio: '',
                    image: this.artistAvatarUrl(song.artist),
                };
                this.setArtistInfoCache(song.artist, artist);

                if (this.current?.id === song.id) {
                    this.artistInfo = artist;
                    this.artistInfoLoading = false;
                }
            } catch {
                if (this.current?.id === song.id) {
                    this.artistInfo = {
                        name: song.artist,
                        bio: '',
                        image: this.artistAvatarUrl(song.artist),
                    };
                    this.artistInfoLoading = false;
                }
            }
        },

        toggleExpanded() {
            if (!this.current) return;
            if (this.playerExpanded) {
                this.closeExpanded();
                return;
            }
            this.playerExpanded = true;
            document.body.style.overflow = 'hidden';
            this.applyLyricsForSong(this.current);
            this.applyArtistInfoForSong(this.current);
            this.fetchSongMetaInBackground(this.current);
            if (this.getLyricsCache(this.current) === undefined) {
                this.fetchLyrics(this.current);
            }
            if (!this.getArtistInfoCache(this.current.artist)) {
                this.fetchArtistInfo(this.current);
            }
        },

        openExpanded() {
            if (!this.current) return;
            this.playerExpanded = true;
            document.body.style.overflow = 'hidden';
            this.applyLyricsForSong(this.current);
            this.applyArtistInfoForSong(this.current);
            if (this.getLyricsCache(this.current) === undefined) {
                this.fetchLyrics(this.current);
            }
            if (!this.getArtistInfoCache(this.current.artist)) {
                this.fetchArtistInfo(this.current);
            }
        },

        closeExpanded() {
            this.playerExpanded = false;
            document.body.style.overflow = '';
        },

        async fetchLyrics(song, options = {}) {
            const { silent = false } = options;
            if (!song?.title) return;

            const songKey = this.lyricsCacheKey(song);
            const cached = this.getLyricsCache(song);
            if (cached !== undefined) {
                if (!silent && this.lyricsCacheKey(this.current) === songKey) {
                    this.applyLyricsForSong(song);
                }
                return;
            }

            if (this._lyricsAbort) {
                this._lyricsAbort.abort();
            }
            this._lyricsAbort = new AbortController();
            this._lyricsSongKey = songKey;
            const { signal } = this._lyricsAbort;

            if (!silent && this.lyricsCacheKey(this.current) === songKey) {
                this.lyricsLoading = true;
                this.lyricsText = '';
            }

            const timeout = setTimeout(() => this._lyricsAbort?.abort(), LYRICS_FETCH_MS);

            try {
                const params = new URLSearchParams({
                    title: song.title,
                    artist: song.artist || '',
                });
                const res = await fetch(`/api/music/lyrics?${params}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal,
                });

                if (!res.ok || this._lyricsSongKey !== songKey) {
                    return;
                }

                const data = await res.json();
                const text = data.lyrics && String(data.lyrics).trim() ? String(data.lyrics).trim() : null;
                this.setLyricsCache(song, text);

                if (this.lyricsCacheKey(this.current) === songKey) {
                    this.lyricsLoading = false;
                    this.lyricsText = text ?? this.lyricsUnavailableText(song);
                }
            } catch (err) {
                if (err?.name === 'AbortError') {
                    return;
                }
                if (this._lyricsSongKey === songKey) {
                    this.setLyricsCache(song, null);
                    if (this.lyricsCacheKey(this.current) === songKey) {
                        this.lyricsLoading = false;
                        this.lyricsText = this.lyricsUnavailableText(song);
                    }
                }
            } finally {
                clearTimeout(timeout);
            }
        },

        async loadTrack(index, autoplay = true, skip = 0, opts = {}) {
            const track = this.queue[index];
            if (!track) return;

            this.loading = true;
            this.errorMessage = '';
            if (skip === 0) {
                this.currentTime = 0;
                this._playRetry = 0;
                this.stopYoutube();
            }

            const forceRefresh = !!opts.forceRefresh;
            let playback = !forceRefresh && skip === 0 ? PLAYBACK_CACHE.get(track.id) : null;
            if (skip === 0 && (!playback || forceRefresh)) {
                try {
                    const params = new URLSearchParams({
                        title: track.title || '',
                        artist: track.artist || '',
                    });
                    if (forceRefresh) {
                        params.set('force_refresh', '1');
                    }
                    const controller = new AbortController();
                    const timeout = setTimeout(() => controller.abort(), PLAYBACK_FETCH_MS);
                    const res = await fetch(
                        `/api/music/playback/${encodeURIComponent(track.id)}?${params}`,
                        {
                            credentials: 'same-origin',
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            signal: controller.signal,
                        }
                    );
                    clearTimeout(timeout);
                    if (res.ok) {
                        playback = await res.json();
                        if ((playback.mode === 'direct' && playback.audio_url) || playback.youtube_id) {
                            PLAYBACK_CACHE.set(track.id, playback);
                        }
                    }
                } catch {
                    /* fall through to audio */
                }
            }

            if (playback?.song) {
                this.queue[index] = { ...track, ...playback.song };
            }

            if (playback?.mode === 'youtube' && playback.youtube_id) {
                this.currentIndex = index;
                this.syncLikedState();
                this.applyLyricsForSong(this.queue[index]);
                this.prefetchLyrics(this.queue[index]);
                this.prefetchArtistInfo(this.queue[index]);
                await this.playYoutube(playback.youtube_id, autoplay);
                return;
            }

            this.useYoutube = false;

            if (playback?.mode === 'direct' && playback.audio_url) {
                this.audio.pause();
                this.audio.removeAttribute('crossorigin');
                this.audio.src = playback.audio_url;
                this.currentIndex = index;
                this.syncLikedState();
                this.applyLyricsForSong(this.queue[index]);
                this.prefetchLyrics(this.queue[index]);
                this.prefetchArtistInfo(this.queue[index]);

                await this.waitForAudioReady();
                if (autoplay) {
                    try {
                        await this.audio.play();
                        this.errorMessage = '';
                    } catch {
                        this.errorMessage = 'Press play to start.';
                    }
                }
                this.loading = false;
                return;
            }

            const url = this.playUrlForTrack(track, skip);
            if (!url) {
                this.loading = false;
                this.errorMessage = 'Could not load audio.';
                return;
            }

            this.audio.pause();
            this.audio.removeAttribute('crossorigin');
            this.audio.src = `${url}${url.includes('?') ? '&' : '?'}_=${Date.now()}`;
            this.currentIndex = index;
            this.syncLikedState();
            this.applyLyricsForSong(track);
            this.prefetchLyrics(track);
            this.prefetchArtistInfo(track);

            await this.waitForAudioReady();

            if (autoplay) {
                try {
                    await this.audio.play();
                    this.errorMessage = '';
                } catch {
                    this.errorMessage = 'Press play to start.';
                }
            }

            this.loading = false;
        },

        waitForAudioReady() {
            return new Promise((resolve) => {
                const done = () => {
                    this.audio.removeEventListener('canplay', onReady);
                    this.audio.removeEventListener('loadedmetadata', onReady);
                    resolve();
                };
                const onReady = () => done();
                if (this.audio.readyState >= 2) {
                    resolve();
                    return;
                }
                this.audio.addEventListener('canplay', onReady, { once: true });
                this.audio.addEventListener('loadedmetadata', onReady, { once: true });
                setTimeout(done, LOAD_TIMEOUT_MS);
            });
        },

        togglePlay() {
            if (!this.current) {
                this.errorMessage = 'Choose a song to play.';
                return;
            }
            if (this.useYoutube && this.ytPlayer) {
                const YT = window.YT;
                const state = this.ytPlayer.getPlayerState?.();
                if (state === YT?.PlayerState?.PLAYING) {
                    this.ytPlayer.pauseVideo();
                } else {
                    this.ytPlayer.playVideo();
                }
                return;
            }
            if (this.isPlaying) {
                this.audio.pause();
            } else if (!this.audio.src) {
                this.loadTrack(this.currentIndex, true);
            } else {
                this.audio.play().catch(() => this.loadTrack(this.currentIndex, true));
            }
        },

        prev() {
            if (!this.queue.length) return;
            if (this.useYoutube && this.ytPlayer?.getCurrentTime && this.ytPlayer.getCurrentTime() > 3) {
                this.ytPlayer.seekTo(0, true);
                return;
            }
            if (this.audio.currentTime > 3) {
                this.audio.currentTime = 0;
                return;
            }
            const idx = this.currentIndex > 0 ? this.currentIndex - 1 : this.queue.length - 1;
            this.loadTrack(idx, true);
        },

        next() {
            if (!this.queue.length) return;
            let idx;
            if (this.shuffle) {
                idx = Math.floor(Math.random() * this.queue.length);
            } else {
                idx = this.currentIndex < this.queue.length - 1 ? this.currentIndex + 1 : 0;
            }
            this.loadTrack(idx, true);
        },

        onEnded() {
            if (this.repeat === 'one') {
                if (this.useYoutube && this.ytPlayer?.seekTo) {
                    this.ytPlayer.seekTo(0, true);
                    this.ytPlayer.playVideo();
                } else {
                    this.audio.currentTime = 0;
                    this.audio.play();
                }
                return;
            }
            if (this.repeat === 'all' || this.currentIndex < this.queue.length - 1) {
                this.next();
            }
        },

        seek(e) {
            if (!this.duration) return;
            const rect = e.currentTarget.getBoundingClientRect();
            const pct = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            const target = pct * this.duration;
            if (this.useYoutube && this.ytPlayer?.seekTo) {
                this.ytPlayer.seekTo(target, true);
                this.currentTime = target;
                return;
            }
            this.audio.currentTime = target;
        },

        setVolume(e) {
            this.volume = parseFloat(e.target.value);
            this.audio.volume = this.volume;
            if (this.ytPlayer?.setVolume) {
                this.ytPlayer.setVolume(Math.round(this.volume * 100));
            }
        },

        toggleRepeat() {
            const modes = ['off', 'all', 'one'];
            this.repeat = modes[(modes.indexOf(this.repeat) + 1) % modes.length];
        },

        toggleShuffle() {
            this.shuffle = !this.shuffle;
        },

        async toggleLike() {
            if (!this.current) return;
            const body = {
                song_id: this.current.id,
                title: this.current.title,
                artist: this.current.artist,
                album: this.current.album,
                duration: this.current.duration,
                image_url: this.artworkUrl(this.current),
            };
            try {
                const res = await fetch('/api/likes/toggle', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify(body),
                });
                const data = await res.json();
                this.liked = data.liked;
                if (data.liked) {
                    if (!this.likedIds.includes(this.current.id)) {
                        this.likedIds.push(this.current.id);
                    }
                } else {
                    this.likedIds = this.likedIds.filter((id) => id !== this.current.id);
                }
            } catch {
                this.liked = !this.liked;
            }
        },

        openAddToPlaylist() {
            this.loadUserPlaylists();
            this.addToPlaylistOpen = true;
        },

        async addCurrentToPlaylist(playlistId) {
            if (!this.current) return;
            const body = {
                song_id: this.current.id,
                title: this.current.title,
                artist: this.current.artist,
                album: this.current.album,
                duration: this.current.duration,
                image_url: this.artworkUrl(this.current),
            };
            try {
                await fetch(`/playlists/${playlistId}/songs`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify(body),
                });
                this.addToPlaylistOpen = false;
            } catch (e) {
                console.error(e);
            }
        },

        async submitCreatePlaylist() {
            if (!this.newPlaylistName.trim()) return;
            this.creatingPlaylist = true;
            try {
                const res = await fetch('/playlists', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify({
                        name: this.newPlaylistName,
                        description: this.newPlaylistDesc,
                    }),
                });
                const data = await res.json();
                if (data.playlist) {
                    window.location.href = `/playlists/${data.playlist.id}`;
                }
            } catch (e) {
                console.error(e);
            }
            this.creatingPlaylist = false;
        },

        progressPct() {
            if (!this.duration) return 0;
            return Math.min(100, (this.currentTime / this.duration) * 100);
        },
    };
}
