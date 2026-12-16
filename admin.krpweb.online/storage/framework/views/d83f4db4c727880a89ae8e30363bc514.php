<div class="row">
    <div class="col-md-12">
        
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0"><?php echo e(__('content.add_keywords')); ?></h5>
                <?php if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2)): ?>
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#keywordCreateModal">
                    <i class="icon-plus"></i> <?php echo e(__('content.new_keyword')); ?>

                </button>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="keywords_select" class="form-control-label"><b><?php echo e(__('content.keywords')); ?></b></label>
                    <select id="keywords_select" name="keyword_ids[]" class="form-control" multiple style="width: 100%;">
                        <?php $__currentLoopData = $allKeywords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $keyword): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($keyword->id); ?>">
                                <?php echo e($keyword->name); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <small class="form-text text-muted"><?php echo e(__('content.select_keywords_help')); ?></small>
                </div>
                <button type="button" id="add-keywords-btn" class="btn btn-success" onclick="addKeywords()">
                    <i class="icon-plus" id="add-icon"></i> <span id="add-text"><?php echo e(__('content.add')); ?></span>
                </button>
            </div>
        </div>

        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo e(__('content.current_keywords')); ?></h5>
            </div>
            <div class="card-body">
                <div class="row" id="keywords-list">
                    <?php if($keywords->count() > 0): ?>
                        <?php $__currentLoopData = $keywords; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $keyword): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-md-3 mb-3" id="keyword-item-<?php echo e($keyword->id); ?>">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <div class="d-flex align-items-center justify-content-center mb-2">
                                            <span class="badge badge-primary" style="font-size: 14px; padding: 8px 12px;">
                                                <?php echo e($keyword->name); ?>

                                            </span>
                                            <?php if($keyword->approved == 1): ?>
                                                <i class="icon-check text-success ml-2" style="font-size: 18px;" title="<?php echo e(__('content.keyword_approved')); ?>"></i>
                                            <?php else: ?>
                                                <i class="icon-close text-danger ml-2" style="font-size: 18px;" title="<?php echo e(__('content.keyword_not_approved')); ?>"></i>
                                            <?php endif; ?>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-danger mt-2" onclick="deletePostKeyword(<?php echo e($post->id); ?>, <?php echo e($keyword->id); ?>, event)">
                                            <i class="icon-trash"></i> <?php echo e(__('content.delete')); ?>

                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php else: ?>
                        <div class="col-md-12">
                            <p class="text-muted text-center"><?php echo e(__('content.no_keywords')); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Keyword Create Modal -->
<?php if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2)): ?>
<div class="modal fade" id="keywordCreateModal" tabindex="-1" aria-labelledby="keywordCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="keywordCreateModalLabel"><?php echo e(__('content.new_keyword')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="keywordCreateForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="keyword_name" class="form-control-label"><b><?php echo e(__('content.keyword_name')); ?></b></label>
                        <input type="text" class="form-control" id="keyword_name" name="name" required>
                        <div class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('content.cancel')); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo e(__('content.save')); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<style>
    /* Select2 seçili öğelerin yanındaki X butonunu kırmızı yap ve sağa al */
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #007bff !important;
        border-color: #007bff !important;
        color: #fff !important;
        padding: 2px 8px 2px 8px !important;
        margin: 2px !important;
        display: inline-flex !important;
        align-items: center !important;
        flex-direction: row !important;
        position: relative !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
        order: 1 !important;
        margin-right: 5px !important;
        flex: 1 !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #dc3545 !important;
        font-weight: bold;
        order: 2 !important;
        border-left: 1px solid rgba(255,255,255,0.3) !important;
        padding-left: 5px !important;
        margin-left: 5px !important;
        margin-right: 0 !important;
        float: none !important;
        position: relative !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #c82333 !important;
        background-color: rgba(255,255,255,0.1) !important;
    }
