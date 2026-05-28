<?php $__env->startSection('title', $manga['title'].' — '.$chapterLabel); ?>

<?php $__env->startSection('content'); ?>
<div class="yomu-reader-toolbar sticky top-16 z-40 mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-white/10 bg-slate-900/95 px-4 py-3 backdrop-blur-xl">
    <a href="<?php echo e(route('manga.show', $manga['id'])); ?>" class="text-sm text-violet-400 hover:text-cyan-400">
        <i class="fa-solid fa-arrow-left"></i> <?php echo e(Str::limit($manga['title'], 28)); ?>

    </a>

    <div class="mx-2 hidden h-6 w-px bg-white/10 sm:block"></div>

    <label class="sr-only" for="chapter-jump">Jump to chapter</label>
    <select id="chapter-jump" class="yomu-select max-w-[220px] flex-1 sm:max-w-xs">
        <?php $__currentLoopData = $chapters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $ch['id']])); ?>" <?php if($ch['id'] === $chapterId): echo 'selected'; endif; ?>>
                <?php echo e($ch['title']); ?>

            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>

    <div class="ml-auto flex gap-2">
        <?php if($prevChapter): ?>
            <a href="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $prevChapter['id']])); ?>" class="yomu-btn-outline text-sm">
                <i class="fa-solid fa-chevron-left"></i> Prev
            </a>
        <?php else: ?>
            <span class="yomu-btn-outline pointer-events-none opacity-40 text-sm"><i class="fa-solid fa-chevron-left"></i> Prev</span>
        <?php endif; ?>
        <?php if($nextChapter): ?>
            <a href="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $nextChapter['id']])); ?>" class="yomu-btn text-sm">
                Next <i class="fa-solid fa-chevron-right"></i>
            </a>
        <?php else: ?>
            <span class="yomu-btn pointer-events-none opacity-40 text-sm">Next <i class="fa-solid fa-chevron-right"></i></span>
        <?php endif; ?>
    </div>
</div>

<?php if($unavailable ?? false): ?>
    <div class="yomu-alert mb-6 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-4 text-center text-sm text-amber-100">
        <p class="font-medium">Chapter pages could not be loaded.</p>
        <p class="mt-1 text-amber-200/80">This chapter may be restricted on MangaDex, or the CDN is temporarily down. Try an earlier chapter or check back later.</p>
    </div>
<?php elseif(! empty($pageSource) && $pageSource !== 'none'): ?>
    <p class="mb-4 text-center text-xs text-slate-500">Source: <?php echo e($pageSource); ?></p>
<?php endif; ?>

<?php if(! ($unavailable ?? false)): ?>
<div id="reader-loading" class="yomu-reader-loading mb-6 flex items-center justify-center gap-3 rounded-xl border border-violet-500/20 bg-violet-500/10 py-8">
    <i class="fa-solid fa-circle-notch fa-spin text-violet-400"></i>
    <span class="text-slate-300">Loading pages…</span>
</div>

<div id="yomu-reader" class="yomu-reader mx-auto max-w-3xl space-y-1">
    <?php $__currentLoopData = $pages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <img
            src="<?php echo e($url); ?>"
            alt="Page <?php echo e($index + 1); ?>"
            class="yomu-reader-page w-full bg-black/50"
            loading="<?php echo e($index < 2 ? 'eager' : 'lazy'); ?>"
            referrerpolicy="no-referrer"
            data-page="<?php echo e($index + 1); ?>"
        />
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php endif; ?>

<div class="mt-8 flex flex-wrap justify-center gap-3 pb-12">
    <?php if($prevChapter): ?>
        <a href="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $prevChapter['id']])); ?>" class="yomu-btn-outline">← Previous chapter</a>
    <?php endif; ?>
    <?php if($nextChapter): ?>
        <a href="<?php echo e(route('manga.chapter', ['id' => $manga['id'], 'chapterId' => $nextChapter['id']])); ?>" class="yomu-btn">Next chapter →</a>
    <?php endif; ?>
</div>

<script>
document.getElementById('chapter-jump')?.addEventListener('change', function () {
    if (this.value) window.location.href = this.value;
});

(function () {
    const loading = document.getElementById('reader-loading');
    const imgs = document.querySelectorAll('#yomu-reader img');
    if (!imgs.length) {
        loading?.remove();
        return;
    }
    let done = 0;
    const check = () => {
        done++;
        if (done >= Math.min(3, imgs.length)) loading?.classList.add('hidden');
        if (done >= imgs.length) loading?.remove();
    };
    imgs.forEach((img) => {
        if (img.complete) check();
        else {
            img.addEventListener('load', check);
            img.addEventListener('error', check);
        }
    });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/manga/read.blade.php ENDPATH**/ ?>