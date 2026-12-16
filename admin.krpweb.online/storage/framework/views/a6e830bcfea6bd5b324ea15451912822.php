<?php $__env->startSection('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">
                    <?php if(isset($pendingApproval) && $pendingApproval): ?>
                        <?php echo e(__('menu.pending_keywords_title')); ?>

                    <?php else: ?>
                        <?php echo e(__('menu.keywords_title')); ?>

                    <?php endif; ?>
                </h3>
                <div class="d-flex align-items-center gap-2">
                    <?php if(isset($pendingApproval) && $pendingApproval): ?>
                        <a href="<?php echo e(route('keywords.index')); ?>" class="btn btn-secondary">
                            <i class="icon-cross"></i> <?php echo e(__('products.remove_filter')); ?>

                        </a>
                    <?php endif; ?>
                    <?php if(!isset($pendingApproval) || !$pendingApproval): ?>
                        <a href="<?php echo e(route('keywords.index', ['pending' => 1])); ?>" class="btn btn-warning">
                            <i class="icon-clock"></i> <?php echo e(__('menu.pending_keywords_filter_btn')); ?>

                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#keywordCreateModal">
                        <i class="icon-plus"></i> <?php echo e(__('menu.new_keyword')); ?>

                    </button>
                </div>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    <?php if(session('success')): ?>
                        <div class="alert alert-success" role="alert">
                            <?php echo e(session('success')); ?>

                        </div>
                    <?php endif; ?>

                    <?php if(session('error')): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo e(session('error')); ?>

                        </div>
                    <?php endif; ?>
 

                    <div class="table-responsive">
                        <table id="keywords-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th><?php echo e(__('menu.keyword_name')); ?></th>
                                    <th><?php echo e(__('menu.keyword_slug')); ?></th>
                                    <th><?php echo e(__('menu.keyword_approved')); ?></th>
                                    <th><?php echo e(__('menu.creation_date')); ?></th>
                                    <th>#</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $keywords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $keyword): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($keyword->name); ?></td>
                                        <td><?php echo e($keyword->slug); ?></td>
                                        <td>
                                            <button type="button" 
                                                    class="btn btn-sm <?php echo e($keyword->approved == 1 ? 'btn-success' : 'btn-warning'); ?>" 
                                                    title="<?php echo e($keyword->approved == 1 ? __('menu.keyword_approved') : __('menu.keyword_not_approved')); ?>" 
                                                    onclick="toggleApproved(<?php echo e($keyword->id); ?>)">
                                                <i class="icon-<?php echo e($keyword->approved == 1 ? 'check' : 'close'); ?>"></i>
                                                <?php echo e($keyword->approved == 1 ? __('menu.keyword_approved') : __('menu.keyword_not_approved')); ?>

                                            </button>
                                        </td>
                                        <td><?php echo e($keyword->created_at->format('d.m.Y H:i')); ?></td>
                                        <td class="text-nowrap">
                                            <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('menu.delete')); ?>" onclick="deleteKeyword(<?php echo e($keyword->id); ?>)">
                                                <i class="icon-trash"></i>
                                            </button>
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
</div>

<!-- Keyword Create Modal -->
<div class="modal fade" id="keywordCreateModal" tabindex="-1" aria-labelledby="keywordCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="keywordCreateModalLabel"><?php echo e(__('menu.new_keyword')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="keywordCreateForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="keyword_name" class="form-control-label"><b><?php echo e(__('menu.keyword_name')); ?></b></label>
                        <input type="text" class="form-control" id="keyword_name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('menu.cancel')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('menu.save')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>
<script>
    function deleteKeyword(id) {
        Swal.fire({
            title: '<?php echo e(__('menu.keyword_delete_confirm')); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('menu.yes')); ?>',
            cancelButtonText: '<?php echo e(__('menu.no')); ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                // DELETE request gönder
                $.ajax({
                    url: '<?php echo e(route("keywords.destroy", ":id")); ?>'.replace(':id', id),
                    type: 'POST',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: '<?php echo e(__('menu.keyword_deleted')); ?>',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errorMessage = '<?php echo e(__('menu.keyword_delete_error')); ?>';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('menu.keyword_delete_error')); ?>',
                            text: errorMessage
                        });
                    }
                });
            }
        });
    }

    function toggleApproved(id) {
        Swal.fire({
            title: '<?php echo e(__('menu.keyword_toggle_approve_confirm_title')); ?>',
            text: '<?php echo e(__('menu.keyword_toggle_approve_confirm_text')); ?>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('menu.yes')); ?>',
            cancelButtonText: '<?php echo e(__('menu.no')); ?>'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '<?php echo e(route("keywords.toggle-approved", ":id")); ?>'.replace(':id', id),
                type: 'POST',
                data: {
                    _token: '<?php echo e(csrf_token()); ?>'
                },
                success: function(response) {
                    if (response.status === 'successfull') {
                        Swal.fire({
                            icon: 'success',
                            title: '<?php echo e(__('menu.keyword_updated')); ?>',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('menu.keyword_update_error')); ?>',
                            text: response.message || '<?php echo e(__('menu.keyword_update_error')); ?>'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = '<?php echo e(__('menu.keyword_update_error')); ?>';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('menu.keyword_update_error')); ?>',
                        text: errorMessage
                    });
                }
            });
        });
    }

    $(document).ready(function () {
        $('#keywords-table').DataTable({
            "language": {
                "url": "<?php echo e(url('/files/Turkish.json')); ?>"
            },
            "order": [[0, "desc"]]
        });

        // Keyword Create Form Submit
        $('#keywordCreateForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = {
                name: $('#keyword_name').val(),
                _token: '<?php echo e(csrf_token()); ?>'
            };

            $.ajax({
                url: '<?php echo e(route("keywords.store")); ?>',
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success === true || response.status === 'successfull') {
                        // Modal'ı kapat
                        if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                            jQuery('#keywordCreateModal').modal('hide');
                        } else {
                            // Vanilla JS ile modal kapat
                            const modal = document.getElementById('keywordCreateModal');
                            if (modal) {
                                modal.style.display = 'none';
                                modal.classList.remove('show', 'in');
                                modal.setAttribute('aria-hidden', 'true');
                                document.body.classList.remove('modal-open');
                                const backdrop = document.querySelector('.modal-backdrop');
                                if (backdrop) {
                                    backdrop.remove();
                                }
                            }
                        }
                        
                        Swal.fire({
                            icon: 'success',
                            title: '<?php echo e(__('menu.keyword_created')); ?>',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('menu.keyword_update_error')); ?>',
                            text: response.message || '<?php echo e(__('menu.keyword_update_error')); ?>'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = '<?php echo e(__('menu.keyword_update_error')); ?>';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('menu.keyword_update_error')); ?>',
                        text: errorMessage
                    });
                }
            });
        });

        // Reset form when modal is closed
        $('#keywordCreateModal').on('hidden.bs.modal', function () {
            $('#keywordCreateForm')[0].reset();
            $('#keyword_name').removeClass('is-invalid');
            $('.invalid-feedback').text('');
        });
    });

  
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/keywords.blade.php ENDPATH**/ ?>