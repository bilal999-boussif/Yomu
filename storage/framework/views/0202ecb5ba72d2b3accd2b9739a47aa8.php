<?php $__env->startSection('title', 'Register'); ?>

<?php $__env->startSection('content'); ?>
<h1 class="bm-login-title">Create account</h1>

<form method="POST" action="<?php echo e(route('register')); ?>" class="flex flex-col gap-4">
    <?php echo csrf_field(); ?>
    <div>
        <input id="name" type="text" name="name" value="<?php echo e(old('name')); ?>" required autofocus placeholder="Name" class="bm-login-field" />
        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-pink-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" required placeholder="Email" class="bm-login-field" />
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-pink-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <input id="password" type="password" name="password" required placeholder="Password" class="bm-login-field" />
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-pink-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <div>
        <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="Confirm password" class="bm-login-field" />
    </div>
    <button type="submit" class="bm-login-btn-primary">Sign up</button>
</form>

<p class="bm-login-link-muted">
    Already have an account? <a href="<?php echo e(route('login')); ?>">Sign in</a>
</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/auth/register.blade.php ENDPATH**/ ?>