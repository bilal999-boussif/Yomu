<?php
    $admin = auth()->user();
?>

<aside id="admin-sidebar" class="yomu-admin-sidebar">
    <div class="yomu-admin-sidebar-brand">
        <p class="text-xs font-semibold uppercase tracking-widest text-violet-400/80">Administration</p>
        <p class="mt-1 truncate text-sm font-medium text-white"><?php echo e($admin->name); ?></p>
        <p class="yomu-admin-sidebar-email"><?php echo e($admin->email); ?></p>
    </div>

    <nav class="yomu-admin-sidebar-nav" aria-label="Admin menu">
        <a href="<?php echo e(route('admin.dashboard')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.dashboard') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-gauge-high w-5 text-center"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?php echo e(route('admin.users.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.users.*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-users w-5 text-center"></i>
            <span>Users</span>
        </a>
        <a href="<?php echo e(route('admin.manga.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.manga.*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-book w-5 text-center"></i>
            <span>Manga</span>
        </a>
        <a href="<?php echo e(route('admin.anime.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.anime.*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-tv w-5 text-center"></i>
            <span>Anime</span>
        </a>
        <a href="<?php echo e(route('admin.statistics.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.statistics.*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-chart-line w-5 text-center"></i>
            <span>Statistics</span>
        </a>
        <a href="<?php echo e(route('admin.feedback')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.feedback*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-comment-dots w-5 text-center"></i>
            <span>Feedback</span>
        </a>
        <a href="<?php echo e(route('admin.settings.index')); ?>" class="yomu-nav-link <?php echo e(request()->routeIs('admin.settings.*') ? 'is-active' : ''); ?>">
            <i class="fa-solid fa-gear w-5 text-center"></i>
            <span>Settings</span>
        </a>
    </nav>

    <div class="yomu-admin-sidebar-footer">
        <a href="<?php echo e(route('home')); ?>" class="yomu-nav-link mb-1">
            <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center"></i>
            <span>View site</span>
        </a>
        <form method="POST" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="yomu-nav-link yomu-nav-link--logout">
                <i class="fa-solid fa-right-from-bracket w-5 text-center"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/partials/sidebar.blade.php ENDPATH**/ ?>