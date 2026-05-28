<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['anime']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['anime']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<a href="<?php echo e($anime['url'] ?? route('anime.show', $anime['mal_id'])); ?>" class="yomu-manga-card group" data-loader-label="Loading anime…">
    <div class="yomu-manga-cover-wrap">
        <img
            src="<?php echo e($anime['cover_url'] ?? 'https://ui-avatars.com/api/?name=Anime&background=0c1929&color=38bdf8&size=512'); ?>"
            alt="<?php echo e($anime['title']); ?>"
            class="yomu-manga-cover"
            loading="lazy"
            referrerpolicy="no-referrer"
        />
        <span class="yomu-manga-hover"><i class="fa-solid fa-play"></i></span>
    </div>
    <h3 class="yomu-manga-title"><?php echo e($anime['title']); ?></h3>
    <p class="yomu-manga-meta">
        <?php if(!empty($anime['score'])): ?>
            <i class="fa-solid fa-star text-amber-400"></i> <?php echo e($anime['score']); ?>

        <?php else: ?>
            Anime
        <?php endif; ?>
    </p>
</a>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/partials/anime-card.blade.php ENDPATH**/ ?>