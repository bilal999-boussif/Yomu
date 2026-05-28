<?php $__env->startSection('title', $manga['title']); ?>

<?php $__env->startSection('content'); ?>
<article class="grid gap-10 lg:grid-cols-[280px_1fr]">
    <div class="mx-auto w-full max-w-[280px]">
        <img
            src="<?php echo e($manga['cover_url']); ?>"
            alt="<?php echo e($manga['title']); ?>"
            class="yomu-detail-cover rounded-2xl shadow-2xl"
            loading="eager"
            referrerpolicy="no-referrer"
            onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=<?php echo e(urlencode($manga['title'])); ?>&background=1e1b4b&color=a78bfa&size=512'"
        />
        <button
            type="button"
            id="favorite-btn"
            data-url="<?php echo e(route('manga.favorite', $manga['id'])); ?>"
            data-favorited="<?php echo e($isFavorite ? '1' : '0'); ?>"
            class="yomu-btn mt-4 w-full"
        >
            <i class="fa-<?php echo e($isFavorite ? 'solid' : 'regular'); ?> fa-heart mr-2"></i>
            <span id="favorite-label"><?php echo e($isFavorite ? 'In favorites' : 'Add to favorites'); ?></span>
        </button>
    </div>

    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-violet-400"><?php echo e($manga['status']); ?> · <?php echo e($manga['year'] ?? '—'); ?></p>
        <h1 class="mt-2 text-3xl font-black md:text-4xl"><?php echo e($manga['title']); ?></h1>
        <p class="mt-2 text-slate-400">by <?php echo e($manga['author']); ?></p>

        <?php if(!empty($manga['tags'])): ?>
            <div class="mt-4 flex flex-wrap gap-2">
                <?php $__currentLoopData = $manga['tags']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="yomu-tag"><?php echo e($tag); ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <p class="mt-6 leading-relaxed text-slate-300"><?php echo e(Str::limit($manga['description'], 600)); ?></p>

        <section class="mt-10">
            <h2 class="yomu-section-title mb-4 text-xl">Chapters</h2>
            <?php if($chapterPaginator->isEmpty()): ?>
                <p class="text-slate-500">No English chapters available. Try again later.</p>
            <?php else: ?>
                <ul class="yomu-chapter-list max-h-[480px] overflow-y-auto">
                    <?php $__currentLoopData = $chapterPaginator; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $chapter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li>
                            <a href="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $chapter['id']])); ?>" class="yomu-chapter-link" data-loader-label="Opening chapter…">
                                <span><?php echo e($chapter['title']); ?></span>
                                <i class="fa-solid fa-chevron-right text-slate-600"></i>
                            </a>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <?php if($chapterPaginator->hasPages()): ?>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <?php if($chapterPaginator->onFirstPage()): ?>
                            <span class="yomu-btn-outline pointer-events-none opacity-40">← Newer</span>
                        <?php else: ?>
                            <a href="<?php echo e($chapterPaginator->previousPageUrl()); ?>" class="yomu-btn-outline">← Newer</a>
                        <?php endif; ?>
                        <span class="self-center text-xs text-slate-500">Page <?php echo e($chapterPaginator->currentPage()); ?> / <?php echo e($chapterPaginator->lastPage()); ?></span>
                        <?php if($chapterPaginator->hasMorePages()): ?>
                            <a href="<?php echo e($chapterPaginator->nextPageUrl()); ?>" class="yomu-btn-outline">Older →</a>
                        <?php else: ?>
                            <span class="yomu-btn-outline pointer-events-none opacity-40">Older →</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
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
    if (!res.ok) return;
    const data = await res.json();
    const on = !!data.favorited;
    btn.dataset.favorited = on ? '1' : '0';
    btn.querySelector('i').className = on ? 'fa-solid fa-heart mr-2' : 'fa-regular fa-heart mr-2';
    document.getElementById('favorite-label').textContent = on ? 'In favorites' : 'Add to favorites';
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/manga/show.blade.php ENDPATH**/ ?>