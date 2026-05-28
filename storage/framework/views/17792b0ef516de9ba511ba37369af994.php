<?php $__env->startSection('title', 'Login'); ?>

<?php $__env->startPush('styles'); ?>
<style>
    /* Password toggle — inline so login works before Vite rebuild */
    .bm-password-wrap {
        position: relative;
        display: block;
        width: 100%;
    }

    .bm-password-wrap .bm-login-field {
        padding-right: 2.5rem;
    }

    .bm-password-toggle {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        z-index: 5;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        padding: 0;
        margin: 0;
        border: none;
        border-radius: 6px;
        background: transparent;
        color: #94a3b8;
        cursor: pointer;
    }

    .bm-password-toggle:hover {
        color: #fff;
        background: rgba(255, 255, 255, 0.08);
    }

    .bm-password-toggle:focus-visible {
        outline: 2px solid rgb(139 92 246);
        outline-offset: 1px;
    }

    .bm-password-toggle[aria-pressed='true'] {
        color: #a78bfa;
    }

    .bm-password-toggle i {
        font-size: 1.05rem;
        pointer-events: none;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<h1 class="bm-login-title">Sign in to Yomu</h1>

<?php if(session('status')): ?>
    <div class="yomu-alert mb-4"><?php echo e(session('status')); ?></div>
<?php endif; ?>

<form method="POST" action="<?php echo e(route('login')); ?>" class="flex flex-col gap-4">
    <?php echo csrf_field(); ?>
    <div>
        <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus autocomplete="username" placeholder="Email" class="bm-login-field" />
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
        <div class="bm-password-wrap" data-password-toggle>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Password"
                class="bm-login-field"
            />
            <button
                type="button"
                class="bm-password-toggle"
                data-password-toggle-btn
                aria-label="Show password"
                aria-pressed="false"
            >
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
            </button>
        </div>
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="mt-1 text-sm text-pink-400"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>
    <label class="flex items-center gap-2 text-sm text-slate-400">
        <input type="checkbox" name="remember" class="rounded border-slate-600 bg-slate-800 text-violet-500" />
        Remember me
    </label>
    <button type="submit" class="bm-login-btn-primary">Sign in</button>
</form>

<p class="bm-login-link-muted">
    No account? <a href="<?php echo e(route('register')); ?>">Register</a>
</p>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
(function () {
    function init() {
        document.querySelectorAll('[data-password-toggle]:not([data-password-toggle-ready])').forEach(function (wrap) {
            var input = wrap.querySelector('input[type="password"]');
            var btn = wrap.querySelector('[data-password-toggle-btn]');
            var icon = btn ? btn.querySelector('i') : null;
            if (!input || !btn || !icon) return;
            wrap.setAttribute('data-password-toggle-ready', '1');
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
                icon.classList.toggle('fa-regular', !show);
                icon.classList.toggle('fa-solid', show);
            });
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.guest', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/auth/login.blade.php ENDPATH**/ ?>