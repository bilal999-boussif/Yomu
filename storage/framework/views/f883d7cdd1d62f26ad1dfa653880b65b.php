<?php $__env->startSection('title', 'Statistics'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $maxReg = max(1, collect($registrations7)->max('count') ?: 1);
        $maxActive = max(1, collect($dailyActive)->max('count') ?: 1);
    ?>

    <header class="mb-8">
        <h1 class="yomu-section-title">Statistics</h1>
        <p class="yomu-page-subtitle">Charts and popular content</p>
    </header>

    <div class="yomu-admin-stat-grid yomu-admin-stat-grid--charts">
        <section class="yomu-card-panel min-w-0 overflow-hidden">
            <h2 class="mb-4 text-lg font-bold text-white">Registrations (7 days)</h2>
            <div class="yomu-bar-chart-scroll">
                <div class="yomu-bar-chart">
                    <?php $__currentLoopData = $registrations7; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="yomu-bar-chart-item">
                            <div class="yomu-bar" style="height: <?php echo e(max(4, ($row['count'] / $maxReg) * 100)); ?>%"></div>
                            <span class="yomu-bar-label"><?php echo e($row['label']); ?></span>
                            <span class="yomu-bar-value"><?php echo e($row['count']); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </section>

        <section class="yomu-card-panel min-w-0 overflow-hidden">
            <h2 class="mb-4 text-lg font-bold text-white">Daily active users (7 days)</h2>
            <div class="yomu-bar-chart-scroll">
                <div class="yomu-bar-chart">
                    <?php $__currentLoopData = $dailyActive; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="yomu-bar-chart-item">
                            <div class="yomu-bar yomu-bar--cyan" style="height: <?php echo e(max(4, ($row['count'] / $maxActive) * 100)); ?>%"></div>
                            <span class="yomu-bar-label"><?php echo e($row['label']); ?></span>
                            <span class="yomu-bar-value"><?php echo e($row['count']); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        </section>
    </div>

    <div class="yomu-admin-stat-grid mt-8">
        <section class="yomu-card-panel">
            <h2 class="mb-4 text-lg font-bold text-white">Top manga</h2>
            <ul class="yomu-rank-list">
                <?php $__empty_1 = true; $__currentLoopData = $topManga; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li>
                        <span class="yomu-rank-num"><?php echo e($i + 1); ?></span>
                        <span class="yomu-rank-title"><?php echo e($item->title ?? $item->manga_id ?? 'Unknown'); ?></span>
                        <span class="yomu-rank-count"><?php echo e(number_format($item->view_count ?? 0)); ?></span>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="text-sm text-slate-500">No data yet</li>
                <?php endif; ?>
            </ul>
        </section>

        <section class="yomu-card-panel">
            <h2 class="mb-4 text-lg font-bold text-white">Top anime</h2>
            <ul class="yomu-rank-list">
                <?php $__empty_1 = true; $__currentLoopData = $topAnime; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <li>
                        <span class="yomu-rank-num"><?php echo e($i + 1); ?></span>
                        <span class="yomu-rank-title"><?php echo e($item->title ?? 'Anime'); ?></span>
                        <span class="yomu-rank-count"><?php echo e(number_format($item->view_count ?? 0)); ?></span>
                    </li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <li class="text-sm text-slate-500">No data yet</li>
                <?php endif; ?>
            </ul>
        </section>
    </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/statistics/index.blade.php ENDPATH**/ ?>