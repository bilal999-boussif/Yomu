<?php $__env->startSection('title', 'Edit profile'); ?>

<?php
    $profileImageUrl = \App\Support\Avatar::storageUrl($user);
    $profileInitials = \App\Support\Avatar::initials($user->name);
    $avatarCacheBust = $user->updated_at?->timestamp ?? time();
?>

<?php $__env->startSection('content'); ?>
<div class="mx-auto max-w-2xl">
    <a href="<?php echo e(route('profile.show')); ?>" class="mb-6 inline-flex items-center gap-2 text-sm text-violet-400 hover:text-cyan-400">
        <i class="fa-solid fa-arrow-left"></i> Back to profile
    </a>

    <h1 class="yomu-section-title mb-8">Edit profile</h1>

    <form method="POST" action="<?php echo e(route('profile.update')); ?>" enctype="multipart/form-data" class="rounded-2xl border border-white/10 bg-slate-900/50 p-6">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PATCH'); ?>

        <div class="mb-8 flex flex-col items-center gap-4 sm:flex-row">
            <div class="relative h-24 w-24">
                <?php if($profileImageUrl): ?>
                    <img
                        id="avatar-preview"
                        src="<?php echo e($profileImageUrl); ?>?v=<?php echo e($avatarCacheBust); ?>"
                        alt="<?php echo e($user->name); ?>"
                        class="h-24 w-24 rounded-full border-4 border-violet-500/30 object-cover"
                        referrerpolicy="no-referrer"
                        onerror="this.classList.add('hidden'); document.getElementById('avatar-preview-fallback')?.classList.remove('hidden');"
                    />
                <?php endif; ?>
                <div
                    id="avatar-preview-fallback"
                    class="yomu-default-avatar h-24 w-24 text-2xl border-4 border-violet-500/30 <?php echo e($profileImageUrl ? 'hidden' : ''); ?>"
                ><?php echo e($profileInitials); ?></div>
                <label class="absolute bottom-0 right-0 z-10 flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-violet-600 text-white shadow-lg hover:bg-violet-500">
                    <i class="fa-solid fa-camera text-sm"></i>
                    <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/jpg" class="hidden" onchange="previewAvatar(this)" />
                </label>
            </div>
            <div class="text-center sm:text-left">
                <p class="text-sm text-slate-400">Profile picture (JPG or PNG, max 4 MB)</p>
                <?php if($user->profile_picture || $user->profile_photo): ?>
                    <label class="mt-2 flex cursor-pointer items-center gap-2 text-sm text-slate-500">
                        <input type="checkbox" name="remove_picture" value="1" class="rounded accent-violet-500" />
                        Remove photo
                    </label>
                <?php endif; ?>
            </div>
        </div>

        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Name</label>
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
                <label class="mb-1 block text-sm font-medium text-slate-300">Email</label>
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
            <?php $__errorArgs = ['profile_picture'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>

        <button type="submit" class="yomu-btn mt-6 w-full sm:w-auto">
            <i class="fa-solid fa-save"></i> Save changes
        </button>
    </form>

    <section class="mt-10 rounded-2xl border border-white/10 bg-slate-900/50 p-6">
        <h2 class="mb-4 text-lg font-bold">Change password</h2>
        <form method="POST" action="<?php echo e(route('profile.password')); ?>" class="space-y-4">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Current password</label>
                <input type="password" name="current_password" required class="yomu-input w-full" autocomplete="current-password" />
                <?php $__errorArgs = ['current_password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">New password</label>
                <input type="password" name="password" required class="yomu-input w-full" autocomplete="new-password" />
                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-xs text-red-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-300">Confirm new password</label>
                <input type="password" name="password_confirmation" required class="yomu-input w-full" autocomplete="new-password" />
            </div>
            <button type="submit" class="yomu-btn-outline w-full sm:w-auto">
                <i class="fa-solid fa-key"></i> Update password
            </button>
        </form>
    </section>
</div>

<script>
function previewAvatar(input) {
    if (!input.files?.[0]) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        let img = document.getElementById('avatar-preview');
        const fallback = document.getElementById('avatar-preview-fallback');
        if (!img) {
            img = document.createElement('img');
            img.id = 'avatar-preview';
            img.alt = '';
            img.className = 'h-24 w-24 rounded-full border-4 border-violet-500/30 object-cover';
            fallback?.parentElement?.insertBefore(img, fallback);
        }
        img.src = e.target.result;
        img.classList.remove('hidden');
        fallback?.classList.add('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/profile/edit.blade.php ENDPATH**/ ?>