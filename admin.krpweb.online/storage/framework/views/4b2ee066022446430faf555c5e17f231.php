<?php $__env->startSection('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0"><?php echo e(__('menu.task')); ?></h3>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#todoAddModal">
                    <i class="bi bi-plus-lg"></i> <?php echo e(__('calendar.add_todo')); ?>

                </button>
            </div>
            <div class="card-body">
                <?php if(session('success')): ?>
                    <div class="alert alert-success alert-dismissible" role="alert">
                        <?php echo e(session('success')); ?>

                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                    <div class="alert alert-danger alert-dismissible" role="alert">
                        <?php echo e(session('error')); ?>

                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <?php if($assignableUsers->isNotEmpty()): ?>
                <form method="GET" action="<?php echo e(route('todo.index')); ?>" id="todo-user-filter-form" class="mb-3">
                    <div class="row align-items-end mb-2">
                        <div class="col-md-2">
                            <label for="filter-user-id" class="form-label"><?php echo e(__('calendar.todo_user')); ?></label>
                            <select name="user_id" id="filter-user-id" class="form-control">
                                <option value=""><?php echo e(__('content.all')); ?></option>
                                <?php $__currentLoopData = $assignableUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($user->id); ?>" <?php echo e((string)($selectedUserId ?? '') === (string)$user->id ? 'selected' : ''); ?>><?php echo e($user->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="filter-status" class="form-label"><?php echo e(__('calendar.todo_status_label')); ?></label>
                            <select name="status" id="filter-status" class="form-control">
                                <option value="" <?php echo e(($selectedStatus ?? '') === '' ? 'selected' : ''); ?>><?php echo e(__('calendar.todo_status_all')); ?></option>
                                <option value="pending" <?php echo e(($selectedStatus ?? '') === 'pending' ? 'selected' : ''); ?>><?php echo e(__('calendar.todo_status_pending')); ?></option>
                                <option value="completed" <?php echo e(($selectedStatus ?? '') === 'completed' ? 'selected' : ''); ?>><?php echo e(__('calendar.todo_status_completed')); ?></option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="filter-date-after" class="form-label"><?php echo e(__('calendar.todo_date_after')); ?></label>
                            <input type="date" name="date_after" id="filter-date-after" class="form-control" value="<?php echo e($selectedDateAfter ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="filter-date-before" class="form-label"><?php echo e(__('calendar.todo_date_before')); ?></label>
                            <input type="date" name="date_before" id="filter-date-before" class="form-control" value="<?php echo e($selectedDateBefore ?? ''); ?>">
                        </div>
                      
                    </div>
                    <div class="row align-items-end">
                     
                        <div class="col-md-2 ml-2">
                            <div class="form-group mb-0">
                                <label class="form-label d-block"><?php echo e(__('calendar.todo_urgent_only')); ?></label>
                                <label class="switch switch-sm switch-primary mb-0">
                                    <input type="checkbox" name="urgent" id="filter-urgent" value="1" <?php echo e(!empty($selectedUrgent) ? 'checked' : ''); ?>>
                                    <span class="switch-slider"></span>
                                </label>
                            </div>
                        </div>
                         <div class="col-md-2 d-flex align-items-end">
                          <label for="filter-date-after" class="form-label">&nbsp;</label><br>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> <?php echo e(__('calendar.todo_search_btn')); ?>

                            </button>
                        </div>
                    </div>
                </form>
                <?php endif; ?>

                <div class="table-responsive">
                    <table id="todos-table" class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th><?php echo e(__('content.start_date')); ?></th>
                                 
                                <th><?php echo e(__('calendar.todo_title')); ?></th>
                                <th><?php echo e(__('calendar.todo_user')); ?></th>
                                <th><?php echo e(__('calendar.todo_description')); ?></th>
                                <th><?php echo e(__('calendar.todo_urgent')); ?></th>
                                <th><?php echo e(__('calendar.todo_completed')); ?></th>
                                <th>#</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $todos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $todo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $dateObj = $todo->date ? \Carbon\Carbon::parse($todo->date) : null;
                                    $isCompleted = !is_null($todo->is_completed);
                                ?>
                                <tr data-todo-id="<?php echo e($todo->id); ?>">
                                    <td><?php echo e($dateObj ? $dateObj->format('d.m.Y') : '-'); ?><br>
                                        <?php echo e($todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : '-'); ?>

                                    </td>
                                    
                                    <td><?php echo e($todo->title); ?></td>
                                    <td><?php echo e($todoUsers[$todo->user_id ?? 0] ?? '-'); ?></td>
                                    <td><?php echo e(\Str::limit($todo->description, 40)); ?></td>
                                    <td>
                                        <?php if($todo->is_urgent): ?>
                                            <i class="bi bi-exclamation-triangle-fill text-danger" title="<?php echo e(__('calendar.todo_urgent')); ?>"></i>
                                            <span class="badge badge-danger"><?php echo e(__('calendar.todo_urgent')); ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($isCompleted): ?>
                                            <span class="badge badge-success"><?php echo e(__('calendar.todo_completed')); ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?php echo e(__('calendar.pending')); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-info todo-edit-btn"
                                                data-todo-id="<?php echo e($todo->id); ?>"
                                                data-todo-date="<?php echo e($dateObj ? $dateObj->format('Y-m-d') : ''); ?>"
                                                data-todo-time="<?php echo e($todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : ''); ?>"
                                                data-todo-title="<?php echo e($todo->title); ?>"
                                                data-todo-description="<?php echo e($todo->description); ?>"
                                                data-todo-user-id="<?php echo e($todo->user_id); ?>"
                                                data-todo-urgent="<?php echo e($todo->is_urgent ? '1' : '0'); ?>"
                                                data-todo-completed="<?php echo e($isCompleted ? '1' : '0'); ?>"
                                                data-todo-update-url="<?php echo e(route('todo.todos.update', $todo)); ?>"
                                                title="<?php echo e(__('calendar.todo_detail')); ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <?php if(!$isCompleted): ?>
                                            <form action="<?php echo e(route('todo.todos.complete', $todo)); ?>" method="POST" class="d-inline todo-complete-form" data-todo-id="<?php echo e($todo->id); ?>" onsubmit="return completeTodo(this, event);">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="redirect" value="todo">
                                                <button type="submit" class="btn btn-sm btn-success" id="complete_button_todo_<?php echo e($todo->id); ?>"
                                                 title="<?php echo e(__('calendar.todo_complete')); ?>">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?php echo e(route('todo.todos.destroy', $todo)); ?>"
                                         method="POST" class="d-inline todo-delete-form" onsubmit="return deleteTodo(this, event);">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <input type="hidden" name="redirect" value="todo">
                                            <button type="submit" id="delete_button_todo_<?php echo e($todo->id); ?>"
                                            class="btn btn-sm btn-danger" title="<?php echo e(__('calendar.todo_delete')); ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="todoAddModal" tabindex="-1" role="dialog" aria-labelledby="todoAddModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="todoAddModalLabel"><?php echo e(__('calendar.add_todo')); ?></h5>
                <button type="button" class="close todo-modal-close" data-dismiss="modal" data-modal-id="todoAddModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="todo-add-form" method="POST" action="<?php echo e(route('todo.todos.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="add-todo-date"><?php echo e(__('content.start_date')); ?></label>
                        <input type="date" id="add-todo-date" name="date" class="form-control" value="<?php echo e(date('Y-m-d')); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="add-todo-user-id"><?php echo e(__('calendar.todo_user')); ?></label>
                        <select id="add-todo-user-id" name="user_id" class="form-control" required>
                            <option value=""><?php echo e(__('calendar.todo_user_placeholder')); ?></option>
                            <?php $__currentLoopData = $assignableUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($user->id); ?>"><?php echo e($user->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="add-todo-title"><?php echo e(__('calendar.todo_title')); ?></label>
                        <input type="text" id="add-todo-title" name="title" class="form-control" required maxlength="255" placeholder="<?php echo e(__('calendar.todo_title_placeholder')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="add-todo-description"><?php echo e(__('calendar.todo_description')); ?></label>
                        <textarea id="add-todo-description" name="description" class="form-control" rows="3" placeholder="<?php echo e(__('calendar.todo_description_placeholder')); ?>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="add-todo-time"><?php echo e(__('calendar.todo_time')); ?></label>
                        <input type="time" id="add-todo-time" name="time" class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox" class="form-check-input" id="add-todo-urgent" name="is_urgent" value="1">
                        <label class="form-check-label" for="add-todo-urgent"><?php echo e(__('calendar.todo_urgent')); ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary todo-modal-close" data-dismiss="modal" data-modal-id="todoAddModal"><?php echo e(__('calendar.modal_close')); ?></button>
                    <button type="button" id="submit_button_todo_add" class="btn btn-primary" onclick="submitTodoAddForm()">
                        <span id="submit_text_todo_add"><?php echo e(__('calendar.modal_save')); ?></span>
                        <span id="submit_loading_todo_add" style="display: none;">
                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('menu.loading')); ?>

                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="todoEditModal" tabindex="-1" role="dialog" aria-labelledby="todoEditModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="todoEditModalLabel"><?php echo e(__('calendar.todo_detail')); ?></h5>
                <button type="button" class="close todo-modal-close" data-dismiss="modal" data-modal-id="todoEditModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="todoEditForm" method="POST" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <input type="hidden" name="redirect" value="todo">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-todo-date"><?php echo e(__('content.start_date')); ?></label>
                        <input type="date" id="edit-todo-date" name="date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-user-id"><?php echo e(__('calendar.todo_user')); ?></label>
                        <select id="edit-todo-user-id" name="user_id" class="form-control" required>
                            <option value=""><?php echo e(__('calendar.todo_user_placeholder')); ?></option>
                            <?php $__currentLoopData = $assignableUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($user->id); ?>"><?php echo e($user->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-title"><?php echo e(__('calendar.todo_title')); ?></label>
                        <input type="text" id="edit-todo-title" name="title" class="form-control" required maxlength="255" placeholder="<?php echo e(__('calendar.todo_title_placeholder')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-description"><?php echo e(__('calendar.todo_description')); ?></label>
                        <textarea id="edit-todo-description" name="description" class="form-control" rows="3" placeholder="<?php echo e(__('calendar.todo_description_placeholder')); ?>"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-time"><?php echo e(__('calendar.todo_time')); ?></label>
                        <input type="time" id="edit-todo-time" name="time" class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox" class="form-check-input" id="edit-todo-urgent" name="is_urgent" value="1">
                        <label class="form-check-label" for="edit-todo-urgent"><?php echo e(__('calendar.todo_urgent')); ?></label>
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox" class="form-check-input" id="edit-todo-completed" name="is_completed" value="1">
                        <label class="form-check-label" for="edit-todo-completed"><?php echo e(__('calendar.todo_completed')); ?></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary todo-modal-close" data-dismiss="modal" data-modal-id="todoEditModal"><?php echo e(__('calendar.modal_close')); ?></button>
                    <button type="button" id="submit_button_todo_edit" class="btn btn-primary" onclick="submitTodoEditForm()">
                        <span id="submit_text_todo_edit"><?php echo e(__('calendar.modal_save')); ?></span>
                        <span id="submit_loading_todo_edit" style="display: none;">
                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('menu.loading')); ?>

                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('assets/js/jquery3.7.1.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/saveV3.js')); ?>" type="text/javascript"></script>
