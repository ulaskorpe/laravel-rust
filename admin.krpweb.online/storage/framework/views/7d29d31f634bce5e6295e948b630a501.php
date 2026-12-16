<?php $__env->startSection('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><?php echo e(__('messages.title')); ?></h3>
            
                <a href="#" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#composeMessageModal">
                    <i class="bi bi-plus-lg"></i> <?php echo e(__('messages.new_message')); ?>

                </a>
            </div>
            <div class="card-body">
                <ul class="nav nav-tabs" id="inboxTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active" id="incoming-tab" data-toggle="tab" href="#incoming" role="tab">
                            <?php echo e(__('messages.incoming')); ?> (<?php echo e($incoming->count()); ?>)
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="outgoing-tab" data-toggle="tab" href="#outgoing" role="tab">
                            <?php echo e(__('messages.outgoing')); ?> (<?php echo e($outgoing->count()); ?>)
                        </a>
                    </li>
                </ul>

                <div class="tab-content mt-3" id="inboxTabsContent">
                    
                    <div class="tab-pane fade show in active" id="incoming" role="tabpanel">
                        <div class="table-responsive">
                            <table id="incoming-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th><?php echo e(__('messages.from')); ?></th>
                                        <th><?php echo e(__('messages.subject')); ?></th>
                                        <th><?php echo e(__('messages.read')); ?></th>
                                        <th><?php echo e(__('messages.date')); ?></th>
                                        <th>#</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $incoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <?php
                                            $isRead = !is_null($msg->is_read);
                                            $isSystemMessage = ($msg->from_user_id == 0 || $msg->from_user_id === '0') && $msg->system_message;
                                            $fromLabel = $isSystemMessage ? __('messages.system_message') : ($msg->fromUser ? $msg->fromUser->name : '-');
                                        ?>
                                        <tr class="<?php echo e($isRead ? '' : 'table-warning'); ?>">
                                            <td><?php if($isSystemMessage): ?><span class="text-danger"><?php echo e($fromLabel); ?></span><?php else: ?><?php echo e($fromLabel); ?><?php endif; ?></td>
                                            <td><?php echo e(\Str::limit($msg->subject ?? $msg->message, 50)); ?></td>
                                            <td>
                                                <?php if($isRead): ?>
                                                    <i class="bi bi-check-circle-fill text-success" title="<?php echo e(__('messages.read')); ?>"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-circle text-muted" title="<?php echo e(__('messages.unread')); ?>"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($msg->created_at ? $msg->created_at->format('d.m.Y H:i') : '-'); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info btn-view-message" title="<?php echo e(__('messages.view')); ?>"
                                                    data-subject="<?php echo e($msg->subject); ?>"
                                                    data-message="<?php echo e($msg->message); ?>"
                                                    data-from="<?php echo e($fromLabel); ?>"
                                                    data-reply-user-id="<?php echo e($msg->from_user_id); ?>"
                                                    data-reply-user-name="<?php echo e($msg->fromUser ? $msg->fromUser->name : '-'); ?>"
                                                    data-date="<?php echo e($msg->created_at ? $msg->created_at->format('d.m.Y H:i') : '-'); ?>"
                                                    data-is-read="<?php echo e($isRead ? '1' : '0'); ?>"
                                                    data-msg-id="<?php echo e($msg->id); ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger btn-delete-message" title="Sil"
                                                    data-msg-id="<?php echo e($msg->id); ?>"
                                                    data-box="incoming">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted"><?php echo e(__('messages.no_incoming')); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    
                    <div class="tab-pane fade" id="outgoing" role="tabpanel">
                        <div class="table-responsive">
                            <table id="outgoing-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th><?php echo e(__('messages.to')); ?></th>
                                        <th><?php echo e(__('messages.subject')); ?></th>
                                        <th><?php echo e(__('messages.read')); ?></th>
                                        <th><?php echo e(__('messages.date')); ?></th>
                                        <th>#</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $outgoing; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $msg): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <?php $isRead = !is_null($msg->is_read); ?>
                                        <tr class="<?php echo e($isRead ? '' : 'table-warning'); ?>">
                                            <td><?php echo e($msg->toUser ? $msg->toUser->name : '-'); ?></td>
                                            <td><?php echo e(\Str::limit($msg->subject ?? $msg->message, 50)); ?></td>
                                            <td>
                                                <?php if($isRead): ?>
                                                    <i class="bi bi-check-circle-fill text-success" title="<?php echo e(__('messages.read')); ?>"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-circle text-muted" title="<?php echo e(__('messages.unread')); ?>"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($msg->created_at ? $msg->created_at->format('d.m.Y H:i') : '-'); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info btn-view-message" title="<?php echo e(__('messages.view')); ?>"
                                                    data-subject="<?php echo e($msg->subject); ?>"
                                                    data-message="<?php echo e($msg->message); ?>"
                                                    data-from="<?php echo e($msg->fromUser ? $msg->fromUser->name : '-'); ?>"
                                                    data-to="<?php echo e($msg->toUser ? $msg->toUser->name : '-'); ?>"
                                                    data-reply-user-id="<?php echo e($msg->to_user_id); ?>"
                                                    data-reply-user-name="<?php echo e($msg->toUser ? $msg->toUser->name : '-'); ?>"
                                                    data-date="<?php echo e($msg->created_at ? $msg->created_at->format('d.m.Y H:i') : '-'); ?>"
                                                    data-msg-id="<?php echo e($msg->id); ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger btn-delete-message" title="Sil"
                                                    data-msg-id="<?php echo e($msg->id); ?>"
                                                    data-box="outgoing">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted"><?php echo e(__('messages.no_outgoing')); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="composeMessageModal" tabindex="-1" role="dialog" aria-labelledby="composeMessageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="composeMessageModalLabel"><?php echo e(__('messages.new_message')); ?></h5>
                <button type="button" class="close todo-modal-close" data-dismiss="modal" data-modal-id="composeMessageModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="inbox_compose_form" method="POST" action="<?php echo e(route('inbox.store')); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="compose_to_user_id"><span class="text-danger">*</span> <?php echo e(__('messages.to')); ?></label>
                        <select name="to_user_id" id="compose_to_user_id" class="form-control" required>
                            <option value=""><?php echo e(__('messages.select_user')); ?></option>
                            <?php $__currentLoopData = ($composeUsers ?? collect()); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($u->id); ?>"><?php echo e($u->name); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="compose_subject"><span class="text-danger">*</span> <?php echo e(__('messages.subject')); ?></label>
                        <input type="text" name="subject" id="compose_subject" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="compose_message"><span class="text-danger">*</span> <?php echo e(__('messages.message')); ?></label>
                        <textarea name="message" id="compose_message" class="form-control" rows="4" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary todo-modal-close" data-dismiss="modal" data-modal-id="composeMessageModal"><?php echo e(__('messages.close')); ?></button>
                    <button type="submit" id="submit_button_inbox_compose" class="btn btn-primary">
                        <span id="submit_text_inbox_compose"><?php echo e(__('messages.send')); ?></span>
                        <span id="submit_loading_inbox_compose" style="display: none;"><i class="icon-spinner icon-spin"></i> <?php echo e(__('messages.send')); ?>...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<div class="modal fade" id="messageDetailModal" tabindex="-1" role="dialog" aria-labelledby="messageDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageDetailModalLabel"><?php echo e(__('messages.detail')); ?></h5>
                <button type="button" class="close todo-modal-close" data-dismiss="modal" data-modal-id="messageDetailModal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('messages.from')); ?>:</strong></td>
                        <td id="modal_from"></td>
                    </tr>
                    <tr id="modal_to_row">
                        <td style="width: 20%"><strong><?php echo e(__('messages.to')); ?>:</strong></td>
                        <td id="modal_to"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('messages.subject')); ?>:</strong></td>
                        <td id="modal_subject"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('messages.date')); ?>:</strong></td>
                        <td id="modal_date"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('messages.message')); ?>:</strong></td>
                        <td id="modal_message" style="white-space: pre-wrap;"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-reply-from-modal" id="modal_reply_button" style="display: none;">
                    <i class="icon-mail-reply"></i> <?php echo e(__('messages.reply')); ?>

                </button>
                <button type="button" class="btn btn-secondary todo-modal-close" data-dismiss="modal" data-modal-id="messageDetailModal"><?php echo e(__('messages.close')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('assets/js/jquery3.7.1.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/saveV3.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>
<script>
$(document).ready(function () {
    function closeModalById(modalId) {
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
            jQuery('body').removeClass('modal-open');
            jQuery('.modal-backdrop').remove();
        }
    }

    function showModalById(modalId) {
        var modalEl = document.getElementById(modalId);
        if (!modalEl) return;
        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
            jQuery(modalEl).modal('show');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var instance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            instance.show();
        } else {
            modalEl.style.display = 'block';
            modalEl.classList.add('show', 'in');
            jQuery('body').addClass('modal-open');
            if (!jQuery('.modal-backdrop').length) {
                jQuery('body').append('<div class="modal-backdrop fade in show"></div>');
            }
        }
    }

    // Ensure first tab is visible across Bootstrap variants.
    if (typeof $.fn.tab === 'function') {
        $('#incoming-tab').tab('show');
    }

    if ($('#incoming-table tbody td[colspan]').length === 0) {
        $('#incoming-table').DataTable({
            language: { url: "<?php echo e(url('/files/Turkish.json')); ?>" },
            order: [[3, 'desc']],
            pageLength: 25
        });
    }
    if ($('#outgoing-table tbody td[colspan]').length === 0) {
        $('#outgoing-table').DataTable({
            language: { url: "<?php echo e(url('/files/Turkish.json')); ?>" },
            order: [[3, 'desc']],
            pageLength: 25
        });
    }

    $(document).on('click', '.btn-view-message', function () {
        var btn = $(this);
        $('#modal_from').text(btn.data('from') || '-');
        $('#modal_to').text(btn.data('to') || '-');
        $('#modal_subject').text(btn.data('subject') || '-');
        $('#modal_message').text(btn.data('message') || '-');
        $('#modal_date').text(btn.data('date') || '-');
        if (btn.data('to') !== undefined && btn.data('to') !== '') {
            $('#modal_to_row').show();
        } else {
            $('#modal_to_row').hide();
        }

        var replyUserId = btn.data('reply-user-id');
        var replyUserName = btn.data('reply-user-name') || '';
        if (replyUserId) {
            $('#modal_reply_button')
                .data('reply-user-id', replyUserId)
                .data('reply-user-name', replyUserName)
                .data('reply-subject', btn.data('subject') || '')
                .show();
        } else {
            $('#modal_reply_button')
                .removeData('reply-user-id')
                .removeData('reply-user-name')
                .removeData('reply-subject')
                .hide();
        }

        var msgId = btn.data('msg-id');
        if (msgId) {
            var markReadUrl = "<?php echo e(route('inbox.messages.mark-read', ['message_id' => 0])); ?>".replace('/0', '/' + msgId);
            $.ajax({
                url: markReadUrl,
                type: 'GET',
                success: function () {
                    var $row = btn.closest('tr');
                    $row.removeClass('table-warning');
                    $row.find('td:eq(2)').html('<i class="bi bi-check-circle-fill text-success" title="<?php echo e(__('messages.read')); ?>"></i>');
                }
            });
        }
        var modalEl = document.getElementById('messageDetailModal');
        if (modalEl) showModalById('messageDetailModal');
    });

    $(document).on('click', '#modal_reply_button', function () {
        var replyUserId = $(this).data('reply-user-id');
        var replyUserName = $(this).data('reply-user-name') || '';
        var replySubject = $(this).data('reply-subject') || '';
        if (!replyUserId) return;

        var $toSelect = $('#compose_to_user_id');
        var existingOption = $toSelect.find('option[value="' + replyUserId + '"]');
        if (!existingOption.length) {
            Swal.fire({
                icon: 'warning',
                title: 'Uyarı',
                text: 'Bu kullanıcıya yanıt gönderme yetkiniz yok.'
            });
            return;
        }

        $toSelect.val(String(replyUserId)).trigger('change');
        if (replySubject && !$('#compose_subject').val()) {
            var normalized = String(replySubject);
            $('#compose_subject').val(/^re:/i.test(normalized) ? normalized : ('Re: ' + normalized));
        }

        closeModalById('messageDetailModal');
        showModalById('composeMessageModal');
    });

    $(document).on('click', '.btn-delete-message', function () {
        var msgId = $(this).data('msg-id');
        var box = $(this).data('box');
        var deleteUrl = "<?php echo e(route('inbox.messages.delete', ['message_id' => '__ID__', 'box' => '__BOX__'])); ?>"
            .replace('__ID__', msgId)
            .replace('__BOX__', box);

        Swal.fire({
            title: 'Mesaj silinecek, emin misiniz?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: deleteUrl,
                type: 'POST',
                data: {
                    _token: '<?php echo e(csrf_token()); ?>'
                },
                success: function () {
                    Swal.fire({
                        icon: 'success',
                        title: 'Başarılı',
                        text: 'Mesaj silindi.',
                        timer: 1200,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                },
                error: function () {
                    Swal.fire({
                        icon: 'error',
                        title: 'Hata',
                        text: 'Mesaj silinirken bir hata oluştu.'
                    });
                }
            });
        });
    });

    $(document).on('click', '.todo-modal-close', function () {
        var modalId = $(this).data('modal-id');
        if (!modalId) return;
        closeModalById(modalId);
    });

    // Yeni mesaj formu saveV3 ile gönder
    $('#inbox_compose_form').on('submit', function (e) {
        e.preventDefault();
        var formData = new FormData(this);
        save(formData, "<?php echo e(route('inbox.store')); ?>", 'inbox_compose_form', 'submit_button_inbox_compose', '');
        return false;
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/inbox/index.blade.php ENDPATH**/ ?>