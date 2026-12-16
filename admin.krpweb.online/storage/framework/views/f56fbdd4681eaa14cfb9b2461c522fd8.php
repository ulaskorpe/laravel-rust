<?php
    // Website dillerini al, yoksa config'den al
    $websiteLanguages = [];
    if (!$isCreate && $website->languages && is_array($website->languages) && !empty($website->languages)) {
        $websiteLanguages = $website->languages;
    } else {
        $websiteLanguages = config('app.language_array', ['TR', 'EN']);
    }

    // SEO bilgilerini dil bazlı formata dönüştür (eski format kontrolü)
    $seoData = [];
    if (!$isCreate && $website->seo_information) {
        $seoInfo = $website->seo_information;
        // Eski format kontrolü: direkt title, keywords, description varsa
        if (isset($seoInfo['title']) && !isset($seoInfo['TR']) && !isset($seoInfo['EN'])) {
            // Eski format - tüm dillere aynı değerleri ata
            foreach ($websiteLanguages as $lang) {
                $seoData[$lang] = [
                    'title' => $seoInfo['title'] ?? '',
                    'keywords' => $seoInfo['keywords'] ?? '',
                    'description' => $seoInfo['description'] ?? ''
                ];
            }
        } else {
            // Yeni format - dil bazlı
            foreach ($websiteLanguages as $lang) {
                $seoData[$lang] = [
                    'title' => $seoInfo[$lang]['title'] ?? '',
                    'keywords' => $seoInfo[$lang]['keywords'] ?? '',
                    'description' => $seoInfo[$lang]['description'] ?? ''
                ];
            }
        }
    } else {
        // Yeni kayıt için boş değerler
        foreach ($websiteLanguages as $lang) {
            $seoData[$lang] = [
                'title' => '',
                'keywords' => '',
                'description' => ''
            ];
        }
    }
?>

<form class="form ml-2" id="website-seo-form" action="<?php echo e($isCreate ? route('websites.store') : route('websites.update', $website->id)); ?>" method="post" onsubmit="return false;">
    <?php echo csrf_field(); ?>

    <input type="hidden" name="domain" value="<?php echo e(!$isCreate ? $website->domain : ''); ?>">
    <input type="hidden" name="template_id" value="<?php echo e(!$isCreate ? $website->template_id : ''); ?>">
    <div class="form-body">
        <?php $__currentLoopData = $websiteLanguages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="card mb-3" style="border: 1px solid #e0e0e0;">
            <div class="card-header" style="background-color: #f5f5f5; padding: 10px 15px;">
                <h5 class="mb-0" style="font-size: 16px; font-weight: 600;"><?php echo e($lang); ?> - SEO Bilgileri</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="seo_title_<?php echo e($lang); ?>"><?php echo e(__('menu.seo_title')); ?> (<?php echo e($lang); ?>)</label>
                            <input type="text" id="seo_title_<?php echo e($lang); ?>" name="seo_information[<?php echo e($lang); ?>][title]" class="form-control" value="<?php echo e($seoData[$lang]['title'] ?? ''); ?>">
                            <small class="form-text text-muted"><?php echo e(__('menu.seo_title_help')); ?></small>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="seo_keywords_<?php echo e($lang); ?>"><?php echo e(__('menu.seo_keywords')); ?> (<?php echo e($lang); ?>)</label>
                            <input type="text" id="seo_keywords_<?php echo e($lang); ?>" name="seo_information[<?php echo e($lang); ?>][keywords]" class="form-control" placeholder="<?php echo e(__('menu.keywords_placeholder')); ?>" value="<?php echo e($seoData[$lang]['keywords'] ?? ''); ?>">
                            <small class="form-text text-muted"><?php echo e(__('menu.keywords_help')); ?></small>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="seo_description_<?php echo e($lang); ?>"><?php echo e(__('menu.seo_description')); ?> (<?php echo e($lang); ?>)</label>
                            <textarea id="seo_description_<?php echo e($lang); ?>" name="seo_information[<?php echo e($lang); ?>][description]" class="form-control" rows="4"><?php echo e($seoData[$lang]['description'] ?? ''); ?></textarea>
                            <small class="form-text text-muted"><?php echo e(__('menu.seo_description_help')); ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" id="save-seo-btn" class="btn btn-primary" onclick="saveWebsiteSeo()">
            <i class="icon-check2" id="save-seo-icon"></i>
            <span id="save-seo-text"><?php echo e(__('menu.save')); ?></span>
            <span id="save-seo-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('profile.saving')); ?>

            </span>
        </button>
    </div>
</form>
<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>

<script>
    function saveWebsiteSeo() {
        // Butonu disabled yap ve loading göster
        $('#save-seo-btn').prop('disabled', true);
        $('#save-seo-icon').hide();
        $('#save-seo-text').hide();
        $('#save-seo-loading').show();

        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            resetSeoButton();
            return;
        }

        var formData = new FormData(document.getElementById('website-seo-form'));


        save(formData, '<?php echo e(route('websites.update', $website->id)); ?>', '', 'save-seo-btn', '').then(function() {
            resetSeoButton();
        }).catch(function() {
            resetSeoButton();
        });

    }

    function resetSeoButton() {
        $('#save-seo-btn').prop('disabled', false);
        $('#save-seo-icon').show();
        $('#save-seo-text').show();
        $('#save-seo-loading').hide();
    }
</script>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/websites/tabs/seo.blade.php ENDPATH**/ ?>