<script>
$(document).ready(function () {
    $('#todos-table').DataTable({
        language: { url: "<?php echo e(url('/files/Turkish.json')); ?>" },
        order: [[0, 'desc'], [1, 'desc']],
        pageLength: 25
    });

    // onchange kaldırıldı; arama sadece "Ara" butonu ile yapılıyor

    // Modal kapat (jQuery/Bootstrap uyumlu)
    $(document).on('click', '.todo-modal-close', function () {
        var modalId = $(this).data('modal-id');
        if (!modalId) return;
        var modalEl = document.getElementById(modalId);
        if (!modalEl) return;
        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
            jQuery(modalEl).modal('hide');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        } else {
            modalEl.style.display = 'none';
            modalEl.classList.remove('show', 'in');
        }
    });

    // Düzenle butonu: modali doldur ve aç (jQuery modal veya Bootstrap 5 uyumlu)
    $(document).on('click', '.todo-edit-btn', function () {
        var btn = $(this);
        $('#edit-todo-date').val(btn.data('todo-date'));
        $('#edit-todo-time').val(btn.data('todo-time') || '');
        $('#edit-todo-title').val(btn.data('todo-title'));
        $('#edit-todo-description').val(btn.data('todo-description') || '');
        $('#edit-todo-user-id').val(btn.data('todo-user-id') || '');
        $('#edit-todo-urgent').prop('checked', btn.data('todo-urgent') === 1);
        $('#edit-todo-completed').prop('checked', btn.data('todo-completed') === 1);
        $('#todoEditForm').attr('action', btn.data('todo-update-url'));
        var modalEl = document.getElementById('todoEditModal');
        if (modalEl) {
            if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                jQuery(modalEl).modal('show');
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.show();
            } else {
                modalEl.style.display = 'block';
                modalEl.classList.add('in');
            }
        }
    });

});

