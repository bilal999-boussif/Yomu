<header class="yomu-nav sticky top-0 z-50 border-b border-white/5 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-4 md:px-8">
        <a href="<?php echo e(route('home')); ?>" class="yomu-logo shrink-0 text-xl font-extrabold tracking-tight flex items-center gap-0" data-loader-label="Loading home…">
            <img src="<?php echo e(asset('images/icone.png')); ?>" alt="Yomu" class="inline-block w-11 h-11 align-middle" />
            <span>Yomu</span>
        </a>

        <form action="<?php echo e(route('search')); ?>" method="get" class="yomu-search hidden flex-1 md:flex" data-loader-label="Searching…">
            <i class="fa-solid fa-magnifying-glass text-slate-500"></i>
            <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search manga or anime…" class="yomu-search-input" />
            <select name="type" class="yomu-search-type">
                <option value="manga" <?php if(request('type', 'manga') === 'manga'): echo 'selected'; endif; ?>>Manga</option>
                <option value="anime" <?php if(request('type') === 'anime'): echo 'selected'; endif; ?>>Anime</option>
            </select>
        </form>

        <nav class="ml-auto flex items-center gap-1 text-sm font-medium md:gap-2">
            <?php if(auth()->user()?->isAdmin()): ?>
                <a href="<?php echo e(route('admin.dashboard')); ?>" class="yomu-nav-link yomu-nav-link--admin">
                    <i class="fa-solid fa-shield-halved mr-1 text-xs"></i>Admin Panel
                </a>
            <?php endif; ?>
            <a href="<?php echo e(route('home')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('home') ? 'is-active' : ''); ?>" data-loader-label="Loading home…">Home</a>
            <a href="<?php echo e(route('anime.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('anime.*') ? 'is-active' : ''); ?>" data-loader-label="Loading anime…">Anime</a>
            <a href="<?php echo e(route('favorites')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('favorites') ? 'is-active' : ''); ?>" data-loader-label="Loading favorites…">Favorites</a>
            <a href="<?php echo e(route('profile.show')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('profile.*') ? 'is-active' : ''); ?>" data-loader-label="Loading profile…">Profile</a>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="inline" data-loader-label="Signing out…">
                <?php echo csrf_field(); ?>
                <button type="submit" class="yomu-nav-link">Logout</button>
            </form>
        </nav>
    </div>

    <form action="<?php echo e(route('search')); ?>" method="get" class="yomu-search mx-4 mb-3 flex md:hidden" data-loader-label="Searching…">
        <i class="fa-solid fa-magnifying-glass text-slate-500"></i>
        <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search…" class="yomu-search-input" />
        <input type="hidden" name="type" value="<?php echo e(request('type', 'manga')); ?>" />
    </form>
</header>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/partials/nav.blade.php ENDPATH**/ ?>