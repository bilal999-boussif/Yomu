<?php if($paginator->hasPages()): ?>
    <div class="yomu-pagination">
        <?php if($paginator->total() > 0): ?>
            <p>Showing <?php echo e($paginator->firstItem()); ?>–<?php echo e($paginator->lastItem()); ?> of <?php echo e(number_format($paginator->total())); ?></p>
        <?php endif; ?>

        <nav role="navigation" aria-label="Pagination">
            <?php if($paginator->onFirstPage()): ?>
                <span class="disabled" aria-disabled="true"><i class="fa-solid fa-chevron-left"></i></span>
            <?php else: ?>
                <a href="<?php echo e($paginator->previousPageUrl()); ?>" rel="prev"><i class="fa-solid fa-chevron-left"></i></a>
            <?php endif; ?>

            <?php $__currentLoopData = $elements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $element): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(is_string($element)): ?>
                    <span class="disabled"><?php echo e($element); ?></span>
                <?php endif; ?>

                <?php if(is_array($element)): ?>
                    <?php $__currentLoopData = $element; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $page => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($page == $paginator->currentPage()): ?>
                            <span class="current"><?php echo e($page); ?></span>
                        <?php else: ?>
                            <a href="<?php echo e($url); ?>"><?php echo e($page); ?></a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <?php if($paginator->hasMorePages()): ?>
                <a href="<?php echo e($paginator->nextPageUrl()); ?>" rel="next"><i class="fa-solid fa-chevron-right"></i></a>
            <?php else: ?>
                <span class="disabled" aria-disabled="true"><i class="fa-solid fa-chevron-right"></i></span>
            <?php endif; ?>
        </nav>
    </div>
<?php endif; ?>
<?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/partials/pagination.blade.php ENDPATH**/ ?>