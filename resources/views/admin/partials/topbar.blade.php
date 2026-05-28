@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
@endphp

<header class="admin-topbar">
    <div class="admin-topbar-inner admin-topbar-inner--minimal">
        <button type="button" class="admin-icon-btn admin-mobile-menu-btn lg:hidden" data-admin-mobile-toggle aria-label="Open menu">
            <i class="fa-solid fa-bars"></i>
        </button>
        <p class="hidden text-sm text-slate-400 sm:block">Yomu Administration</p>
        <div class="admin-profile-menu ml-auto" data-admin-profile>
            <button type="button" class="admin-profile-trigger" data-admin-profile-toggle aria-expanded="false" aria-haspopup="true">
                <span class="admin-avatar admin-avatar--sm">{{ $initials }}</span>
                <span class="admin-profile-name">{{ $user->name }}</span>
                <i class="fa-solid fa-chevron-down admin-profile-chevron"></i>
            </button>
            <div class="admin-profile-dropdown" data-admin-profile-dropdown role="menu" hidden>
                <form method="POST" action="{{ route('logout') }}" role="none">
                    @csrf
                    <button type="submit" class="admin-profile-dropdown-item admin-profile-dropdown-item--danger" role="menuitem">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>



