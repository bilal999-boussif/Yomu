@php
    $admin = auth()->user();
@endphp

<aside id="admin-sidebar" class="yomu-admin-sidebar">
    <div class="yomu-admin-sidebar-brand">
        <p class="text-xs font-semibold uppercase tracking-widest text-violet-400/80">Administration</p>
        <p class="mt-1 truncate text-sm font-medium text-white">{{ $admin->name }}</p>
        <p class="yomu-admin-sidebar-email">{{ $admin->email }}</p>
    </div>

    <nav class="yomu-admin-sidebar-nav" aria-label="Admin menu">
        <a href="{{ route('admin.dashboard') }}" class="yomu-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
            <i class="fa-solid fa-gauge-high w-5 text-center"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.users.index') }}" class="yomu-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-users w-5 text-center"></i>
            <span>Users</span>
        </a>
        <a href="{{ route('admin.manga.index') }}" class="yomu-nav-link {{ request()->routeIs('admin.manga.*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-book w-5 text-center"></i>
            <span>Manga</span>
        </a>
        <a href="{{ route('admin.anime.index') }}" class="yomu-nav-link {{ request()->routeIs('admin.anime.*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-tv w-5 text-center"></i>
            <span>Anime</span>
        </a>
        <a href="{{ route('admin.statistics.index') }}" class="yomu-nav-link {{ request()->routeIs('admin.statistics.*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-chart-line w-5 text-center"></i>
            <span>Statistics</span>
        </a>
        <a href="{{ route('admin.feedback') }}" class="yomu-nav-link {{ request()->routeIs('admin.feedback*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-comment-dots w-5 text-center"></i>
            <span>Feedback</span>
        </a>
        <a href="{{ route('admin.settings.index') }}" class="yomu-nav-link {{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}">
            <i class="fa-solid fa-gear w-5 text-center"></i>
            <span>Settings</span>
        </a>
    </nav>

    <div class="yomu-admin-sidebar-footer">
        <a href="{{ route('home') }}" class="yomu-nav-link mb-1">
            <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center"></i>
            <span>View site</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="yomu-nav-link yomu-nav-link--logout">
                <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
