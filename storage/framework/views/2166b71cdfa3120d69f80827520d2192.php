<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['manga']));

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

foreach (array_filter((['manga']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<a href="<?php echo e($manga['url'] ?? route('manga.show', $manga['id'])); ?>" class="yomu-manga-card group" data-loader-label="Loading manga…">
    <div class="yomu-manga-cover-wrap">
        <img
            src="<?php echo e($manga['cover_url_thumb'] ?? $manga['cover_url']); ?>"
            alt="<?php echo e($manga['title']); ?>"
            class="yomu-manga-cover"
            loading="lazy"
            referrerpolicy="no-referrer"
            onerror="this.src='https://ui-avatars.com/api/?name=<?php echo e(urlencode($manga['title'])); ?>&background=1e1b4b&color=a78bfa&size=512'"
        />
        <span class="yomu-manga-hover"><i class="fa-solid fa-arrow-right"></i></span>
    </div>
    <h3 class="yomu-manga-title"><?php echo e($manga['title']); ?></h3>
    <p class="yomu-manga-meta"><?php echo e($manga['author'] ?? 'Unknown'); ?></p>
</a>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/partials/manga-card.blade.php ENDPATH**/ ?>