<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'user',
    'size' => 'h-28 w-28',
    'text' => 'text-3xl',
    'ring' => 'border-4 border-violet-500/40 ring-2 ring-cyan-500/20',
]));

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

foreach (array_filter(([
    'user',
    'size' => 'h-28 w-28',
    'text' => 'text-3xl',
    'ring' => 'border-4 border-violet-500/40 ring-2 ring-cyan-500/20',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $initials = \App\Support\Avatar::initials($user->name ?? '');
    $imageUrl = \App\Support\Avatar::storageUrl($user);
    $cacheBust = $user->updated_at?->timestamp ?? time();
    $imageSrc = $imageUrl ? $imageUrl.(str_contains($imageUrl, '?') ? '&' : '?').'v='.$cacheBust : null;
?>

<div <?php echo e($attributes->merge(['class' => 'relative inline-flex shrink-0 '.$size])); ?>>
    <?php if($imageSrc): ?>
        <img
            src="<?php echo e($imageSrc); ?>"
            alt="<?php echo e($user->name); ?>"
            class="h-full w-full rounded-full object-cover shadow-lg <?php echo e($ring); ?>"
            referrerpolicy="no-referrer"
            data-user-avatar-img
            onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
        />
    <?php endif; ?>
    <div
        class="yomu-default-avatar h-full w-full <?php echo e($text); ?> <?php echo e($ring); ?> <?php echo e($imageSrc ? 'hidden' : ''); ?>"
        data-user-avatar-fallback
        aria-hidden="<?php echo e($imageSrc ? 'true' : 'false'); ?>"
    ><?php echo e($initials); ?></div>
</div>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/components/user-avatar.blade.php ENDPATH**/ ?>