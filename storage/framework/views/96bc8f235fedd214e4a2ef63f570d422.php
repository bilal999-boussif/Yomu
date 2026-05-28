<?php $__env->startSection('title', 'Home'); ?>

<?php $__env->startSection('content'); ?>
<section class="yomu-hero mb-12 rounded-3xl p-8 md:p-12">
    <p class="text-sm font-semibold uppercase tracking-widest text-violet-400">Discover</p>
    <h1 class="mt-2 text-4xl font-black md:text-5xl">Read manga. Watch anime.</h1>
    <p class="mt-3 max-w-xl text-slate-400">Trending series, latest chapters, and top anime — all in one dark, beautiful library.</p>
    <form action="<?php echo e(route('search')); ?>" method="get" class="mt-8 flex max-w-lg gap-2">
        <input type="search" name="q" placeholder="Search manga…" class="yomu-input flex-1" />
        <button type="submit" class="yomu-btn">Search</button>
    </form>
</section>

<section class="mb-12">
    <div class="mb-4 flex items-end justify-between">
        <h2 class="yomu-section-title">Trending manga</h2>
        <a href="<?php echo e(route('search')); ?>" class="text-sm text-violet-400 hover:text-cyan-400">Browse all</a>
    </div>
    <div class="yomu-grid">
        <?php $__empty_1 = true; $__currentLoopData = $trending; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manga): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('partials.manga-card', ['manga' => $manga], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="col-span-full text-slate-500">Could not load trending manga. Check your connection.</p>
        <?php endif; ?>
    </div>
</section>

<section class="mb-12">
    <h2 class="yomu-section-title mb-4">Latest releases</h2>
    <div class="yomu-grid">
        <?php $__empty_1 = true; $__currentLoopData = $latest; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manga): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('partials.manga-card', ['manga' => $manga], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="col-span-full text-slate-500">No latest manga found.</p>
        <?php endif; ?>
    </div>
</section>

<section>
    <div class="mb-4 flex items-end justify-between">
        <h2 class="yomu-section-title">Popular anime</h2>
        <a href="<?php echo e(route('anime.index')); ?>" class="text-sm text-violet-400 hover:text-cyan-400">View all</a>
    </div>
    <div class="yomu-grid">
        <?php $__empty_1 = true; $__currentLoopData = $topAnime; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php echo $__env->make('partials.anime-card', ['anime' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="col-span-full text-slate-500">Could not load anime.</p>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/home.blade.php ENDPATH**/ ?>