<?php $__env->startSection('title', 'Search'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $items = $searchResult['items'] ?? [];
    $searchError = $searchResult['error'] ?? null;
    $searchCount = $searchResult['count'] ?? count($items);
    $searchSource = $searchResult['source'] ?? null;
?>
<div
    id="yomu-search-page"
    data-query="<?php echo e($q); ?>"
    data-type="<?php echo e($type); ?>"
    <?php if($q !== '' && count($items) > 0): ?> data-server-rendered="1" <?php endif; ?>
>
    <h1 class="yomu-section-title mb-6">Search</h1>

    <form action="<?php echo e(route('search')); ?>" method="get" class="mb-6 flex flex-wrap gap-3">
        <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Title, author, genre…" class="yomu-input min-w-[200px] flex-1" autofocus autocomplete="off" />
        <select name="type" class="yomu-input w-auto">
            <option value="manga" <?php if($type === 'manga'): echo 'selected'; endif; ?>>Manga</option>
            <option value="anime" <?php if($type === 'anime'): echo 'selected'; endif; ?>>Anime</option>
        </select>
        <button type="submit" class="yomu-btn">Search</button>
    </form>

    <div class="mb-4 flex items-center gap-3" role="status" aria-live="polite">
        <p class="text-sm text-slate-400" data-search-meta>
            <?php if($q === ''): ?>
                Enter a keyword to search <?php echo e($type); ?>.
            <?php elseif($searchError): ?>
                <?php echo e($searchError); ?>

            <?php elseif($searchCount > 0): ?>
                <?php echo e($searchCount); ?> results for “<?php echo e($q); ?>”<?php if($searchSource): ?> <span class="text-slate-600">via <?php echo e($searchSource); ?></span><?php endif; ?>
            <?php else: ?>
                No <?php echo e($type); ?> found for “<?php echo e($q); ?>”.
            <?php endif; ?>
        </p>
        <span data-search-loading class="hidden inline-flex items-center gap-2 text-violet-400" aria-hidden="true">
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span class="text-sm font-medium">Loading…</span>
        </span>
    </div>

    <div
        data-search-error
        class="yomu-alert mb-6 <?php echo e($searchError ? '' : 'hidden'); ?>"
        role="alert"
    ><?php echo e($searchError); ?></div>

    <div class="yomu-grid" data-search-grid <?php if($q === '' || ($searchCount === 0 && ! $searchError)): ?> hidden <?php endif; ?>>
        <?php if($type === 'anime'): ?>
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.anime-card', ['anime' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.manga-card', ['manga' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
    </div>

    <?php if($q !== '' && $searchCount === 0 && ! $searchError): ?>
        <p class="text-slate-500" data-search-empty>No <?php echo e($type); ?> found. Try another spelling.</p>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/search/index.blade.php ENDPATH**/ ?>