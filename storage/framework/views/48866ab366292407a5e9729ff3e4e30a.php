<?php $__env->startSection('title', 'Edit user'); ?>

<?php $__env->startSection('content'); ?>
    <a href="<?php echo e(route('admin.users.index')); ?>" class="yomu-back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to users
    </a>

    <header class="mb-8">
        <h1 class="yomu-section-title">Edit user</h1>
        <p class="yomu-page-subtitle"><?php echo e($user->email); ?></p>
    </header>

    <form method="POST" action="<?php echo e(route('admin.users.update', $user)); ?>" enctype="multipart/form-data" class="yomu-card-panel max-w-lg space-y-4">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <div class="yomu-admin-avatar-edit">
            <?php if (isset($component)) { $__componentOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.user-avatar','data' => ['user' => $user,'size' => 'h-20 w-20','text' => 'text-xl','ring' => 'border-4 border-violet-500/30']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('user-avatar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['user' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($user),'size' => 'h-20 w-20','text' => 'text-xl','ring' => 'border-4 border-violet-500/30']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e)): ?>
<?php $attributes = $__attributesOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e; ?>
<?php unset($__attributesOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e)): ?>
<?php $component = $__componentOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e; ?>
<?php unset($__componentOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e); ?>
<?php endif; ?>
            <div class="min-w-0 flex-1 space-y-2">
                <label class="yomu-label">Profile picture</label>
                <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/jpg" class="yomu-input w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-violet-600 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-violet-500" />
                <p class="text-xs text-slate-500">JPG or PNG, max 4 MB. Uploading replaces the current photo.</p>
                <?php if(\App\Support\Avatar::hasPicture($user)): ?>
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-400">
                        <input type="checkbox" name="remove_picture" value="1" class="rounded accent-violet-500" />
                        Remove profile picture
                    </label>
                <?php endif; ?>
                <?php $__errorArgs = ['profile_picture'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>

        <div>
            <label class="yomu-label">Name</label>
            <input type="text" name="name" value="<?php echo e(old('name', $user->name)); ?>" required class="yomu-input w-full" />
            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label class="yomu-label">Email</label>
            <input type="email" name="email" value="<?php echo e(old('email', $user->email)); ?>" required class="yomu-input w-full" />
            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label class="yomu-label">Role</label>
            <select name="role" class="yomu-select w-full">
                <option value="user" <?php if(old('role', $user->role) === 'user'): echo 'selected'; endif; ?>>User</option>
                <option value="admin" <?php if(old('role', $user->role) === 'admin'): echo 'selected'; endif; ?>>Admin</option>
            </select>
        </div>
        <div>
            <label class="yomu-label">Status</label>
            <select name="status" class="yomu-select w-full">
                <option value="active" <?php if(old('status', $user->status ?? 'active') === 'active'): echo 'selected'; endif; ?>>Active</option>
                <option value="blocked" <?php if(old('status', $user->status ?? ($user->is_blocked ? 'blocked' : 'active')) === 'blocked'): echo 'selected'; endif; ?>>Blocked</option>
            </select>
        </div>
        <div>
            <label class="yomu-label">New password (optional)</label>
            <input type="password" name="password" class="yomu-input w-full" autocomplete="new-password" />
            <input type="password" name="password_confirmation" placeholder="Confirm password" class="yomu-input mt-2 w-full" autocomplete="new-password" />
        </div>
        <button type="submit" class="yomu-btn gap-2">
            <i class="fa-solid fa-save"></i> Save changes
        </button>
    </form>

    <?php if($user->id !== auth()->id() && ! $user->isAdmin()): ?>
        <form method="POST" action="<?php echo e(route('admin.users.destroy', $user)); ?>" class="mt-6" onsubmit="return confirm('Delete this user permanently?');">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button type="submit" class="yomu-btn-danger gap-2">
                <i class="fa-solid fa-trash"></i> Delete user
            </button>
        </form>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/users/edit.blade.php ENDPATH**/ ?>