// Sadece tıklanan butona spinning ekler (id ile)
function setButtonSpinning(btnId) {
    var btn = $('#' + btnId);
    if (btn.length) {
        btn.data('original-html', btn.html()).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
    }
}
// Spinning kaldırır; Vazgeç seçildiğinde kendi ikonu geri gelir (complete: check, delete: trash)
function removeButtonSpinning(btnId,icon) {
    var btn = $('#' + btnId);
    if (!btn.length) return;
 
    btn.prop('disabled', false).html('<i class="bi '+icon+'"></i>');
}

function completeTodo(form, e) {
    if (e) e.preventDefault();
    var formEl = form;
    var btn = $(formEl).find('button[type="submit"]');
    var btnId = btn.attr('id');
    if (!btnId) return false;
    setButtonSpinning(btnId);
    Swal.fire({
        title: '<?php echo e(__('calendar.todo_complete_confirm_title')); ?>',
        text: '<?php echo e(__('calendar.todo_complete_confirm_text')); ?>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<?php echo e(__('calendar.todo_complete_confirm_yes')); ?>',
        cancelButtonText: '<?php echo e(__('calendar.todo_complete_confirm_no')); ?>'
    }).then(function (result) {
        if (result.isConfirmed) {
            formEl.submit();
        } else {
            removeButtonSpinning(btnId,'bi-check-lg');
        }
    });
    return false;
}

