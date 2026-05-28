<div
    x-show="createPlaylistOpen"
    x-transition
    class="fixed inset-0 z-[70] flex items-center justify-center p-4"
    style="background:rgba(0,0,0,0.85);"
    style="display: none;"
    @keydown.escape.window="createPlaylistOpen = false"
>
    <div @click.outside="createPlaylistOpen = false" class="w-full max-w-md rounded-2xl p-6 shadow-2xl" style="background:#282828;border:1px solid #404040;">
        <h2 class="text-xl font-bold">Create playlist</h2>
        <p class="mt-1 text-sm text-white/50">Give your playlist a name</p>
        <form @submit.prevent="submitCreatePlaylist()" class="mt-5 space-y-4">
            <input
                type="text"
                x-model="newPlaylistName"
                placeholder="My playlist"
                class="bmusic-input"
                required
                maxlength="120"
            />
            <textarea
                x-model="newPlaylistDesc"
                placeholder="Description (optional)"
                class="bmusic-input min-h-[80px] resize-none"
                maxlength="500"
            ></textarea>
            <div class="flex justify-end gap-3">
                <button type="button" @click="createPlaylistOpen = false" class="bmusic-btn-ghost">Cancel</button>
                <button type="submit" class="bmusic-btn-primary" :disabled="creatingPlaylist">
                    <span x-show="!creatingPlaylist">Create</span>
                    <span x-show="creatingPlaylist">Creating…</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div
    x-show="addToPlaylistOpen"
    x-transition
    class="fixed inset-0 z-[70] flex items-center justify-center p-4"
    style="background:rgba(0,0,0,0.85);"
    style="display: none;"
>
    <div @click.outside="addToPlaylistOpen = false" class="w-full max-w-sm rounded-2xl border border-white/10 bg-[#0f2344] p-6 shadow-2xl">
        <h2 class="text-lg font-bold">Add to playlist</h2>
        <ul class="bmusic-scrollbar mt-4 max-h-60 space-y-1 overflow-y-auto">
            <template x-for="pl in userPlaylists" :key="pl.id">
                <li>
                    <button @click="addCurrentToPlaylist(pl.id)" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm hover:bg-white/5">
                        <i class="fa-solid fa-music text-raspberry"></i>
                        <span x-text="pl.name"></span>
                    </button>
                </li>
            </template>
            <template x-if="!userPlaylists.length">
                <li class="py-4 text-center text-sm text-white/45">No playlists yet. Create one first.</li>
            </template>
        </ul>
        <button @click="addToPlaylistOpen = false; createPlaylistOpen = true" class="mt-4 w-full text-sm text-raspberry hover:underline">+ New playlist</button>
    </div>
</div>
