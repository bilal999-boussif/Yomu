@php
    $navItems = [
        ['label' => 'Home', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard'), 'icon' => 'fa-house'],
        ['label' => 'Explore', 'route' => 'explore', 'active' => request()->routeIs('explore'), 'icon' => 'fa-compass'],
        ['label' => 'Radio', 'route' => 'radio', 'active' => request()->routeIs('radio'), 'icon' => 'fa-tower-broadcast'],
        ['label' => 'Your Library', 'route' => 'library', 'active' => request()->routeIs('library'), 'icon' => 'fa-book'],
        ['label' => 'Settings', 'route' => 'settings', 'active' => request()->routeIs('settings'), 'icon' => 'fa-gear'],
    ];
    use App\Support\Avatar;
    $user = auth()->user();
    $avatarUrl = Avatar::url($user, 64);
@endphp

<div
    x-show="sidebarOpen"
    x-transition.opacity
    class="fixed inset-0 z-40 bg-black/80 lg:hidden"
    @click="sidebarOpen = false"
    style="display:none;"
></div>

<aside
    class="bm-sidebar"
    :class="sidebarOpen ? 'bm-sidebar-open' : ''"
>
    <div class="bm-sidebar-brand">
        <a href="{{ route('dashboard') }}" class="bm-sidebar-logo" title="BMusic">
            <span class="bm-logo-full">B<span class="text-raspberry">Music</span></span>
            <span class="bm-logo-icon">B</span>
        </a>
        <div class="bm-sidebar-brand-actions">
            <button type="button" @click="sidebarOpen = false" class="bm-sidebar-icon-btn lg:hidden" aria-label="Close menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <button
                type="button"
                @click="toggleSidebarCollapsed()"
                class="bm-sidebar-icon-btn hidden lg:flex"
                :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                aria-label="Toggle sidebar"
            >
                <i class="fa-solid" :class="sidebarCollapsed ? 'fa-angles-right' : 'fa-angles-left'"></i>
            </button>
        </div>
    </div>

    <nav class="bm-sidebar-nav">
        @foreach ($navItems as $item)
            <a
                href="{{ route($item['route']) }}"
                class="bm-nav-link {{ $item['active'] ? 'active' : '' }}"
                title="{{ $item['label'] }}"
            >
                <i class="fa-solid {{ $item['icon'] }} bm-nav-icon"></i>
                <span class="bm-nav-label">{{ $item['label'] }}</span>
            </a>
        @endforeach

        <button type="button" @click="createPlaylistOpen = true" class="bm-nav-link mt-3 w-full" title="Create Playlist">
            <i class="fa-solid fa-plus bm-nav-icon"></i>
            <span class="bm-nav-label">Create Playlist</span>
        </button>

        <div class="bm-sidebar-playlists mt-6">
            <button
                type="button"
                @click="playlistsOpen = !playlistsOpen"
                class="bm-sidebar-section-btn"
            >
                <span class="bm-nav-label">Your Playlists</span>
                <i class="fa-solid fa-chevron-down text-[10px] transition" :class="playlistsOpen && 'rotate-180'"></i>
            </button>
            <ul x-show="playlistsOpen" class="mt-1 space-y-0.5">
                @forelse ($playlists ?? [] as $playlist)
                    <li>
                        <a
                            href="{{ route('playlists.show', $playlist) }}"
                            class="bm-nav-link text-sm {{ request()->routeIs('playlists.show') && request()->route('playlist')?->id === $playlist->id ? 'active' : '' }}"
                            title="{{ $playlist->name }}"
                        >
                            <i class="fa-solid fa-music bm-nav-icon text-sm"></i>
                            <span class="bm-nav-label truncate">{{ $playlist->name }}</span>
                        </a>
                    </li>
                @empty
                    <li class="bm-nav-label px-3 py-2 text-xs text-white/40">No playlists yet</li>
                @endforelse
            </ul>
        </div>
    </nav>

    <div class="bm-sidebar-footer">
        <a href="{{ route('profile.show') }}" class="bm-nav-link" title="Profile">
            <img src="{{ $avatarUrl }}" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover" />
            <div class="bm-nav-label min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                <p class="truncate text-xs text-white/50">Profile</p>
            </div>
        </a>
    </div>
</aside>

<button
    type="button"
    @click="sidebarOpen = true"
    class="bm-mobile-menu-btn fixed left-4 top-4 z-30 lg:hidden"
    aria-label="Open menu"
>
    <i class="fa-solid fa-bars"></i>
</button>
