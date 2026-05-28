

<?php $__env->startSection('title', 'Settings'); ?>

<?php $__env->startSection('content'); ?>
    <header class="mb-8">
        <h1 class="yomu-section-title">Settings</h1>
        <p class="yomu-page-subtitle">Site configuration</p>
    </header>

    <form method="POST" action="<?php echo e(route('admin.settings.update')); ?>" class="max-w-lg">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <div class="yomu-card-panel space-y-4">
            <div>
                <label class="yomu-label">Site name</label>
                <input
                    type="text"
                    value="<?php echo e($siteName); ?>"
                    readonly
                    class="yomu-input w-full cursor-not-allowed bg-white/5"
                    aria-readonly="true"
                />
                <p class="mt-1 text-xs text-slate-500">Site name is fixed and cannot be changed.</p>
            </div>
            <div>
                <label class="yomu-label">Support contact email</label>
                <input type="email" name="contact_email" value="<?php echo e(old('contact_email', $contactEmail)); ?>" class="yomu-input w-full" />
            </div>
            <div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" name="maintenance_mode" value="1" <?php if(old('maintenance_mode', $maintenanceMode)): echo 'checked'; endif; ?> class="rounded accent-violet-500" />
                    Maintenance mode
                </label>
                <p class="mt-1 text-xs text-slate-500">When enabled, only admins can access the site.</p>
            </div>
            <div>
                <label class="yomu-label">Maintenance message</label>
                <textarea name="maintenance_message" rows="3" class="yomu-input w-full"><?php echo e(old('maintenance_message', $maintenanceMessage)); ?></textarea>
            </div>
            <button type="submit" class="yomu-btn gap-2">
                <i class="fa-solid fa-save"></i> Save settings
            </button>
        </div>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/settings/index.blade.php ENDPATH**/ ?>