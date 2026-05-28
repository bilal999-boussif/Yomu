<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($siteName); ?> — Maintenance</title>
    <link rel="icon" type="image/png" sizes="512x512" href="<?php echo e(asset('images/icone.png')); ?>">    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="yomu-body flex min-h-screen items-center justify-center px-4 py-12 antialiased text-slate-100">
    <div class="yomu-bg-glow" aria-hidden="true"></div>

    <div class="relative w-full max-w-lg text-center">
        <a href="/" class="mb-8 flex flex-col items-center gap-0">
            <img src="<?php echo e(asset('images/icone.png')); ?>" alt="<?php echo e($siteName); ?>" class="inline-block w-12 h-12 align-middle"/>
            <span class="yomu-logo text-3xl font-extrabold mt-2"><?php echo e($siteName); ?></span>
        </a>

        <div class="yomu-card-panel">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl border border-amber-500/30 bg-amber-500/10">
                <i class="fa-solid fa-screwdriver-wrench text-2xl text-amber-400"></i>
            </div>
            <h1 class="mb-3 text-2xl font-bold text-white">We&apos;ll be back soon</h1>
            <p class="whitespace-pre-line text-slate-300"><?php echo e($message); ?></p>
            <?php if(! empty($contactEmail)): ?>
                <p class="mt-6 text-sm text-slate-500">
                    Questions? Contact
                    <a href="mailto:<?php echo e($contactEmail); ?>" class="text-violet-400 hover:text-cyan-400"><?php echo e($contactEmail); ?></a>
                </p>
            <?php endif; ?>
            <p class="mt-8 border-t border-white/10 pt-6 text-sm text-slate-500">
                <form method="POST" action="<?php echo e(route('logout')); ?>" class="inline">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="text-violet-400 transition hover:text-cyan-400">Log out</button>
                </form>
            </p>
        </div>

        <p class="mt-8 text-sm text-slate-600">&copy; <?php echo e(date('Y')); ?> <?php echo e($siteName); ?></p>
    </div>
</body>
</html>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/maintenance.blade.php ENDPATH**/ ?>