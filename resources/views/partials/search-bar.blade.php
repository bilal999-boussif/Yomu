<div class="relative" x-data="searchBar()" x-init="init()" @click.outside="open = false">
    <div class="relative">
        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2" style="color:#b3b3b3;"></i>
        <input
            type="search"
            x-model="query"
            @input="onInput()"
            @keydown="onEnter($event)"
            @focus="open = query.length >= 2 || history.length > 0"
            placeholder="What do you want to listen to? (press Enter)"
            class="bm-input"
            autocomplete="off"
        />
    </div>

    <div
        x-show="open"
        x-transition
        class="bm-scrollbar absolute left-0 right-0 top-full z-30 mt-2 max-h-80 overflow-y-auto rounded-xl shadow-2xl"
        style="background-color:#282828;border:1px solid #404040;"
    >
        <template x-if="loading">
            <div class="space-y-2 p-3">
                <div class="flex items-center justify-center gap-2 py-2 text-sm" style="color:#b3b3b3;">
                    <i class="fa-solid fa-spinner fa-spin" style="color:#B50938;"></i>
                    <span>Loading…</span>
                </div>
                <div class="skeleton h-10 w-full"></div>
                <div class="skeleton h-10 w-full"></div>
            </div>
        </template>

        <template x-if="!loading && query.length < 2 && history.length">
            <div class="p-2">
                <p class="px-3 py-2 text-xs font-bold uppercase" style="color:#727272;">Recent</p>
                <template x-for="term in history" :key="term">
                    <button type="button" @click="selectHistory(term)" class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-sm hover:bg-[#3e3e3e]">
                        <i class="fa-solid fa-clock" style="color:#727272;"></i>
                        <span x-text="term"></span>
                    </button>
                </template>
            </div>
        </template>

        <template x-if="!loading && results.length && query.length >= 2">
            <div class="p-2">
                <p class="px-3 py-2 text-xs font-bold uppercase" style="color:#727272;">Quick results · Enter for all</p>
                <template x-for="item in results.slice(0, 6)" :key="item.id + item.type">
                    <button type="button" @click="selectItem(item)" class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left hover:bg-[#3e3e3e]">
                        <img
                            :src="item.image_url || ('https://ui-avatars.com/api/?name=' + encodeURIComponent(item.title || 'BM') + '&background=0A0A0A&color=B50938&size=128')"
                            class="h-10 w-10 shrink-0 rounded object-cover"
                            style="background:#181818;"
                            alt=""
                            referrerpolicy="no-referrer"
                            x-on:error="$event.target.src = 'https://ui-avatars.com/api/?name=BMusic&background=0A0A0A&color=B50938&size=128'"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium" x-text="item.title"></p>
                            <p class="truncate text-xs" style="color:#b3b3b3;" x-text="item.subtitle"></p>
                        </div>
                    </button>
                </template>
            </div>
        </template>

        <template x-if="!loading && query.length >= 2 && !results.length">
            <p class="p-4 text-center text-sm" style="color:#b3b3b3;">Press <kbd class="rounded px-1.5 py-0.5" style="background:#181818;">Enter</kbd> to search</p>
        </template>
    </div>
</div>
