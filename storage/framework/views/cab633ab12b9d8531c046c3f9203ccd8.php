<?php $__env->startSection('title', 'Feedback'); ?>

<?php $__env->startSection('content'); ?>
    <header class="mb-8">
        <h1 class="yomu-section-title">Feedback</h1>
        <p class="yomu-page-subtitle">User messages from the profile page</p>
    </header>

    <form method="GET" action="<?php echo e(route('admin.feedback')); ?>" class="mb-6 flex flex-wrap items-end gap-3">
        <div class="min-w-[200px] flex-1">
            <label class="mb-1 block text-xs font-medium text-slate-500">Search</label>
            <input
                type="search"
                name="q"
                value="<?php echo e($search ?? ''); ?>"
                placeholder="Name, email, subject…"
                class="yomu-input w-full"
            />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Status</label>
            <select name="status" class="yomu-input">
                <option value="">All</option>
                <option value="pending" <?php if(($status ?? '') === 'pending'): echo 'selected'; endif; ?>>Pending</option>
                <option value="read" <?php if(($status ?? '') === 'read'): echo 'selected'; endif; ?>>Read</option>
                <option value="resolved" <?php if(($status ?? '') === 'resolved'): echo 'selected'; endif; ?>>Resolved</option>
            </select>
        </div>
        <button type="submit" class="yomu-btn">Filter</button>
        <?php if(($search ?? '') !== '' || ($status ?? '') !== ''): ?>
            <a href="<?php echo e(route('admin.feedback')); ?>" class="yomu-btn yomu-btn--ghost">Clear</a>
        <?php endif; ?>
    </form>

    <div class="yomu-table-wrap">
        <div class="yomu-table-scroll">
            <table class="yomu-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $feedback; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="<?php echo e($item->status === 'pending' ? 'is-unread' : ''); ?>">
                            <td class="text-slate-400">#<?php echo e($item->id); ?></td>
                            <td class="font-medium text-white"><?php echo e($item->name ?? $item->user?->name ?? '—'); ?></td>
                            <td class="text-slate-400"><?php echo e($item->email ?? $item->user?->email ?? '—'); ?></td>
                            <td class="max-w-[10rem] truncate text-white" title="<?php echo e($item->subject); ?>"><?php echo e($item->subject ?? '—'); ?></td>
                            <td class="max-w-xs text-slate-400">
                                <details class="yomu-feedback-details">
                                    <summary class="cursor-pointer text-violet-300 hover:text-violet-200">
                                        <?php echo e(Str::limit($item->message, 60)); ?>

                                    </summary>
                                    <?php if($item->admin_reply): ?>
                                        <div class="mt-3 rounded-lg border border-cyan-500/20 bg-cyan-500/5 p-3">
                                            <p class="text-xs font-semibold uppercase text-cyan-400">Admin reply</p>
                                            <p class="mt-1 whitespace-pre-wrap text-sm text-slate-300"><?php echo e($item->admin_reply); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </details>
                            </td>
                            <td>
                                <?php if($item->rating): ?>
                                    <span class="inline-flex items-center gap-1 text-amber-400" title="<?php echo e($item->rating); ?> out of 5">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa-<?php echo e($i <= $item->rating ? 'solid' : 'regular'); ?> fa-star text-xs" aria-hidden="true"></i>
                                        <?php endfor; ?>
                                        <span class="text-xs text-slate-500">(<?php echo e($item->rating); ?>/5)</span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-600">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                    $badge = match ($item->status) {
                                        'resolved' => 'yomu-badge--active',
                                        'read' => 'yomu-badge--user',
                                        default => 'yomu-badge--new',
                                    };
                                ?>
                                <span class="yomu-badge <?php echo e($badge); ?>"><?php echo e($item->statusLabel()); ?></span>
                            </td>
                            <td class="whitespace-nowrap text-slate-400"><?php echo e($item->created_at?->format('M j, Y H:i')); ?></td>
                            <td>
                                <div class="yomu-actions flex-col items-end gap-2 sm:flex-row">
                                    <form method="POST" action="<?php echo e(route('admin.feedback.status', $item)); ?>" class="inline">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <select name="status" class="yomu-input yomu-input--sm text-xs" onchange="this.form.submit()">
                                            <option value="pending" <?php if($item->status === 'pending'): echo 'selected'; endif; ?>>Pending</option>
                                            <option value="read" <?php if($item->status === 'read'): echo 'selected'; endif; ?>>Read</option>
                                            <option value="resolved" <?php if($item->status === 'resolved'): echo 'selected'; endif; ?>>Resolved</option>
                                        </select>
                                    </form>
                                    <details class="yomu-feedback-details text-right">
                                        <summary class="yomu-btn yomu-btn--sm cursor-pointer list-none">Reply</summary>
                                        <form method="POST" action="<?php echo e(route('admin.feedback.reply', $item)); ?>" class="mt-2 min-w-[220px] text-left">
                                            <?php echo csrf_field(); ?>
                                            <textarea name="admin_reply" rows="3" required class="yomu-input w-full text-sm" placeholder="Your reply…"><?php echo e(old('admin_reply', $item->admin_reply)); ?></textarea>
                                            <select name="status" class="yomu-input yomu-input--sm mt-2 w-full text-xs">
                                                <option value="resolved">Mark resolved</option>
                                                <option value="read">Mark read</option>
                                                <option value="pending">Keep pending</option>
                                            </select>
                                            <button type="submit" class="yomu-btn yomu-btn--sm mt-2 w-full">Send reply</button>
                                        </form>
                                    </details>
                                    <button
                                        type="button"
                                        class="yomu-btn-icon"
                                        title="View details"
                                        onclick="openFeedbackModal({ id: <?php echo e($item->id); ?>, name: '<?php echo e(addslashes($item->name ?? $item->user?->name ?? '')); ?>', email: '<?php echo e(addslashes($item->email ?? $item->user?->email ?? '')); ?>', subject: '<?php echo e(addslashes($item->subject ?? '')); ?>', message: '<?php echo e(addslashes($item->message ?? '')); ?>', date: '<?php echo e($item->created_at?->format('M j, Y H:i')); ?>' })"
                                    >
                                        <i class="fa-solid fa-eye"></i>
                                    </button>
                                    <form
                                        method="POST"
                                        action="<?php echo e(route('admin.feedback.destroy', $item)); ?>"
                                        class="inline"
                                        onsubmit="return confirm('Delete this feedback?')"
                                    >
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="yomu-btn-icon yomu-btn-icon--danger" title="Delete">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="9">
                                <div class="yomu-empty flex flex-col items-center justify-center gap-2 py-8 text-center text-slate-400">
                                    <i class="fa-solid fa-inbox text-3xl"></i>
                                    <p class="text-sm">No feedback yet.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Feedback Details Modal -->
    <div
        id="feedbackModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 px-4 py-8"
        onclick="if(event.target === this) closeFeedbackModal()"
    >
        <div class="w-full max-w-2xl rounded-2xl border border-white/10 bg-slate-900/95 p-6 shadow-2xl">
            <h2 class="mb-4 text-xl font-bold text-white">Feedback Details</h2>
            
            <div class="space-y-4 text-slate-300">
                <div>
                    <p class="text-xs font-medium uppercase text-slate-500">Name</p>
                    <p class="mt-1 text-sm" id="modalName"></p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-slate-500">Email</p>
                    <p class="mt-1 break-all text-sm" id="modalEmail"></p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-slate-500">Subject</p>
                    <p class="mt-1 text-sm" id="modalSubject"></p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-slate-500">Message</p>
                    <p class="mt-1 whitespace-pre-wrap text-sm" id="modalMessage"></p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase text-slate-500">Date</p>
                    <p class="mt-1 text-sm" id="modalDate"></p>
                </div>
            </div>

            <div class="mt-6 flex gap-3">
                <button
                    type="button"
                    class="yomu-btn yomu-btn--ghost flex-1"
                    onclick="closeFeedbackModal()"
                >
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        function openFeedbackModal(data) {
            document.getElementById('modalName').textContent = data.name || '—';
            document.getElementById('modalEmail').textContent = data.email || '—';
            document.getElementById('modalSubject').textContent = data.subject || '—';
            document.getElementById('modalMessage').textContent = data.message || '—';
            document.getElementById('modalDate').textContent = data.date || '—';
            
            document.getElementById('feedbackModal').classList.remove('hidden');
            document.getElementById('feedbackModal').classList.add('flex');
        }

        function closeFeedbackModal() {
            document.getElementById('feedbackModal').classList.add('hidden');
            document.getElementById('feedbackModal').classList.remove('flex');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeFeedbackModal();
        });
    </script>


    <?php echo e($feedback->links('admin.partials.pagination')); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\pc\Desktop\Yomu\resources\views/admin/feedback/index.blade.php ENDPATH**/ ?>