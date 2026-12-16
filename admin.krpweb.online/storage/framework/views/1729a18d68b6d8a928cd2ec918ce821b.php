<?php $__env->startSection("css"); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0"><?php echo e(__('newsletter.title')); ?></h3>
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-newsletters" data-toggle="tab" href="#panel-newsletters" role="tab"><?php echo e(__('newsletter.tab_subscribers')); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-templates" data-toggle="tab" href="#panel-templates" role="tab"><?php echo e(__('newsletter.tab_templates')); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-sendings" data-toggle="tab" href="#panel-sendings" role="tab"><?php echo e(__('newsletter.tab_sendings')); ?></a>
                    </li>
                </ul>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 50px; padding-right: 50px;">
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
                    <?php if($errors->any()): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li><?php echo e($err); ?></li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="tab-content">
                        <!-- Sekme 1: Newsletter (e-posta kayıtları) -->
                        <div class="tab-pane fade in active" id="panel-newsletters" role="tabpanel">
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#subscriberCreateModal">
                                    <i class="bi bi-plus-circle"></i> <?php echo e(__('newsletter.new_subscriber')); ?>

                                </button>
                            </div>
                            <div class="table-responsive">
                                <?php if(count($newsletters) > 0): ?>
                                <table id="newsletters-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            
                                            <th><?php echo e(__('newsletter.website')); ?></th>
                                            <th><?php echo e(__('newsletter.name')); ?></th>
                                            <th><?php echo e(__('newsletter.email')); ?></th>
                                            <th><?php echo e(__('newsletter.ip')); ?></th>
                                          
                                            <th style="width: 100px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $newsletters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr>
                                           
                                            <td><?php echo e($item->website ? $item->website->domain : '-'); ?></td>
                                            <td><?php echo e($item->name); ?></td>
                                            <td><?php echo e($item->email); ?></td>
                                            <td><?php echo e($item->ip ?? '-'); ?></td>
                                           
                                            <td>
                                                <form action="<?php echo e(route('newsletter.destroy-subscriber', $item->id)); ?>" method="POST" class="d-inline" id="delete-subscriber-form-<?php echo e($item->id); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                    <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('newsletter.delete')); ?>" onclick="deleteSubscriber(<?php echo e($item->id); ?>)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <?php echo e(__('newsletter.no_subscribers')); ?>

                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Sekme 2: E-posta şablonları -->
                        <div class="tab-pane fade" id="panel-templates" role="tabpanel">
                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#newsletterCreateModal">
                                    <i class="bi bi-plus-circle"></i> <?php echo e(__('newsletter.new_template')); ?>

                                </button>
                            </div>
                            <div class="table-responsive">
                                <?php if(count($templates) > 0): ?>
                                <table id="templates-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            
                                            <th><?php echo e(__('newsletter.website')); ?></th>
                                            <th><?php echo e(__('newsletter.name')); ?></th>
                                             
                                            <th><?php echo e(__('newsletter.creation_date')); ?></th>
                                            <th style="width: 180px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $template): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <tr data-template-id="<?php echo e($template->id); ?>"
                                            data-customer-id="<?php echo e($template->customer_id); ?>"
                                            data-website-id="<?php echo e($template->website_id); ?>"
                                            data-name="<?php echo e(e($template->name)); ?>"
                                            data-subject="<?php echo e(e($template->subject)); ?>">
                                             
                                            <td><?php echo e($template->website ? $template->website->domain : '-'); ?></td>
                                            <td><?php echo e($template->name); ?></td>
                                            
                                            <td><?php echo e(\Carbon\Carbon::parse($template->created_at)->format('d.m.Y H:i')); ?></td>
                                            <td>
                                                <a href="<?php echo e(route('newsletter.template-sendings', $template->id)); ?>" class="btn btn-sm btn-primary" title="<?php echo e(__('newsletter.send')); ?>">
                                                    <i class="icon-android-send"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-success" title="<?php echo e(__('newsletter.edit')); ?>" onclick="editTemplate(<?php echo e($template->id); ?>)">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="<?php echo e(route('newsletter.destroy', $template->id)); ?>" method="POST" class="d-inline" id="delete-form-<?php echo e($template->id); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                    <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('newsletter.delete')); ?>" onclick="deleteTemplate(<?php echo e($template->id); ?>)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <?php echo e(__('newsletter.no_records')); ?>

                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Sekme 3: E-posta gönderimleri -->
                        <div class="tab-pane fade" id="panel-sendings" role="tabpanel">
                            <p class="text-muted mb-3"><?php echo e(__('newsletter.sendings_tab_note')); ?></p>
                            <div class="d-flex justify-content-end mb-2">
                                <a href="<?php echo e(route('newsletter.new-saving')); ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-calendar-plus"></i> <?php echo e(__('newsletter.schedule_new_sending')); ?>

                                </a>
                            </div>
                            <div class="table-responsive">
                                <?php if(isset($sendings) && count($sendings) > 0): ?>
                                <table id="sendings-index-table" class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th><?php echo e(__('newsletter.template')); ?></th>
                                            <th><?php echo e(__('newsletter.website')); ?></th>
                                            <th><?php echo e(__('newsletter.creation_date')); ?></th>
                                            <th><?php echo e(__('newsletter.recipient_count')); ?></th>
                                            <th><?php echo e(__('newsletter.status')); ?></th>
                                            <th style="width: 200px;">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $sendings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sending): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $sentCount = is_array($sending->sent_ids) ? count($sending->sent_ids) : 0;
                                            $processedCount = is_array($sending->processed_ids) ? count($sending->processed_ids) : 0;
                                            $displaySent = ($sentCount > 0 && $sentCount == $processedCount) || $sending->status === \App\Models\NewsletterSending::STATUS_SENT;
                                        ?>
                                        <tr>
                                            <td><?php echo e($sending->template ? $sending->template->name : '-'); ?></td>
                                            <td><?php echo e($sending->website ? $sending->website->domain : '-'); ?></td>
                                            <td><?php echo e($sending->created_at ? \Carbon\Carbon::parse($sending->created_at)->format('d.m.Y H:i') : '-'); ?></td>
                                            <td><?php echo e($sentCount); ?> / <?php echo e($processedCount); ?></td>
                                            <td>
                                                <?php if($displaySent): ?>
                                                    <span class="badge badge-success"><i class="bi bi-check-circle-fill"></i> <?php echo e(__('newsletter.status_sent')); ?></span>
                                                <?php elseif($sending->status === \App\Models\NewsletterSending::STATUS_WAITING): ?>
                                                    <span class="badge badge-secondary"><i class="bi bi-exclamation-circle-fill"></i> <?php echo e(__('newsletter.status_waiting')); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning text-dark"><i class="bi bi-arrow-right-circle-fill"></i> <?php echo e(__('newsletter.status_sending')); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($sending->template_id): ?>
                                                <a href="<?php echo e(route('newsletter.sending-show', [$sending->template_id, $sending->id])); ?>" class="btn btn-sm btn-primary" title="<?php echo e(__('newsletter.view')); ?>">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php endif; ?>
                                                <?php if($sending->status === \App\Models\NewsletterSending::STATUS_PENDING): ?>
                                                <form action="<?php echo e(route('newsletter.sending-wait', $sending->id)); ?>" method="POST" class="d-inline" id="wait-saving-form-<?php echo e($sending->id); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <button type="button" class="btn btn-sm btn-secondary" title="<?php echo e(__('newsletter.wait_btn')); ?>" onclick="waitSending(<?php echo e($sending->id); ?>)">
                                                        <i class="bi bi-pause-circle"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                                <?php if($sending->status === \App\Models\NewsletterSending::STATUS_WAITING): ?>
                                                <form action="<?php echo e(route('newsletter.sending-continue', $sending->id)); ?>" method="POST" class="d-inline" id="continue-saving-form-<?php echo e($sending->id); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <button type="button" class="btn btn-sm btn-info" title="<?php echo e(__('newsletter.continue_btn')); ?>" onclick="continueSending(<?php echo e($sending->id); ?>)">
                                                        <i class="bi bi-play-circle"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                                <form action="<?php echo e(route('newsletter.destroy-saving', $sending->id)); ?>" method="POST" class="d-inline" id="delete-saving-form-<?php echo e($sending->id); ?>">
                                                    <?php echo csrf_field(); ?>
                                                    <?php echo method_field('DELETE'); ?>
                                                    <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('newsletter.delete')); ?>" onclick="deleteSending(<?php echo e($sending->id); ?>)">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <?php echo e(__('newsletter.no_sendings')); ?>

                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Yeni e-posta kaydı (abone) ekleme modal -->
