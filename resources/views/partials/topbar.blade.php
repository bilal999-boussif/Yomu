@php
    use App\Support\Avatar;
    $user = auth()->user();
    $avatarUrl = Avatar::url($user, 128);
@endphp

<header class="mb-8 space-y-6">
    <div class="flex items-start justify-end gap-4">
        <div class="relative shrink-0" x-data="{ profileOpen: false }" @click.outside="profileOpen = false">
            <button
                type="button"
                @click="profileOpen = !profileOpen"
                class="flex items-center gap-2 rounded-full p-1 pr-2 transition hover:opacity-90"
                style="background:#282828;"
            >
                <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover" />
                <i class="fa-solid fa-chevron-down hidden text-xs sm:inline" style="color:#b3b3b3;" :class="profileOpen && 'rotate-180'"></i>
            </button>

            <div
                x-show="profileOpen"
                x-transition
                class="bm-dropdown absolute right-0 top-full z-50 mt-2 w-52 overflow-hidden rounded-xl shadow-2xl"
            >
                <div class="flex items-center gap-3 border-b border-[#404040] px-4 py-3">
                    <img src="{{ $avatarUrl }}" alt="" class="h-10 w-10 rounded-full object-cover" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                        <p class="truncate text-xs" style="color:#b3b3b3;">{{ $user->email }}</p>
                    </div>
                </div>
                <nav class="p-1.5">
                    <a href="{{ route('profile.show') }}" class="bm-dropdown-item">
                        <i class="fa-regular fa-user w-4 text-center"></i> Profile
                    </a>
                    <a href="{{ route('settings') }}" class="bm-dropdown-item">
                        <i class="fa-solid fa-gear w-4 text-center"></i> Settings
                    </a>
                </nav>
                <div class="border-t border-[#404040] p-1.5">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="bm-dropdown-item w-full" style="color:#B50938;">
                            <i class="fa-solid fa-right-from-bracket w-4 text-center"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if (request()->routeIs('dashboard', 'search'))
        @include('partials.search-bar')
    @endif
</header>
