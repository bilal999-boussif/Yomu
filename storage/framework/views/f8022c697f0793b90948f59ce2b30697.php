

<?php $__env->startSection('title', $anime['title']); ?>

<?php $__env->startSection('content'); ?>
<article class="grid gap-10 lg:grid-cols-[280px_1fr]">
    <div class="mx-auto w-full max-w-[280px]">
        <img
            src="<?php echo e($anime['cover_url'] ?? 'https://ui-avatars.com/api/?name=Anime&background=0c1929&color=38bdf8&size=512'); ?>"
            alt="<?php echo e($anime['title']); ?>"
            class="yomu-detail-cover rounded-2xl shadow-2xl"
            referrerpolicy="no-referrer"
        />
        <?php if(!empty($episodes)): ?>
            <a href="<?php echo e(route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $episodes[0]['number']])); ?>" class="yomu-btn mt-4 flex w-full items-center justify-center gap-2">
                <i class="fa-solid fa-play"></i> Watch episode 1
            </a>
        <?php endif; ?>
        <button
            type="button"
            id="favorite-btn"
            data-url="<?php echo e(route('anime.favorite', $anime['mal_id'])); ?>"
            data-favorited="<?php echo e(($isFavorite ?? false) ? '1' : '0'); ?>"
            class="yomu-btn-outline mt-3 flex w-full items-center justify-center gap-2"
        >
            <i class="fa-<?php echo e(($isFavorite ?? false) ? 'solid' : 'regular'); ?> fa-heart text-cyan-400"></i>
            <span id="favorite-label"><?php echo e(($isFavorite ?? false) ? 'In favorites' : 'Add to favorites'); ?></span>
        </button>
    </div>

    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-cyan-400"><?php echo e($anime['status']); ?> · <?php echo e($anime['year'] ?? '—'); ?></p>
        <h1 class="mt-2 text-3xl font-black md:text-4xl"><?php echo e($anime['title']); ?></h1>
        <?php if(!empty($anime['title_english']) && $anime['title_english'] !== $anime['title']): ?>
            <p class="mt-1 text-slate-400"><?php echo e($anime['title_english']); ?></p>
        <?php endif; ?>

        <div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-400">
            <?php if($anime['score']): ?>
                <span><i class="fa-solid fa-star text-amber-400"></i> <?php echo e($anime['score']); ?></span>
            <?php endif; ?>
            <span><?php echo e(count($episodes)); ?> episodes listed</span>
        </div>

        <?php if(!empty($anime['genres'])): ?>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php $__currentLoopData = $anime['genres']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $genre): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="yomu-tag"><?php echo e($genre); ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <p class="mt-6 leading-relaxed text-slate-300"><?php echo e($anime['synopsis'] ?: 'No synopsis available.'); ?></p>

        <?php if(!empty($anime['trailer'])): ?>
            <section class="mt-10">
                <h2 class="yomu-section-title mb-4 text-xl">Trailer</h2>
                <div class="aspect-video overflow-hidden rounded-2xl border border-white/10 bg-black">
                    <iframe src="<?php echo e($anime['trailer']); ?>" class="h-full w-full" allowfullscreen loading="lazy" referrerpolicy="no-referrer" title="Trailer"></iframe>
                </div>
            </section>
        <?php endif; ?>

        <section class="mt-10">
            <h2 class="yomu-section-title mb-4 text-xl">Episodes</h2>
            <?php if(empty($episodes)): ?>
                <p class="text-slate-500">No episodes found.</p>
            <?php else: ?>
                <ul class="yomu-chapter-list max-h-[520px] overflow-y-auto">
                    <?php $__currentLoopData = $episodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ep): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="<?php echo e(route('anime.watch', ['id' => $anime['mal_id'], 'episode' => $ep['number']])); ?>" class="yomu-chapter-link group">
                                <span>
                                    <span class="font-medium text-white group-hover:text-cyan-300"><?php echo e($ep['title']); ?></span>
                                    <?php if(!empty($ep['filler'])): ?>
                                        <span class="ml-2 text-xs text-amber-500">Filler</span>
                                    <?php endif; ?>
                                </span>
                                <i class="fa-solid fa-play text-cyan-500 opacity-70 group-hover:opacity-100"></i>
                            </a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</article>

<script>
document.getElementById('favorite-btn')?.addEventListener('click', async function () {
    const btn = this;
    const res = await fetch(btn.dataset.url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    });
    const data = await res.json();
    const on = !!data.favorited;
    btn.dataset.favorited = on ? '1' : '0';
    btn.querySelector('i').className = on ? 'fa-solid fa-heart text-cyan-400' : 'fa-regular fa-heart text-cyan-400';
    document.getElementById('favorite-label').textContent = on ? 'In favorites' : 'Add to favorites';
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/anime/show.blade.php ENDPATH**/ ?>