<div class="modal fade" id="subscriberCreateModal" tabindex="-1" role="dialog" aria-labelledby="subscriberCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="<?php echo e(route('newsletter.store-subscriber')); ?>" method="POST" id="subscriber-store-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="customer_id" value="<?php echo e(session('customer_id')); ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="subscriberCreateModalLabel"><?php echo e(__('newsletter.new_subscriber')); ?></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="subscriber_modal_website_id"><b><?php echo e(__('newsletter.website')); ?> <span class="text-danger">*</span></b></label>
                        <select name="website_id" id="subscriber_modal_website_id" class="form-control" required>
                            <option value=""><?php echo e(__('newsletter.select_website')); ?></option>
                            <?php $__currentLoopData = $session_websites ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($w->id); ?>" <?php echo e((session('website_id') == $w->id) ? 'selected' : ''); ?>><?php echo e($w->domain); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="subscriber_modal_name"><b><?php echo e(__('newsletter.name')); ?> <span class="text-danger">*</span></b></label>
                        <input type="text" name="name" id="subscriber_modal_name" class="form-control" value="<?php echo e(old('name')); ?>" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="subscriber_modal_email"><b><?php echo e(__('newsletter.email')); ?> <span class="text-danger">*</span></b></label>
                        <input type="email" name="email" id="subscriber_modal_email" class="form-control" value="<?php echo e(old('email')); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('newsletter.close')); ?></button>
                    <button type="submit" class="btn btn-primary" id="submit_button_subscriber">
                        <span id="submit_text_subscriber"><?php echo e(__('newsletter.save')); ?></span>
                        <span id="submit_loading_subscriber" style="display: none;"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Yeni şablon ekleme modal -->
