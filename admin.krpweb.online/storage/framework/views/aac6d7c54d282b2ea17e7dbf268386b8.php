<style>
    .calendar-day-cell {
        transition: all 0.15s ease;
        min-height: 100px;
        height: 100px;
        vertical-align: top !important;
        padding: 6px !important;
        cursor: pointer;
    }

    .calendar-day-cell:hover {
        background-color: #e9f3ff;
        box-shadow: inset 0 0 0 1px #007bff;
        transform: scale(1.02);
    }

    .calendar-day-num {
        font-weight: 700;
        font-size: 1rem;
        margin-bottom: 4px;
    }

    .calendar-day-badges {
        display: flex;
        flex-direction: column;
        gap: 4px;
        align-items: center;
        justify-content: flex-start;
    }

    /* Bar şeklinde sayı etiketleri (nav-inbox-count benzeri, yuvarlak değil) */
    .calendar-day-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 48px;
        height: 20px;
        padding: 0 6px;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        border-radius: 4px;
        line-height: 1;
    }
    .calendar-day-badge-todo {
        background-color: #28a745;
    }
    .calendar-day-badge-urgent {
        background-color: #d32f2f;
    }
</style>

<div class="card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <strong><?php echo e(__('calendar.month')); ?>: <?php echo e($monthData['label']); ?></strong>
        <span class="badge badge-info"><?php echo e(__('calendar.year')); ?> <?php echo e($year); ?></span>
    </div>
    <div class="card-body p-2">
        <table class="table table-sm table-bordered mb-0 calendar-month-table">
            <thead>
                <tr class="text-center">
                    <?php $__currentLoopData = $monthData['weekdaysShort']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dayLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <th><?php echo e($dayLabel); ?></th>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            </thead>
            <tbody>
                <?php $dayCounts = $monthData['dayCounts'] ?? []; ?>
                <?php $__empty_1 = true; $__currentLoopData = $monthData['weeks']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $week): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <?php for($day = 1; $day <= 7; $day++): ?>
                            <?php
                                $cell = $week[$day] ?? null;
                                $counts = $cell ? ($dayCounts[$cell['id']] ?? ['todo_count' => 0, 'urgent_count' => 0]) : ['todo_count' => 0, 'urgent_count' => 0];
                                $normalCount = max(0, (int) $counts['todo_count'] - (int) $counts['urgent_count']);
                                $urgentCount = (int) $counts['urgent_count'];
                            ?>
                            <td class="text-center <?php echo e($cell ? 'calendar-day-cell' : ''); ?>"
                                style="<?php echo e($cell ? 'min-height:100px; height:100px; vertical-align:top; padding:6px;' : 'height: 42px; vertical-align: middle;'); ?> <?php echo e($cell ? 'cursor:pointer;' : ''); ?>"
                                <?php if($cell): ?> data-calendar-id="<?php echo e($cell['id']); ?>" title="<?php echo e(__('calendar.week')); ?> <?php echo e($cell['week']); ?> - <?php echo e($cell['weekday']); ?>" <?php endif; ?>>
                                <?php if($cell): ?>
                                    <div class="calendar-day-num"><?php echo e($cell['day']); ?></div>
                                    <div class="calendar-day-badges">
                                        <?php if($normalCount > 0 || $urgentCount > 0): ?>
                                            <?php if($normalCount > 0): ?>
                                                <span class="calendar-day-badge calendar-day-badge-todo"><?php echo e(__("calendar.todo_count_label", ['count' => $normalCount])); ?></span>
                                            <?php endif; ?>
                                            <?php if($urgentCount > 0): ?>
                                                <span class="calendar-day-badge calendar-day-badge-urgent"><?php echo e(__("calendar.urgent_count_label", ['count' => $urgentCount])); ?></span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted"><?php echo e(__('calendar.no_data')); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/calendar/show_month.blade.php ENDPATH**/ ?>