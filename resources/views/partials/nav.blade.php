<header class="yomu-nav sticky top-0 z-50 border-b border-white/5 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-4 md:px-8">
        <a href="{{ route('home') }}" class="yomu-logo shrink-0 text-xl font-extrabold tracking-tight flex items-center gap-0" data-loader-label="Loading home…">
            <img src="{{ asset('images/icone.png') }}" alt="Yomu" class="inline-block w-11 h-11 align-middle" />
            <span>Yomu</span>
        </a>

        <form action="{{ route('search') }}" method="get" class="yomu-search hidden flex-1 md:flex" data-loader-label="Searching…">
            <i class="fa-solid fa-magnifying-glass text-slate-500"></i>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search manga or anime…" class="yomu-search-input" />
            <select name="type" class="yomu-search-type">
                <option value="manga" @selected(request('type', 'manga') === 'manga')>Manga</option>
                <option value="anime" @selected(request('type') === 'anime')>Anime</option>
            </select>
        </form>

        <nav class="ml-auto flex items-center gap-1 text-sm font-medium md:gap-2">
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="yomu-nav-link yomu-nav-link--admin">
                    <i class="fa-solid fa-shield-halved mr-1 text-xs"></i>Admin Panel
                </a>
            @endif
            <a href="{{ route('home') }}" class="yomu-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" data-loader-label="Loading home…">Home</a>
            <a href="{{ route('anime.index') }}" class="yomu-nav-link {{ request()->routeIs('anime.*') ? 'is-active' : '' }}" data-loader-label="Loading anime…">Anime</a>
            <a href="{{ route('favorites') }}" class="yomu-nav-link {{ request()->routeIs('favorites') ? 'is-active' : '' }}" data-loader-label="Loading favorites…">Favorites</a>
            <a href="{{ route('profile.show') }}" class="yomu-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}" data-loader-label="Loading profile…">Profile</a>
            <form method="POST" action="{{ route('logout') }}" class="inline" data-loader-label="Signing out…">
                @csrf
                <button type="submit" class="yomu-nav-link">Logout</button>
            </form>
        </nav>
    </div>

    <form action="{{ route('search') }}" method="get" class="yomu-search mx-4 mb-3 flex md:hidden" data-loader-label="Searching…">
        <i class="fa-solid fa-magnifying-glass text-slate-500"></i>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search…" class="yomu-search-input" />
        <input type="hidden" name="type" value="{{ request('type', 'manga') }}" />
    </form>
</header>