<div class="modal fade" id="newsletterCreateModal" tabindex="-1" role="dialog" aria-labelledby="newsletterCreateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="<?php echo e(route('newsletter.store')); ?>" method="POST" id="newsletter-store-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="customer_id" value="<?php echo e(session('customer_id')); ?>">
                <input type="hidden" name="_method" id="template_form_method" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="newsletterCreateModalLabel"><?php echo e(__('newsletter.new_template')); ?></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group" id="modal_website_wrap">
                        <label for="modal_website_id"><b><?php echo e(__('newsletter.website')); ?> <span class="text-danger">*</span></b></label>
                        <select name="website_id" id="modal_website_id" class="form-control" required>
                            <option value=""><?php echo e(__('newsletter.select_website')); ?></option>
                            <?php $__currentLoopData = $session_websites ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($w->id); ?>" <?php echo e((session('website_id') == $w->id) ? 'selected' : ''); ?>><?php echo e($w->domain); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modal_name"><b><?php echo e(__('newsletter.name')); ?> <span class="text-danger">*</span></b></label>
                        <input type="text" name="name" id="modal_name" class="form-control" value="<?php echo e(old('name')); ?>" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="modal_subject"><b><?php echo e(__('newsletter.subject')); ?> <span class="text-danger">*</span></b></label>
                        <input type="text" name="subject" id="modal_subject" class="form-control" value="<?php echo e(old('subject')); ?>" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="modal_content"><b><?php echo e(__('newsletter.content')); ?> <span class="text-danger">*</span></b></label>
                        <p class="text-muted small mb-1"><?php echo __('newsletter.template_placeholders_info'); ?></p>
                        <textarea name="content" id="modal_content" class="form-control tinymce-modal-content" rows="8"><?php echo e(old('content')); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('newsletter.close')); ?></button>
                    <button type="submit" class="btn btn-primary" id="submit_button_template">
                        <span id="submit_text_template"><?php echo e(__('newsletter.save')); ?></span>
                        <span id="submit_loading_template" style="display: none;"><span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
    var templatesForEdit = <?php echo json_encode($templates->keyBy('id'), 15, 512) ?>;
    var templateEditId = null;
