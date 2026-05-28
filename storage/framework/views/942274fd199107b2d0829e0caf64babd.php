<?php $__env->startSection('title', 'Anime'); ?>

<?php $__env->startSection('content'); ?>
<h1 class="yomu-section-title mb-2">Popular anime</h1>
<p class="mb-8 text-slate-400">Top series from MyAnimeList via Jikan API</p>

<div class="yomu-grid">
    <?php $__empty_1 = true; $__currentLoopData = $anime; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php echo $__env->make('partials.anime-card', ['anime' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="col-span-full text-slate-500">Could not load anime.</p>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/anime/index.blade.php ENDPATH**/ ?>