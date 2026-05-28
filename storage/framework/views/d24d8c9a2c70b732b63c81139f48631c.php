<?php $__env->startSection('title', 'Favorites'); ?>

<?php $__env->startSection('content'); ?>
<h1 class="yomu-section-title mb-8">Your favorites</h1>

<?php if($mangaFavorites->isEmpty() && $animeFavorites->isEmpty()): ?>
    <div class="yomu-empty rounded-2xl p-12 text-center">
        <i class="fa-regular fa-heart mb-4 text-4xl text-violet-400"></i>
        <p class="text-slate-400">No favorites yet. Browse manga or anime and tap the heart icon.</p>
        <a href="<?php echo e(route('home')); ?>" class="yomu-btn mt-6 inline-flex">Explore</a>
    </div>
<?php else: ?>
    <?php if($mangaFavorites->isNotEmpty()): ?>
        <h2 class="mb-4 text-lg font-semibold text-violet-300">Manga</h2>
        <div class="yomu-grid mb-10">
            <?php $__currentLoopData = $mangaFavorites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fav): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.manga-card', ['manga' => [
                    'id' => $fav->manga_id,
                    'title' => $fav->title,
                    'author' => $fav->author,
                    'cover_url' => $fav->cover_url,
                    'url' => route('manga.show', $fav->manga_id),
                ]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php if($mangaFavorites->hasPages()): ?>
            <div class="mb-8"><?php echo e($mangaFavorites->links()); ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if($animeFavorites->isNotEmpty()): ?>
        <h2 class="mb-4 text-lg font-semibold text-cyan-300">Anime</h2>
        <div class="yomu-grid">
            <?php $__currentLoopData = $animeFavorites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $fav): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo $__env->make('partials.anime-card', ['anime' => [
                    'mal_id' => $fav->anime_mal_id,
                    'title' => $fav->title,
                    'cover_url' => $fav->cover_url,
                    'url' => route('anime.show', $fav->anime_mal_id),
                ]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php if($animeFavorites->hasPages()): ?>
            <div class="mt-4"><?php echo e($animeFavorites->links()); ?></div>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/favorites/index.blade.php ENDPATH**/ ?>