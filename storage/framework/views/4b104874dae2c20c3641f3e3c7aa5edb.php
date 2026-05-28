<?php $__env->startSection('title', 'Manga'); ?>

<?php $__env->startSection('content'); ?>
    <header class="mb-8">
        <h1 class="yomu-section-title">Manga management</h1>
        <p class="yomu-page-subtitle">Most viewed manga — block or feature titles</p>
    </header>

    <form method="GET" class="yomu-toolbar">
        <div class="yomu-search-inline">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="<?php echo e($search ?? request('q')); ?>" placeholder="Search title or ID…" class="yomu-input" />
        </div>
        <select name="filter" class="yomu-select">
            <option value="">All</option>
            <option value="featured" <?php if(request('filter') === 'featured'): echo 'selected'; endif; ?>>Featured</option>
            <option value="blocked" <?php if(request('filter') === 'blocked'): echo 'selected'; endif; ?>>Blocked</option>
        </select>
        <button type="submit" class="yomu-btn">Filter</button>
    </form>

    <div class="yomu-table-wrap">
        <div class="yomu-table-scroll">
            <table class="yomu-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>MangaDex ID</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $manga; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td>
                                <?php if($item->cover_url): ?>
                                    <img src="<?php echo e($item->cover_url); ?>" alt="" class="h-12 w-9 rounded-lg border border-white/10 object-cover" />
                                <?php endif; ?>
                            </td>
                            <td class="font-medium text-white"><?php echo e($item->title); ?></td>
                            <td class="font-mono text-xs text-slate-500"><?php echo e(Str::limit($item->manga_id, 24)); ?></td>
                            <td><?php echo e(number_format($item->view_count)); ?></td>
                            <td>
                                <?php if($item->is_blocked): ?>
                                    <span class="yomu-badge yomu-badge--blocked">Blocked</span>
                                <?php elseif($item->is_featured): ?>
                                    <span class="yomu-badge yomu-badge--admin">Featured</span>
                                <?php else: ?>
                                    <span class="yomu-badge yomu-badge--active">Visible</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="yomu-actions">
                                    <form method="POST" action="<?php echo e(route('admin.manga.toggle-featured', $item->manga_id)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="yomu-btn-icon" title="Toggle featured"><i class="fa-solid fa-star"></i></button>
                                    </form>
                                    <form method="POST" action="<?php echo e(route('admin.manga.toggle-block', $item->manga_id)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="yomu-btn-icon yomu-btn-icon--danger" title="Toggle block"><i class="fa-solid fa-ban"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">No manga views recorded yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php echo e($manga->links('admin.partials.pagination')); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/manga/index.blade.php ENDPATH**/ ?>