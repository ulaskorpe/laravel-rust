<style>
    .calendar-month-card {
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .calendar-month-card:hover {
        border-color: #007bff !important;
        box-shadow: 0 4px 12px rgba(0, 123, 255, 0.15);
        transform: translateY(-2px);
    }
</style>

<div class="card mb-3">
    <div class="card-header py-2">
        <strong><?php echo e(__('calendar.year')); ?>: <?php echo e($year); ?></strong>
    </div>
    <div class="card-body p-2">
        <div class="row">
            <?php $__currentLoopData = $yearData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded p-2 h-100 calendar-month-card" data-month="<?php echo e($item['month']); ?>" title="<?php echo e(__('calendar.months.' . $item['month'])); ?>">
                        <div class="font-weight-bold mb-1"><?php echo e($item['label']); ?></div>
                        <div class="small text-muted"><?php echo e(__('calendar.total_days')); ?>: <?php echo e($item['day_count']); ?></div>
                        <div class="small text-muted"><?php echo e(__('calendar.total_weeks')); ?>: <?php echo e($item['week_count']); ?></div>
                        <div class="small text-muted">
                            <?php echo e(__('calendar.range')); ?>:
                            <?php if($item['day_count'] > 0): ?>
                                <?php echo e($item['first_day']); ?> - <?php echo e($item['last_day']); ?>

                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/calendar/show_year.blade.php ENDPATH**/ ?>