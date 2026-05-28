<?php $__env->startSection('title', 'Users'); ?>

<?php $__env->startSection('content'); ?>
    <header class="mb-8">
        <h1 class="yomu-section-title">Users</h1>
        <p class="yomu-page-subtitle">Manage registered accounts</p>
    </header>

    <form method="GET" class="yomu-toolbar">
        <div class="yomu-search-inline">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="<?php echo e($search ?? request('q')); ?>" placeholder="Search name or email…" class="yomu-input" />
        </div>
        <select name="status" class="yomu-select">
            <option value="">All statuses</option>
            <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
            <option value="blocked" <?php if(request('status') === 'blocked'): echo 'selected'; endif; ?>>Blocked</option>
        </select>
        <select name="role" class="yomu-select">
            <option value="">All roles</option>
            <option value="user" <?php if(request('role') === 'user'): echo 'selected'; endif; ?>>User</option>
            <option value="admin" <?php if(request('role') === 'admin'): echo 'selected'; endif; ?>>Admin</option>
        </select>
        <button type="submit" class="yomu-btn">Filter</button>
    </form>

    <div class="yomu-table-wrap">
        <div class="yomu-table-scroll">
            <table class="yomu-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Last login</th>
                        <th>Status</th>
                        <th>Role</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $lastLogin = $user->activity?->last_login_at ?? $user->last_login_at;
                        ?>
                        <tr>
                            <td class="text-slate-500">#<?php echo e($user->id); ?></td>
                            <td>
                                <div class="yomu-user-cell">
                                    <?php if (isset($component)) { $__componentOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalaa6ddd3b8ee0acee5a2d1d7ac5c7e40e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.user-avatar','data' => ['user' => $user,'size' => 'h-10 w-10','text' => 'text-xs','ring' => 'border-2 border-white/10']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('user-avatar'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['user' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($user),'size' => 'h-10 w-10','text' => 'text-xs','ring' => 'border-2 border-white/10']); ?>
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
                                    <span class="font-medium text-white"><?php echo e($user->name); ?></span>
                                </div>
                            </td>
                            <td><?php echo e($user->email); ?></td>
                            <td><?php echo e($user->created_at?->format('M j, Y')); ?></td>
                            <td><?php echo e($lastLogin?->diffForHumans() ?? '—'); ?></td>
                            <td>
                                <?php if($user->isBlocked()): ?>
                                    <span class="yomu-badge yomu-badge--blocked">Blocked</span>
                                <?php else: ?>
                                    <span class="yomu-badge yomu-badge--active">Active</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($user->role === 'admin'): ?>
                                    <span class="yomu-badge yomu-badge--admin">Admin</span>
                                <?php else: ?>
                                    <span class="yomu-badge yomu-badge--user">User</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="yomu-actions">
                                    <a href="<?php echo e(route('admin.users.edit', $user)); ?>" class="yomu-btn-icon" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    <?php if(! $user->isAdmin()): ?>
                                        <form method="POST" action="<?php echo e(route('admin.users.toggle-block', $user)); ?>" class="inline">
                                            <?php echo csrf_field(); ?>
                                            <button type="submit" class="yomu-btn-icon" title="<?php echo e($user->isBlocked() ? 'Unblock' : 'Block'); ?>">
                                                <i class="fa-solid <?php echo e($user->isBlocked() ? 'fa-unlock' : 'fa-ban'); ?>"></i>
                                            </button>
                                        </form>
                                        <?php if($user->id !== auth()->id()): ?>
                                            <form method="POST" action="<?php echo e(route('admin.users.destroy', $user)); ?>" class="inline" onsubmit="return confirm('Delete this user?');">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="yomu-btn-icon yomu-btn-icon--danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">No users found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php echo e($users->links('admin.partials.pagination')); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/users/index.blade.php ENDPATH**/ ?>