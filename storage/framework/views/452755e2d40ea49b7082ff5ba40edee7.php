<header class="yomu-nav sticky top-0 z-50 border-b border-white/5 backdrop-blur-xl">
    <div class="mx-auto flex max-w-[1600px] items-center gap-4 px-4 py-4 md:px-8">
        <button
            type="button"
            class="yomu-btn-icon md:hidden"
            data-admin-mobile-toggle
            aria-controls="admin-sidebar"
            aria-expanded="false"
            aria-label="Toggle admin menu"
        >
            <i class="fa-solid fa-bars"></i>
        </button>

        <a href="<?php echo e(route('admin.dashboard')); ?>" class="yomu-logo shrink-0 text-xl font-extrabold tracking-tight flex items-center gap-0">
            <img src="<?php echo e(asset('images/icone.png')); ?>" alt="Yomu" class="inline-block w-11 h-11 align-middle" />
            <span class="leading-tight">Yomu <span class="yomu-admin-badge">Admin</span></span>
        </a>

        <nav class="ml-auto flex items-center gap-1 text-sm font-medium md:gap-2">
            <a href="<?php echo e(route('home')); ?>" class="yomu-nav-link hidden sm:inline-flex">
                <i class="fa-solid fa-arrow-up-right-from-square mr-1 text-xs"></i> View site
            </a>
            <span class="hidden text-slate-500 sm:inline"><?php echo e(auth()->user()->name); ?></span>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="inline">
                <?php echo csrf_field(); ?>
                <button type="submit" class="yomu-nav-link">Logout</button>
            </form>
        </nav>
    </div>
</header>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/partials/nav.blade.php ENDPATH**/ ?>