</script>
<script src="<?php echo e(url('/robust-assets/js/plugins/editors/tinymce/tinymce.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>
<script>
    var sessionCustomerId = <?php echo json_encode(session('customer_id')); ?>;
    var sessionWebsiteId = <?php echo json_encode(session('website_id')); ?>;

    $('#newsletterCreateModal').on('show.bs.modal', function() {
        if (window.templateEditId) {
            return;
        }
        if (window.newsletterModalOpenWithErrors) {
            window.newsletterModalOpenWithErrors = false;
            return;
        }
        $('#newsletter-store-form').attr('action', '<?php echo e(route("newsletter.store")); ?>');
        $('#template_form_method').val('');
        $('#modal_name, #modal_subject').val('');
        $('#modal_content').val('');
        $('#newsletterCreateModalLabel').text('<?php echo e(__("newsletter.new_template")); ?>');
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        if (sessionWebsiteId) {
            $('#modal_website_id').val(sessionWebsiteId);
        }
    });

    $('#newsletterCreateModal').on('shown.bs.modal', function() {
        initTemplateModalTinyMCE();
    });

    $('#newsletterCreateModal').on('hidden.bs.modal', function() {
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        templateEditId = null;
    });

    function editTemplate(id) {
        var t = templatesForEdit[id];
        if (!t) return;
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            tinymce.get('modal_content').remove();
        }
        var updateUrl = '<?php echo e(route("newsletter.update", ["id" => ":id"])); ?>'.replace(':id', id);
        $('#newsletter-store-form').attr('action', updateUrl);
        $('#template_form_method').val('PUT');
        $('#modal_website_id').val(t.website_id);
        $('#modal_name').val(t.name);
        $('#modal_subject').val(t.subject);
        $('#modal_content').val(t.content || '');
        $('#newsletterCreateModalLabel').text('<?php echo e(__("newsletter.edit_template")); ?>');
        templateEditId = id;
        $('#newsletterCreateModal').modal('show');
    }

    function initTemplateModalTinyMCE() {
        if (typeof tinymce === 'undefined') {
            setTimeout(initTemplateModalTinyMCE, 100);
            return;
        }
        if (tinymce.get('modal_content')) {
            return;
        }
        var el = document.getElementById('modal_content');
        if (!el) {
            setTimeout(initTemplateModalTinyMCE, 200);
            return;
        }
        tinymce.init({
            selector: '#modal_content',
            height: 320,
            menubar: false,
            base_url: '<?php echo e(url("/robust-assets/js/plugins/editors/tinymce")); ?>',
            suffix: '.min',
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code | fullscreen',
            content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }'
        });
    }

    $('#newsletter-store-form').on('submit', function(e) {
        e.preventDefault();
        if (typeof tinymce !== 'undefined' && tinymce.get('modal_content')) {
            var html = tinymce.get('modal_content').getContent();
            document.getElementById('modal_content').value = html;
        }
        var form = this;
        var formData = new FormData(form);
        var route = $(form).attr('action');
        save(formData, route, 'newsletter-store-form', 'submit_button_template', 'reload');
        return false;
    });

    $('#subscriber-store-form').on('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        save(formData, '<?php echo e(route("newsletter.store-subscriber")); ?>', 'subscriber-store-form', 'submit_button_subscriber', 'reload');
        return false;
    });

    $('#subscriberCreateModal').on('show.bs.modal', function() {
        $('#subscriber_modal_name, #subscriber_modal_email').val('');
        if (sessionWebsiteId) {
            $('#subscriber_modal_website_id').val(sessionWebsiteId);
        }
    });

    function deleteSubscriber(id) {
        Swal.fire({
            title: '<?php echo e(__("newsletter.delete_subscriber_confirm")); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__("newsletter.yes")); ?>',
            cancelButtonText: '<?php echo e(__("newsletter.no")); ?>'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-subscriber-form-' + id).submit();
            }
        });
    }

    function deleteTemplate(id) {
        Swal.fire({
            title: '<?php echo e(__("newsletter.delete_confirm")); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__("newsletter.yes")); ?>',
            cancelButtonText: '<?php echo e(__("newsletter.no")); ?>'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + id).submit();
            }
        });
    }

    function deleteSending(id) {
        Swal.fire({
            title: '<?php echo e(__("newsletter.delete_sending_confirm")); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__("newsletter.yes")); ?>',
            cancelButtonText: '<?php echo e(__("newsletter.no")); ?>'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('delete-saving-form-' + id).submit();
            }
        });
    }

    function waitSending(id) {
        Swal.fire({
            title: '<?php echo e(__("newsletter.confirm_wait")); ?>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6c757d',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<?php echo e(__("newsletter.yes")); ?>',
            cancelButtonText: '<?php echo e(__("newsletter.no")); ?>'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('wait-saving-form-' + id).submit();
            }
        });
    }

    function continueSending(id) {
        Swal.fire({
            title: '<?php echo e(__("newsletter.confirm_continue")); ?>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#17a2b8',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<?php echo e(__("newsletter.yes")); ?>',
            cancelButtonText: '<?php echo e(__("newsletter.no")); ?>'
        }).then(function(result) {
            if (result.isConfirmed) {
                document.getElementById('continue-saving-form-' + id).submit();
            }
        });
    }

    var dtNewsletters = null;
    var dtTemplates = null;
    var dtSendings = null;

    $(document).ready(function() {
        var dtLang = { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/tr.json' };

        if (window.location.hash === '#panel-sendings') {
            $('a[href="#panel-sendings"]').tab('show');
        }

        <?php if(isset($newsletters) && count($newsletters) > 0): ?>
        dtNewsletters = $('#newsletters-table').DataTable({
            order: [[1, 'asc']],
            language: dtLang,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "<?php echo e(__('newsletter.all')); ?>"]]
        });
        <?php endif; ?>

        <?php if(isset($templates) && count($templates) > 0): ?>
        dtTemplates = $('#templates-table').DataTable({
            order: [[2, 'desc']],
            language: dtLang,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "<?php echo e(__('newsletter.all')); ?>"]]
        });
        <?php endif; ?>

        <?php if(isset($sendings) && count($sendings) > 0): ?>
        dtSendings = $('#sendings-index-table').DataTable({
            order: [[2, 'desc']],
            language: dtLang
        });
        <?php endif; ?>

        <?php if($errors->any()): ?>
        <?php if(old('subject') !== null): ?>
        $('a[href="#panel-templates"]').tab('show');
        window.newsletterModalOpenWithErrors = true;
        $('#newsletterCreateModal').modal('show');
        var oldWebsiteId = '<?php echo e(old("website_id")); ?>';
        if (oldWebsiteId) $('#modal_website_id').val(oldWebsiteId);
        <?php else: ?>
        $('a[href="#panel-newsletters"]').tab('show');
        $('#subscriberCreateModal').modal('show');
        var oldWebsiteId = '<?php echo e(old("website_id")); ?>';
        if (oldWebsiteId) $('#subscriber_modal_website_id').val(oldWebsiteId);
        <?php endif; ?>
        <?php endif; ?>
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/newsletter/index.blade.php ENDPATH**/ ?>