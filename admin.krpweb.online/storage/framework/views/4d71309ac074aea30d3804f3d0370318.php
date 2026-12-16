<form class="form ml-2" id="website-info-form" action="<?php echo e(route('websites.update', $website->id)); ?>" method="post" enctype="multipart/form-data" onsubmit="return false;">
    <?php echo csrf_field(); ?>
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">

              <?php echo $__env->make('admin_panel.partials.demo_warning', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <div class="form-group" style="position: relative;">
                    <label for="customer_id"><?php echo e(__('menu.customer')); ?> <span class="text-danger">*</span></label>
                    <input type="text" id="customer_id" class="form-control" value="<?php echo e($website->customer ? $website->customer->name . ' (' . $website->customer->customer_code . ')' : '-'); ?>" disabled>
                    <small class="form-text text-muted"><?php echo e(__('menu.customer_info_not_updatable')); ?></small>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="domain"><?php echo e(__('menu.domain')); ?> <span class="text-danger">*</span></label>
                    <input type="text" id="domain" name="domain" class="form-control" value="<?php echo e($website->domain); ?>">
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="site_logo">Site Logo</label>
                    <input type="file" id="site_logo" name="site_logo" class="form-control" accept="image/jpeg,image/jpg,image/png">
                    <small class="form-text text-muted">JPG ve PNG formatları kabul edilir.</small>

                    <?php if($website->site_logo > 0): ?>
                        <?php
                            $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                            $imageServer = rtrim($imageServer, '/');
                        ?>
                        <div id="site_logo_preview" style="margin-top: 15px;">
                            <img id="site_logo_preview_img" src="<?php echo e($imageServer); ?>/get-files/<?php echo e($website->site_logo); ?>" alt="Site Logo" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
                            <br>
                            <small class="text-muted">Mevcut logo</small>
                        </div>
                    <?php else: ?>
                        <div id="site_logo_preview" style="margin-top: 15px; display: none;">
                            <img id="site_logo_preview_img" src="" alt="Logo Preview" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
                            <br>
                            <small class="text-muted">Yeni logo önizlemesi</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label><b><?php echo e(__('menu.supported_languages')); ?></b></label>
                    <div class="row" style="margin-top: 10px;">
                        <?php
                            $languageArray = config('app.language_array', ['TR', 'EN']);
                            $selectedLanguages = $website->languages ? (is_array($website->languages) ? $website->languages : json_decode($website->languages, true)) : [];
                        ?>
                        <?php $__currentLoopData = $languageArray; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="col-md-12 col-sm-6 mb-2">
                            <div class="form-check ml-3">
                                <input class="form-check-input" type="checkbox" name="languages[]" id="language_<?php echo e($lang); ?>" value="<?php echo e($lang); ?>" <?php echo e(in_array($lang, $selectedLanguages ?? []) ? 'checked' : ''); ?>>
                                <label class="form-check-label" for="language_<?php echo e($lang); ?>"><?php echo e($lang); ?></label>
                            </div>
                        </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                    <small class="form-text text-muted"><?php echo e(__('menu.select_languages_help')); ?></small>
                </div>
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">

            <button type="button" id="save-website-info-btn" class="btn btn-primary" onclick="websiteInfoSave()">
                <i class="icon-check2" id="save-website-info-icon"></i>
                <span id="save-website-info-text"><?php echo e(__('menu.save')); ?></span>
                <span id="save-website-info-loading" style="display: none;">
                    <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('profile.saving')); ?>

                </span>
            </button>

    </div>
</form>


<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>

<script>
function websiteInfoSave() {

        var checkedLanguages = $('input[name="languages[]"]:checked').length;
        if (checkedLanguages === 0) {
            Swal.fire({
                icon: 'error',
                title: '<?php echo e(__('menu.error')); ?>',
                text: '<?php echo e(__('menu.at_least_one_language')); ?>'
            });
            return false;
        }

        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            return;
        }

        // Butonu disabled yap ve loading göster
        $('#save-website-info-btn').prop('disabled', true);
        $('#save-website-info-icon').hide();
        $('#save-website-info-text').hide();
        $('#save-website-info-loading').show();

        var formData = new FormData(document.getElementById('website-info-form'));

        save(formData, '<?php echo e(route('websites.update', $website->id)); ?>', '', 'save-website-info-btn', '').then(function() {
            // Başarılı olduğunda butonu reset et
            resetWebsiteInfoButton();
        }).catch(function() {
            // Hata durumunda butonu reset et
            resetWebsiteInfoButton();
        });
    };

    function resetWebsiteInfoButton() {
        $('#save-website-info-btn').prop('disabled', false);
        $('#save-website-info-icon').show();
        $('#save-website-info-text').show();
        $('#save-website-info-loading').hide();
    }

    // Site logo preview
    document.getElementById('site_logo').addEventListener('change', function(e) {
        var file = e.target.files[0];
        if (file) {
            // Dosya tipi kontrolü
            if (!file.type.match('image/jpeg') && !file.type.match('image/jpg') && !file.type.match('image/png')) {
                alert('Sadece JPG ve PNG formatları kabul edilir.');
                e.target.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function(e) {
                var previewDiv = document.getElementById('site_logo_preview');
                var previewImg = document.getElementById('site_logo_preview_img');
                if (previewImg) {
                    // Mevcut img elementi varsa src'yi güncelle
                    previewImg.src = e.target.result;
                    previewDiv.style.display = 'block';
                    // Label'ı güncelle
                    var label = previewDiv.querySelector('small');
                    if (label) {
                        label.textContent = 'Yeni logo önizlemesi';
                    }
                } else {
                    // Eğer preview img yoksa oluştur (mevcut logo varsa)
                    previewDiv.innerHTML = '<img id="site_logo_preview_img" src="' + e.target.result + '" alt="Logo Preview" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;"><br><small class="text-muted">Yeni logo önizlemesi</small>';
                    previewDiv.style.display = 'block';
                }
            };
            reader.readAsDataURL(file);
        } else {
            // Dosya seçilmediyse, mevcut logo varsa göster, yoksa gizle
            var previewDiv = document.getElementById('site_logo_preview');
            var previewImg = document.getElementById('site_logo_preview_img');
            if (!previewImg || !previewImg.src) {
                previewDiv.style.display = 'none';
            }
        }
    });
</script>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/websites/tabs/info.blade.php ENDPATH**/ ?>