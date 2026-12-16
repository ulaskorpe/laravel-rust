<?php $__env->startSection("css"); ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <a href="<?php echo e(route('newsletter.template-sendings', $template->id)); ?>" class="btn btn-sm btn-secondary mb-1"><i class="icon-arrow-left7"></i> <?php echo e(__('newsletter.back_to_list')); ?></a>
                    <h3 class="mb-0 mt-1"><?php echo e($template->name); ?> – <?php echo e(__('newsletter.scheduled_sending')); ?></h3>
                </div>
            </div>
            <div class="card-body">
                <?php if(session('success')): ?>
                    <div class="alert alert-success" role="alert"><?php echo e(session('success')); ?></div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                    <div class="alert alert-danger" role="alert"><?php echo e(session('error')); ?></div>
                <?php endif; ?>

                <div class="mb-4">
                    <label class="font-weight-bold"><?php echo e(__('newsletter.sending_time')); ?></label>
                    <input type="text" class="form-control" style="max-width: 220px;" value="<?php echo e($sending->sending_time ? $sending->sending_time->format('d.m.Y H:i') : '-'); ?>" disabled readonly>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo e(__('newsletter.emails_to_send')); ?></h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if($emailsToSend->isEmpty()): ?>
                                    <p class="text-muted p-3 mb-0"><?php echo e(__('newsletter.no_subscribers')); ?></p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php $__currentLoopData = $emailsToSend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span class="text-break"><?php echo e($item->name ?: '-'); ?> <small class="text-muted">(<?php echo e($item->email); ?>)</small></span>
                                        </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo e(__('newsletter.successful_sendings')); ?></h5>
                            </div>
                            <div class="card-body p-0">
                                <?php if($processedEmails->isEmpty()): ?>
                                    <p class="text-muted p-3 mb-0"><?php echo e(__('newsletter.no_subscribers')); ?></p>
                                <?php else: ?>
                                    <ul class="list-group list-group-flush">
                                        <?php $__currentLoopData = $processedEmails; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span class="text-break"><?php echo e($item->name ?: '-'); ?> <small class="text-muted">(<?php echo e($item->email); ?>)</small></span>
                                            <span class="badge badge-success"><?php echo e(__('newsletter.status_sent')); ?></span>
                                        </li>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/newsletter/scheduled_sending.blade.php ENDPATH**/ ?>