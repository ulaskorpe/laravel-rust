<?php $__env->startSection("css"); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <a href="<?php echo e(route('newsletter.index')); ?>" class="btn btn-sm btn-secondary mb-1"><i class="icon-arrow-left7"></i> <?php echo e(__('newsletter.back_to_list')); ?></a>
                    <?php if(isset($template) && $template): ?>
                        <h3 class="mb-0 mt-1"><?php echo e($template->name); ?> – <?php echo e(__('newsletter.new_sending')); ?></h3>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <label for="template_id_select" class="mb-0 font-weight-bold"><?php echo e(__('newsletter.template')); ?> <span class="text-danger">*</span></label>
                            <select id="template_id_select" class="form-control" style="max-width: 280px;">
                                <option value=""><?php echo e(__('newsletter.select_template')); ?></option>
                                <?php $__currentLoopData = isset($templates) ? $templates : []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($t->id); ?>"><?php echo e($t->name); ?> (<?php echo e($t->website ? $t->website->domain : '-'); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body">
                <?php if(session('success')): ?>
                    <div class="alert alert-success" role="alert"><?php echo e(session('success')); ?></div>
                <?php endif; ?>
                <?php if(session('error')): ?>
                    <div class="alert alert-danger" role="alert"><?php echo e(session('error')); ?></div>
                <?php endif; ?>

                <div id="new-saving-panel" class="mt-2">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <h5 class="mb-0"><?php echo e(__('newsletter.select_recipients')); ?></h5>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-select-all"><?php echo e(__('newsletter.select_all')); ?></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-select-none"><?php echo e(__('newsletter.select_none')); ?></button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="recipients-loading" class="text-center py-4">
                                <span class="spinner-border text-primary"></span> <?php echo e(__('newsletter.loading')); ?>

                            </div>
                            <div id="recipients-list-wrap" style="display: none;">
                                <form id="form-new-saving" action="<?php echo e(route('newsletter.store-sending')); ?>" method="POST" onsubmit="return false;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="template_id" id="form_template_id" value="<?php echo e(isset($template) && $template ? $template->id : ''); ?>">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-3 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <label for="sending_time" class="mb-0 font-weight-bold"><?php echo e(__('newsletter.sending_time')); ?></label>
                                            <input type="datetime-local" name="sending_time" id="sending_time" class="form-control" style="max-width: 220px;" required>
                                            <small class="text-muted"><?php echo e(__('newsletter.sending_time_placeholder')); ?></small>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-primary" id="submit_button_sending" onclick="newsletterSendingSave()">
                                                <span id="submit_text_sending"><i class="icon-android-send"></i>
                                                    <?php echo e(__('newsletter.set_sending')); ?></span>
                                                <span id="submit_loading_sending" style="display: none;">
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                </span>
                                            </button>
                                            <button type="button" class="btn btn-secondary" id="btn-cancel-saving"><?php echo e(__('newsletter.cancel')); ?></button>
                                        </div>
                                    </div>
                                    <div id="recipients-list" class="mb-3"></div>
                                </form>
                            </div>
                            <div id="recipients-empty" class="alert alert-info" style="display: none;"><?php echo e(__('newsletter.no_subscribers_for_sending')); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>"></script>