</style>
<script>
    $(document).ready(function() {
        // Select2 initialization
        $('#keywords_select').select2({
            placeholder: '<?php echo e(__('content.select_keywords')); ?>',
            allowClear: true,
            width: '100%',
            closeOnSelect: false
        });
    });

    // Keywords ekleme fonksiyonu
    function addKeywords() {
        var selectedKeywords = $('#keywords_select').val();
        var addBtn = $('#add-keywords-btn');
        var addIcon = $('#add-icon');
        var addText = $('#add-text');
        
        if (!selectedKeywords || selectedKeywords.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: '<?php echo e(__('content.no_keyword_selected')); ?>',
                text: '<?php echo e(__('content.select_at_least_one_keyword')); ?>'
            });
            return;
        }

        // Butonu disabled yap ve loading göster
        addBtn.prop('disabled', true);
        addIcon.removeClass('icon-plus').addClass('icon-spinner icon-spin');
        addText.text('<?php echo e(__('content.loading')); ?>...');

        $.ajax({
            url: '<?php echo e(route("post-keywords-add", ":post_id")); ?>'.replace(':post_id', <?php echo e($post->id); ?>),
            type: 'POST',
            data: {
                _token: '<?php echo e(csrf_token()); ?>',
                keyword_ids: selectedKeywords
            },
            success: function(response) {
                // Butonu tekrar aktif et
                addBtn.prop('disabled', false);
                addIcon.removeClass('icon-spinner icon-spin').addClass('icon-plus');
                addText.text('<?php echo e(__('content.add')); ?>');
                
                if (response.status === 'successfull') {
                    // Select2'yi temizle
                    $('#keywords_select').val(null).trigger('change');
                    
                    // Controller'dan gelen mesajı kullan
                    var icon = 'success';
                    if (response.data && response.data.already_added_count > 0) {
                        icon = 'warning';
                    }
                    
                    Swal.fire({
                        icon: icon,
                        title: response.data && response.data.already_added_count > 0 ? '<?php echo e(__('content.keyword_already_added_to_post')); ?>' : '<?php echo e(__('content.keywords_added')); ?>',
                        text: response.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Keywords'leri yeniden yükle
                        if (typeof loadPostKeywords === 'function') {
                            loadPostKeywords(<?php echo e($post->id); ?>);
                        } else {
                            location.reload();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('content.keywords_add_error')); ?>',
                        text: response.message || '<?php echo e(__('content.keywords_add_error')); ?>'
                    });
                }
            },
            error: function(xhr) {
                // Butonu tekrar aktif et
                addBtn.prop('disabled', false);
                addIcon.removeClass('icon-spinner icon-spin').addClass('icon-plus');
                addText.text('<?php echo e(__('content.add')); ?>');
                
                let errorMessage = '<?php echo e(__('content.keywords_add_error')); ?>';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: '<?php echo e(__('content.keywords_add_error')); ?>',
                    text: errorMessage
                });
            }
        });
    }

    // Keyword silme fonksiyonu
    function deletePostKeyword(postId, keywordId, event) {
        if (event) {
            event.preventDefault();
        }

        Swal.fire({
            title: '<?php echo e(__('content.keyword_delete_confirm')); ?>',
            text: '<?php echo e(__('content.keyword_delete_warning')); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('content.yes')); ?>',
            cancelButtonText: '<?php echo e(__('content.no')); ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?php echo e(route("post-keywords-delete", [":post_id", ":keyword_id"])); ?>'
                        .replace(':post_id', postId)
                        .replace(':keyword_id', keywordId),
                    type: 'POST',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        if (response.status === 'successfull') {
                            Swal.fire({
                                icon: 'success',
                                title: '<?php echo e(__('content.keyword_deleted')); ?>',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                // Keywords'leri yeniden yükle
                                if (typeof loadPostKeywords === 'function') {
                                    loadPostKeywords(postId);
                                } else {
                                    location.reload();
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?php echo e(__('content.keyword_delete_error')); ?>',
                                text: response.message || '<?php echo e(__('content.keyword_delete_error')); ?>'
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = '<?php echo e(__('content.keyword_delete_error')); ?>';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('content.keyword_delete_error')); ?>',
                            text: errorMessage
                        });
                    }
                });
            }
        });
        
        return false;
    }

    // Keyword Create Form Submit (Modal)
    <?php if(isset($is_sudo) && $is_sudo || (isset($data['role']) && isset($data['role']->keywords) && $data['role']->keywords >= 2)): ?>
    $(document).ready(function() {
        $('#keywordCreateForm').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitBtn = form.find('button[type="submit"]');
            var originalHtml = submitBtn.html();
            
            // Butonu disabled yap ve loading göster
            submitBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> <?php echo e(__('content.loading')); ?>...');
            
            $.ajax({
                url: '<?php echo e(route("keywords.store")); ?>',
                type: 'POST',
                data: {
                    _token: '<?php echo e(csrf_token()); ?>',
                    name: $('#keyword_name').val(),
                    customer_id: <?php echo e($post->customer_id ?? 0); ?>

                },
                success: function(response) {
                    if (response.status === 'successfull' && response.data && response.data.keyword) {
                        var keywordId = response.data.keyword.id;
                        var isExisting = response.data.is_existing || false;
                        
                        // Oluşturulan keyword'ü post'a ekle
                        $.ajax({
                            url: '<?php echo e(route("post-keywords-add", ":post_id")); ?>'.replace(':post_id', <?php echo e($post->id); ?>),
                            type: 'POST',
                            data: {
                                _token: '<?php echo e(csrf_token()); ?>',
                                keyword_ids: [keywordId]
                            },
                            success: function(addResponse) {
                                submitBtn.prop('disabled', false).html(originalHtml);
                                
                                // Modal'ı kapat
                                $('#keywordCreateModal').modal('hide');
                                
                                // Form'u temizle
                                $('#keywordCreateForm')[0].reset();
                                
                                // Controller'dan gelen mesajı kullan
                                var icon = 'success';
                                if (addResponse.data && addResponse.data.already_added_count > 0) {
                                    icon = 'warning';
                                }
                                
                                Swal.fire({
                                    icon: icon,
                                    title: isExisting ? '<?php echo e(__('menu.keyword_already_exists')); ?>' : '<?php echo e(__('menu.keyword_created_new')); ?>',
                                    text: addResponse.message || (isExisting ? '<?php echo e(__('menu.keyword_already_exists')); ?>' : '<?php echo e(__('content.keywords_added')); ?>'),
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    // Keywords'leri yeniden yükle
                                    if (typeof loadPostKeywords === 'function') {
                                        loadPostKeywords(<?php echo e($post->id); ?>);
                                    } else {
                                        location.reload();
                                    }
                                });
                            },
                            error: function(addXhr) {
                                submitBtn.prop('disabled', false).html(originalHtml);
                                
                                // Keyword oluşturuldu ama post'a eklenemedi
                                Swal.fire({
                                    icon: 'warning',
                                    title: isExisting ? '<?php echo e(__('menu.keyword_already_exists')); ?>' : '<?php echo e(__('menu.keyword_created_new')); ?>',
                                    text: '<?php echo e(__('content.keyword_add_to_post_error')); ?>',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    // Yine de keywords'leri yeniden yükle
                                    if (typeof loadPostKeywords === 'function') {
                                        loadPostKeywords(<?php echo e($post->id); ?>);
                                    } else {
                                        location.reload();
                                    }
                                });
                            }
                        });
                    } else {
                        submitBtn.prop('disabled', false).html(originalHtml);
                        
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('content.keyword_create_error')); ?>',
                            text: response.message || '<?php echo e(__('content.keyword_create_error')); ?>'
                        });
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html(originalHtml);
                    
                    let errorMessage = '<?php echo e(__('content.keyword_create_error')); ?>';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('content.keyword_create_error')); ?>',
                        text: errorMessage
                    });
                }
            });
        });
    });
    <?php endif; ?>
</script>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/post_keywords.blade.php ENDPATH**/ ?>