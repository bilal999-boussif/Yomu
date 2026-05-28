<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Admin'); ?> — Yomu</title>
    <link rel="icon" type="image/png" href="<?php echo e(asset('images/icone.png')); ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?php echo e(asset('images/icone.png')); ?>">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js']); ?>
</head>
<body class="yomu-body min-h-full antialiased text-slate-100">
    <div class="yomu-bg-glow" aria-hidden="true"></div>

    <?php echo $__env->make('admin.partials.nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="yomu-admin-shell" data-admin-shell>
        <div class="yomu-admin-backdrop" data-admin-backdrop aria-hidden="true"></div>

        <?php echo $__env->make('admin.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="yomu-admin-main">
            <?php if(session('status')): ?>
                <div class="yomu-alert mb-6"><?php echo e(session('status')); ?></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
                <div class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                    <ul class="list-inside list-disc space-y-1">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </div>

    <footer class="yomu-footer border-t border-white/5 py-6 text-center text-sm text-slate-600">
        &copy; <?php echo e(date('Y')); ?> Yomu
    </footer>

    <?php
        $flashMessages = session('status') ? [session('status')] : [];
        $errorMessages = $errors->all();
    ?>
    <div
        class="yomu-toast-stack"
        data-admin-toasts
        data-flash="<?php echo e(json_encode($flashMessages)); ?>"
        data-errors="<?php echo e(json_encode($errorMessages)); ?>"
        aria-live="polite"
    ></div>
</body>
</html>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/layouts/app.blade.php ENDPATH**/ ?>