<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>"></script>
<script>
    var hasPreselectedTemplate = <?php echo e(isset($template) && $template ? 'true' : 'false'); ?>;
    var templateId = <?php echo e(isset($template) && $template ? $template->id : 'null'); ?>;
    var recipientsPartialUrlBase = '<?php echo e(route("newsletter.recipients-partial", ["template_id" => "__ID__"])); ?>';
    var recipientsPartialUrl = hasPreselectedTemplate ? recipientsPartialUrlBase.replace('__ID__', String(templateId)) : '';
    var sendingsRedirectUrl = hasPreselectedTemplate ? '<?php echo e(isset($template) && $template ? route("newsletter.template-sendings", $template->id) : route("newsletter.index")); ?>#panel-sendings' : '<?php echo e(route("newsletter.index")); ?>#panel-sendings';
    var sendingsRedirectUrlTemplate = '<?php echo e(route("newsletter.template-sendings", 0)); ?>';

    $('#btn-cancel-saving').on('click', function() {
        window.location.href = '<?php echo e(route("newsletter.index")); ?>';
    });

    // Şablon seçildiğinde hidden güncelle ve alıcı listesini yükle
    $('#template_id_select').on('change', function() {
        var id = $(this).val();
        $('#form_template_id').val(id || '');
        if (id) {
            recipientsPartialUrl = recipientsPartialUrlBase.replace('__ID__', id);
            sendingsRedirectUrl = sendingsRedirectUrlTemplate.replace(/\/0$/, '/' + id);
            openNewSendingPanel();
        } else {
            $('#recipients-loading').hide();
            $('#recipients-list-wrap').hide();
            $('#recipients-empty').hide();
            $('#recipients-list').empty();
        }
    });

    function openNewSendingPanel() {
        if (!recipientsPartialUrl) {
            if (!hasPreselectedTemplate) {
                $('#recipients-loading').hide();
                $('#recipients-list-wrap').hide();
                $('#recipients-empty').text('<?php echo e(__("newsletter.select_template")); ?>').show();
                $('#recipients-list').empty();
            }
            return;
        }
        $('#recipients-loading').show();
        $('#recipients-list-wrap').hide();
        $('#recipients-empty').hide();
        $('#recipients-list').empty();

        $.get(recipientsPartialUrl)
            .done(function(html) {
                $('#recipients-loading').hide();
                var $wrap = $('#recipients-list');
                $wrap.html(html);
                if ($wrap.find('[data-recipients-empty="1"]').length) {
                    $('#recipients-empty').show();
                } else if ($wrap.find('#recipients-grid').length) {
                    $('#recipients-list-wrap').show();
                    setSendingTimeMin();
                } else {
                    $('#recipients-empty').show();
                }
            })
            .fail(function() {
                $('#recipients-loading').hide();
                $('#recipients-empty').text('<?php echo e(__("newsletter.load_error")); ?>').show();
            });
    }

    $('#btn-select-all').on('click', function() {
        $('#new-saving-panel .recipient-cb').prop('checked', true);
        $('#new-saving-panel #recipients-select-all').prop('checked', true);
    });

    $('#btn-select-none').on('click', function() {
        $('#new-saving-panel .recipient-cb').prop('checked', false);
        $('#new-saving-panel #recipients-select-all').prop('checked', false);
    });

    $(document).on('change', '#recipients-select-all', function() {
        var checked = $(this).prop('checked');
        $('#new-saving-panel .recipient-cb').prop('checked', checked);
    });

    // Gönderi zamanla: readme + saveV3.js / websites pattern — validasyon Swal, ajax post, btn disabled + spinner, sonrasında reset
    function newsletterSendingSave() {
        var templateIdVal = $('#form_template_id').val();
        if (!templateIdVal) {
            Swal.fire({
                icon: 'warning',
                title: '<?php echo e(__("newsletter.select_template")); ?>',
                confirmButtonText: '<?php echo e(__("newsletter.close")); ?>'
            });
            return;
        }
        var checked = $('#new-saving-panel .recipient-cb:checked');
        if (checked.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: '<?php echo e(__("newsletter.select_at_least_one")); ?>',
                confirmButtonText: '<?php echo e(__("newsletter.close")); ?>'
            });
            return;
        }
        var sendingTimeInput = document.getElementById('sending_time');
        if (sendingTimeInput && sendingTimeInput.value) {
            var selected = new Date(sendingTimeInput.value);
            if (selected.getTime() <= Date.now()) {
                Swal.fire({
                    icon: 'warning',
                    title: '<?php echo e(__("newsletter.sending_time_past_error")); ?>',
                    confirmButtonText: '<?php echo e(__("newsletter.close")); ?>'
                }).then(function() {
                    if (typeof resetButtonState === 'function') {
                        resetButtonState('submit_button_sending');
                    }
                });
                return;
            }
        }
        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş (saveV3.js)');
            return;
        }
        var formData = new FormData(document.getElementById('form-new-saving'));
        save(formData, '<?php echo e(route("newsletter.store-sending")); ?>', 'form-new-saving', 'submit_button_sending', sendingsRedirectUrl)
            .then(function() {
                if (typeof resetButtonState === 'function') {
                    resetButtonState('submit_button_sending');
                }
            })
            .catch(function() {
                if (typeof resetButtonState === 'function') {
                    resetButtonState('submit_button_sending');
                }
            });
    }

    $(document).ready(function() {
        if (hasPreselectedTemplate) {
            openNewSendingPanel();
        } else {
            $('#recipients-loading').hide();
            $('#recipients-empty').text('<?php echo e(__("newsletter.select_template")); ?>').show();
        }
    });
    function setSendingTimeMin() {
        var now = new Date();
        var y = now.getFullYear();
        var m = String(now.getMonth() + 1).padStart(2, '0');
        var d = String(now.getDate()).padStart(2, '0');
        var h = String(now.getHours()).padStart(2, '0');
        var min = String(now.getMinutes()).padStart(2, '0');
        var minVal = y + '-' + m + '-' + d + 'T' + h + ':' + min;
        var el = document.getElementById('sending_time');
        if (el) {
            el.setAttribute('min', minVal);
            if (!el.value) el.value = minVal;
        }
    }
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/newsletter/email_sendings.blade.php ENDPATH**/ ?>