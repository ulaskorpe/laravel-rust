<div class="card mt-2" id="calendar-day-detail-card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <strong><?php echo e(__('calendar.day_detail')); ?></strong>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button"
                    class="btn btn-sm btn-primary calendar-add-todo-open"
                    data-has-customer="<?php echo e(isset($currentCustomerId) && $currentCustomerId ? '1' : '0'); ?>">
                <?php echo e(__('calendar.add_todo')); ?>

            </button>
            <button type="button"
                    class="btn btn-sm btn-secondary calendar-back-to-month"
                    data-year="<?php echo e($calendar->year); ?>"
                    data-month="<?php echo e($calendar->month); ?>">
                <?php echo e(__('calendar.back_to_month')); ?>

            </button>
            <?php
                $dateObj = \Carbon\Carbon::create($calendar->year, $calendar->month, $calendar->day);
            ?>
            <span class="badge badge-primary"><?php echo e($dateObj->format('d.m.Y')); ?></span>
        </div>
    </div>
    <div class="card-body p-2">
        <div class="mb-2 text-muted small">
            <?php echo e(__('calendar.week')); ?> <?php echo e($calendar->week); ?> | <?php echo e($weekdayLabel ?? ucfirst($calendar->week_day ?? $calendar->weekday ?? '-')); ?>

        </div>

        <div class="row">
            <div class="col-12 col-md-6 mb-2 mb-md-0">
                <h5 class="mb-2"><?php echo e(__('calendar.tasks')); ?></h5>
                <?php if($toDos->count() > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php $__currentLoopData = $toDos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $todo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php
                                $isCompleted = !is_null($todo->is_completed);
                                $borderClass = '';
                                if($isCompleted){
                                    $borderClass = 'border-success';
                                } elseif($todo->is_urgent){
                                    $borderClass = 'border-danger';
                                }
                            ?>
                            <li class="list-group-item px-1 mt-1 calendar-todo-item <?php echo e($borderClass); ?>"
                                data-todo-id="<?php echo e($todo->id); ?>"
                                data-todo-title="<?php echo e($todo->title); ?>"
                                data-todo-description="<?php echo e($todo->description); ?>"
                                data-todo-time="<?php echo e($todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : '-'); ?>"
                                data-todo-completed="<?php echo e($isCompleted ? '1' : '0'); ?>"
                                data-todo-urgent="<?php echo e($todo->is_urgent ? '1' : '0'); ?>"
                                data-todo-user-id="<?php echo e($todo->user_id); ?>"
                                data-todo-update-url="<?php echo e(route('todo.todos.update', ['todo' => $todo->id])); ?>"
                                data-todo-complete-url="<?php echo e(route('todo.todos.complete', ['todo' => $todo->id])); ?>"
                                style="<?php echo e($isCompleted ? '' : 'cursor: pointer;'); ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="pr-2">
                                        <strong><?php echo e($todo->title); ?></strong>
                                        <?php if(!empty($todoUsers[$todo->user_id ?? 0] ?? null)): ?>
                                            <div class="small text-primary">
                                                <?php echo e($todoUsers[$todo->user_id]); ?>

                                            </div>
                                        <?php endif; ?>
                                        <?php if($todo->description): ?>
                                            <div class="small text-muted"><?php echo e($todo->description); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-right d-flex flex-column align-items-end">
                                        <div class="small"><?php echo e($todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : '-'); ?></div>
                                        <div class="mb-1">
                                            <?php if($isCompleted): ?>
                                                <span class="badge badge-success"><?php echo e(__('calendar.completed')); ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?php echo e(__('calendar.pending')); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if(!$isCompleted): ?>
                                            <button type="button"
                                                    class="btn btn-xs btn-danger calendar-todo-delete-btn"
                                                    data-todo-id="<?php echo e($todo->id); ?>"
                                                    data-calendar-id="<?php echo e($calendar->id); ?>"
                                                    data-delete-url="<?php echo e(route('todo.todos.destroy', ['todo' => $todo->id])); ?>">
                                                <?php echo e(__('calendar.todo_delete')); ?>

                                            </button>
                                        <?php endif; ?>
                                        <?php if(!$isCompleted): ?>
                                            <button type="button"
                                                    class="btn btn-xs btn-success mt-1 calendar-todo-complete-btn">
                                                <?php echo e(__('calendar.todo_complete')); ?>

                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted"><?php echo e(__('calendar.no_todos')); ?></div>
                <?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
                <h5 class="mb-2"><?php echo e(__('calendar.events')); ?></h5>
                <div class="mb-2">
                    <span class="badge badge-info">
                        <?php echo e(__('calendar.visitor_count', ['count' => $visitorCount ?? 0])); ?>

                    </span>
                </div>
                
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="calendarAddTodoModal" tabindex="-1" role="dialog" aria-labelledby="calendarAddTodoModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarAddTodoModalLabel">
                    <?php echo e(__('calendar.add_todo_for_day', ['date' => $dateObj->format('d.m.Y')])); ?>

                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST"
                  action="<?php echo e(route('calendar.todos.store', ['calendar_id' => $calendar->id])); ?>"
                  class="calendar-add-todo-form">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="todo-user-id"><?php echo e(__('calendar.todo_user')); ?></label>
                        <select id="todo-user-id"
                                name="user_id"
                                class="form-control"
                                <?php if(($assignableUsers ?? collect())->isEmpty()): ?> disabled <?php endif; ?>>
                            <option value=""><?php echo e(__('calendar.todo_user_placeholder')); ?></option>
                            <?php $__currentLoopData = $assignableUsers ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($user->id); ?>"><?php echo e($user->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="todo-title"><?php echo e(__('calendar.todo_title')); ?></label>
                        <input type="text"
                               id="todo-title"
                               name="title"
                               class="form-control"
                               required
                               maxlength="255"
                               placeholder="<?php echo e(__('calendar.todo_title_placeholder')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="todo-description"><?php echo e(__('calendar.todo_description')); ?></label>
                        <textarea id="todo-description"
                                  name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="<?php echo e(__('calendar.todo_description_placeholder')); ?>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="todo-time"><?php echo e(__('calendar.todo_time')); ?></label>
                        <input type="time"
                               id="todo-time"
                               name="time"
                               class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="todo-urgent"
                               name="is_urgent"
                               value="1">

                               <label class="form-check-label" for="todo-urgent"><?php echo e(__('calendar.todo_urgent')); ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('calendar.modal_close')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('calendar.modal_save')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="calendarTodoDetailModal" tabindex="-1" role="dialog" aria-labelledby="calendarTodoDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarTodoDetailModalLabel"><?php echo e(__('calendar.todo_detail')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" class="calendar-update-todo-form">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-todo-user-id"><?php echo e(__('calendar.todo_user')); ?></label>
                        <select id="edit-todo-user-id"
                                name="user_id"
                                class="form-control"
                                <?php if(($assignableUsers ?? collect())->isEmpty()): ?> disabled <?php endif; ?>>
                            <option value=""><?php echo e(__('calendar.todo_user_placeholder')); ?></option>
                            <?php $__currentLoopData = $assignableUsers ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($user->id); ?>"><?php echo e($user->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-title"><?php echo e(__('calendar.todo_title')); ?></label>
                        <input type="text"
                               id="edit-todo-title"
                               name="title"
                               class="form-control"
                               required
                               maxlength="255"
                               placeholder="<?php echo e(__('calendar.todo_title_placeholder')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-description"><?php echo e(__('calendar.todo_description')); ?></label>
                        <textarea id="edit-todo-description"
                                  name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="<?php echo e(__('calendar.todo_description_placeholder')); ?>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-time"><?php echo e(__('calendar.todo_time')); ?></label>
                        <input type="time"
                               id="edit-todo-time"
                               name="time"
                               class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="edit-todo-urgent"
                               name="is_urgent"
                               value="1">
                        <label class="form-check-label" for="edit-todo-urgent"><?php echo e(__('calendar.todo_urgent')); ?></label>
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="edit-todo-completed"
                               name="is_completed"
                               value="1">
                        <label class="form-check-label" for="edit-todo-completed"><?php echo e(__('calendar.todo_completed')); ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('calendar.modal_close')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('calendar.modal_save')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/calendar/show_day.blade.php ENDPATH**/ ?>