function deleteTodo(form, e) {
    if (e) e.preventDefault();
    var formEl = form;
    var btn = $(formEl).find('button[type="submit"]');
    var btnId = btn.attr('id');
    if (!btnId) return false;
    setButtonSpinning(btnId);
    Swal.fire({
        title: '<?php echo e(__('calendar.todo_delete_confirm_title')); ?>',
        text: '<?php echo e(__('calendar.todo_delete_confirm_text')); ?>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: '<?php echo e(__('calendar.todo_delete_confirm_yes')); ?>',
        cancelButtonText: '<?php echo e(__('calendar.todo_delete_confirm_no')); ?>'
    }).then(function (result) {
        if (result.isConfirmed) {
            formEl.submit();
        } else {
            removeButtonSpinning(btnId,'bi-trash');
        }
    });
    return false;
}


// saveV3 ile yeni görev ekleme
function submitTodoAddForm() {
    $('.border-danger').removeClass('border-danger');
    var date = $('#add-todo-date').val();
    if (!date || date === '') {
        $('#add-todo-date').addClass('border-danger').focus();
        Swal.fire({ icon: 'error', text: '<?php echo e(__('calendar.todo_required_date')); ?>' });
        return;
    }
    var userId = $('#add-todo-user-id').val();
    if (!userId || userId === '') {
        $('#add-todo-user-id').addClass('border-danger').focus();
        Swal.fire({ icon: 'error', text: '<?php echo e(__('calendar.todo_required_user')); ?>' });
        return;
    }
    var title = $('#add-todo-title').val().trim();
    if (title === '') {
        $('#add-todo-title').addClass('border-danger').focus();
        Swal.fire({ icon: 'error', text: '<?php echo e(__('calendar.todo_required_title')); ?>' });
        return;
    }
    var formData = new FormData(document.getElementById('todo-add-form'));
    var route = '<?php echo e(route('todo.todos.store')); ?>';
    var reloadUrl = '<?php echo e(route('todo.index')); ?>';
    save(formData, route, 'todo-add-form', 'submit_button_todo_add', reloadUrl);
}

// saveV3 ile görev güncelleme
function submitTodoEditForm() {
    $('.border-danger').removeClass('border-danger');
    var userId = $('#edit-todo-user-id').val();
    if (!userId || userId === '') {
        $('#edit-todo-user-id').addClass('border-danger').focus();
        Swal.fire({ icon: 'error', text: '<?php echo e(__('calendar.todo_required_user')); ?>' });
        return;
    }
    var title = $('#edit-todo-title').val().trim();
    if (title === '') {
        $('#edit-todo-title').addClass('border-danger').focus();
        Swal.fire({ icon: 'error', text: '<?php echo e(__('calendar.todo_required_title')); ?>' });
        return;
    }
    var formData = new FormData(document.getElementById('todoEditForm'));
    var route = $('#todoEditForm').attr('action');
    var reloadUrl = '<?php echo e(route('todo.index')); ?>';
    save(formData, route, 'todoEditForm', 'submit_button_todo_edit', reloadUrl);
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/calendar/todo_list.blade.php ENDPATH**/ ?>