<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Yomu <?php if (! empty(trim($__env->yieldContent('title')))): ?> — <?php echo $__env->yieldContent('title'); ?> <?php endif; ?></title>
    <link rel="icon" type="image/png" sizes="512x512" href="<?php echo e(asset('images/icone.png')); ?>">    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <?php echo $__env->yieldPushContent('styles'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="yomu-body min-h-full antialiased text-slate-100">
    <div class="yomu-bg-glow" aria-hidden="true"></div>

    <div id="yomu-page-loader" class="yomu-page-loader" hidden aria-live="polite" aria-busy="false">
        <div class="yomu-page-loader-card">
            <i class="fa-solid fa-circle-notch fa-spin text-violet-400" aria-hidden="true"></i>
            <span data-loader-text>Loading…</span>
        </div>
    </div>

    <?php echo $__env->make('partials.nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <main class="yomu-main mx-auto w-full max-w-7xl px-4 py-8 md:px-8">
        <?php if(session('status')): ?>
            <div class="yomu-alert mb-6"><?php echo e(session('status')); ?></div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    <footer class="yomu-footer border-t border-white/5 py-6 text-center text-sm text-slate-600">
        &copy; <?php echo e(date('Y')); ?> Yomu — Developed by Bilal
    </footer>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/layouts/app.blade.php ENDPATH**/ ?>