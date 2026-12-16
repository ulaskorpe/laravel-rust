<?php $__env->startSection("css"); ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.12.6/css/selectize.bootstrap3.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
  .krp-content-form-card-block {
    padding-left: 50px;
    padding-right: 50px;
  }
  @media (max-width: 767.98px) {
    .krp-content-form-card-block,
    .krp-content-form-card-body {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    .krp-content-form-tab-content {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    /* Submit: ~%50 küçük (300px -> 150px, orantılı font/padding) */
    #content-form .krp-content-form-submit {
      width: 150px !important;
      max-width: 50vw;
      font-size: 0.8rem !important;
      line-height: 1.2;
      padding: 0.35rem 0.6rem !important;
      min-height: 0;
    }
  }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 1068px;">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col" style="display: none">
                        <h3 class="mb-0"><?php echo e(isset($isUpdate) && $isUpdate ? __('content.update_content') : __('content.new_content')); ?></h3>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-secondary" onclick="history.back()"><?php echo e(__('content.back')); ?></button>
                    </div>
                </div>
               
            </div>
            <div class="card-body collapse in krp-content-form-card-body">
                <div class="card-block krp-content-form-card-block">
                    <?php if($submit): ?>
                     
                        <form id="content-form" name="content-form"
                        action="<?php echo e(route($route)); ?>" method="post" enctype="multipart/form-data">
                    <?php else: ?>
                  
                        <form id="content-form" name="content-form" onsubmit="return false"
                        action="#" method="post" enctype="multipart/form-data">
                    <?php endif; ?>
                        <input type="hidden" name="_token" id="_token" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="type_id" id="form_type_id" value="<?php echo e(isset($isUpdate) && $isUpdate ? $type->id : (isset($selectedTypeId) ? $selectedTypeId : '')); ?>">
                        <?php if(isset($isUpdate) && $isUpdate && isset($post)): ?>
                            <input type="hidden" name="id" value="<?php echo e($post->id); ?>">
                        <?php endif; ?>
                        
                        <!-- Customer session'da sabit; sadece website ve tip seçilir -->
                        <?php if(isset($isUpdate) && $isUpdate): ?>
                            <!-- Update Mode: customer_id gizli (login olan kullanıcının customer_id) -->
                            <input type="hidden" name="customer_id" id="customer_id" value="<?php echo e($selectedCustomerId); ?>">

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="website_id" class="form-control-label"><b><?php echo e(__('content.website')); ?> <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="website_id" id="website_id" class="form-control" disabled>
                                        <?php $__currentLoopData = $websites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $website): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($website->id); ?>" <?php echo e($selectedWebsiteId == $website->id ? 'selected' : ''); ?>>
                                                <?php echo e($website->domain); ?>

                                            </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <input type="hidden" name="website_id" value="<?php echo e($selectedWebsiteId); ?>">
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="after_process" class="form-control-label"><b><?php echo e(__('content.after_process')); ?></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="after_process" id="after_process" class="form-control">
                                        <option value="stay"><?php echo e(__('content.stay_on_update_page')); ?></option>
                                        <option value="list"><?php echo e(__('content.return_to_content_list')); ?></option>
                                    </select>
                                </div>
                            </div>
                        
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="change_content_select" class="mb-0 mr-2 font-weight-bold">
                                        <?php echo e(__('content.change_content')); ?>:
                                    </label>
                                </div>
                                <div class="col-6 col-md-6 d-flex align-items-center">
                                    <select name="change_content_select" id="change_content_select" class="form-control" style="width: auto; min-width: 350px; max-width: 500px;">
                                        <option value=""><?php echo e(__('content.select')); ?></option>
                                        <?php $__currentLoopData = $relatedPosts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $relatedPost): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($relatedPost->id); ?>">
                                                <?php echo e($relatedPost->type->name); ?> - <?php echo e($relatedPost->title); ?> - <?php echo e($relatedPost->lang); ?>

                                            </option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                   
                                </div>
                                <div class="col col-md-3">
                                    <a href="<?php echo e(route('content-create')); ?><?php echo e(isset($type) ? '?type_id=' . $type->id : ''); ?>" class="btn btn-primary ml-3">
                                        <i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_new_content')); ?>

                                    </a>
                                </div>
                            </div>

                           
                            
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="type_id" class="form-control-label"><b><?php echo e(__('content.type')); ?> <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" class="form-control" value="<?php echo e($type->name); ?>" disabled>
                                    <input type="hidden" name="type_id" value="<?php echo e($type->id); ?>">
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Create Mode: customer_id her zaman session (gizli), sadece website ve tip seçilir -->
                            <input type="hidden" name="customer_id" id="customer_id" value="<?php echo e($selectedCustomerId); ?>">

                            <div id="website_id_div">
                                <?php if($selectedCustomerId && count($websites) > 0): ?>
                                    <?php echo $__env->make('admin_panel.content.partials.websites', ['websites' => $websites, 'selectedWebsiteId' => $selectedWebsiteId, 'isUpdate' => false, 'onchangeFunction' => 'loadTypesForCreate()'], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                <?php endif; ?>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="after_process" class="form-control-label"><b><?php echo e(__('content.after_process')); ?></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="after_process" id="after_process" class="form-control">
                                        <option value="stay"><?php echo e(__('content.stay_on_update_page')); ?></option>
                                        <option value="list"><?php echo e(__('content.return_to_content_list')); ?></option>
                                        <option value="new"><?php echo e(__('content.add_new_content')); ?></option>
                                    </select>
                                </div>
                            </div>

                            <div id="type_id_div">
                                <?php if(isset($types) && $selectedCustomerId && $selectedWebsiteId && count($types) > 0): ?>
                                    <div class="row form-group">
                                        <div class="col col-md-3">
                                            <label for="type_id" class="form-control-label"><b><?php echo e(__('content.type')); ?> <span class="text-danger">*</span></b></label>
                                        </div>
                                        <div class="col-12 col-md-9">
                                            <select name="type_id" id="type_id" class="form-control" onchange="loadInnerForm(this.value)">
                                                <option value=""><?php echo e(__('content.select')); ?></option>
                                                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $typeOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <?php if($typeOption->single == 0): ?>
                                                    <option value="<?php echo e($typeOption->id); ?>" <?php echo e((isset($selectedTypeId) && $selectedTypeId == $typeOption->id) ? 'selected' : ''); ?>>
                                                        <?php echo e($typeOption->name); ?>

                                                    </option>
                                                    <?php endif; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if(isset($isUpdate) && $isUpdate): ?>
                            <!-- Update Mode: Tabs -->
                            <?php if($type->has_images || $type->has_keywords): ?>
                                <ul class="nav nav-tabs" role="tablist" style="margin-top: 20px;">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="form-tab" data-toggle="tab" href="#form-content" aria-controls="form-content" role="tab" aria-selected="true">
                                            <?php echo e(__('content.content')); ?>

                                        </a>
                                    </li>
                                    <?php if($type->has_images): ?>
                                    <li class="nav-item">
                                        <a class="nav-link" id="images-tab" data-toggle="tab" href="#images-content" aria-controls="images-content" role="tab" aria-selected="false">
                                            <?php echo e(__('content.images')); ?>

                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    <?php if($type->has_keywords): ?>
                                    <li class="nav-item">
                                        <a class="nav-link" id="keywords-tab" data-toggle="tab" href="#keywords-content" aria-controls="keywords-content" role="tab" aria-selected="false">
                                            <?php echo e(__('content.keywords')); ?>

                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                                <div class="tab-content krp-content-form-tab-content" style="padding: 20px 10px;">
                                    <div class="tab-pane active" id="form-content" role="tabpanel" aria-labelledby="form-tab">
                                        <?php echo $__env->make('admin_panel.content.inner_form', ['type' => $type, 'fields' => $fields, 'post' => $post, 'count' => isset($count) ? $count : 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                    </div>
                                    <?php if($type->has_images): ?>
                                    <div class="tab-pane" id="images-content" role="tabpanel" aria-labelledby="images-tab">
                                        <div id="images-container">
                                            <p class="text-muted text-center"><?php echo e(__('content.loading')); ?>...</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if($type->has_keywords): ?>
                                    <div class="tab-pane" id="keywords-content" role="tabpanel" aria-labelledby="keywords-tab">
                                        <div id="keywords-container">
                                            <p class="text-muted text-center"><?php echo e(__('content.loading')); ?>...</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <!-- No tabs, just show form -->
                                <?php echo $__env->make('admin_panel.content.inner_form', ['type' => $type, 'fields' => $fields, 'post' => $post, 'count' => isset($count) ? $count : 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <!-- Create Mode: Inner Form Container -->
                            <div id="inner_form_container"></div>
                        <?php endif; ?>

                        <!-- Submit Button -->
                        <div class="row form-group" id="submit_button_div" style="<?php echo e(isset($isUpdate) && $isUpdate ? '' : 'display: none;'); ?>">
                            <div class="col col-md-3"><label></label></div>
                            <?php if($submit==1): ?>
                                <div class="col-12 col-md-9">
                                    <input type="submit" class="krp-content-form-submit" value="<?php echo e(isset($isUpdate) && $isUpdate ? __('content.update') : __('content.add')); ?>" onmouseover="fillblog()">
                                </div>
                            <?php else: ?>
                                <div class="col-12 col-md-9">
                                    <button onclick="formSubmit()" id="submit_button" class="btn btn-primary krp-content-form-submit" style="width: 300px" onmouseover="fillblog()"><?php echo e(isset($isUpdate) && $isUpdate ? __('content.update') : __('content.add')); ?></button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/core/libraries/jquery_ui/jquery-ui.min.js')); ?>" type="text/javascript"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.12.6/js/standalone/selectize.min.js"></script>


<script src="<?php echo e(url('/robust-assets/js/plugins/editors/tinymce/tinymce.min.js')); ?>"></script>

<script>
// TinyMCE editör instance'ları
var tinyMCEContent = null;
var tinyMCEContent2 = null;

// Session'dan customer_id ve website_id'yi JavaScript'e aktar
var sessionCustomerId = <?php echo e(session()->get('customer_id') ?? 'null'); ?>;
var sessionWebsiteId = <?php echo e(session()->get('website_id') ?? 'null'); ?>;

function fillblog(){
    // TinyMCE editörlerinden içeriği al
    if (tinyMCEContent && tinymce.get('content_input')) {
        var contentHtml = tinymce.get('content_input').getContent();
        var contentInput = document.getElementById('content_input');
        if (contentInput) {
            contentInput.value = contentHtml;
        }
    }
    if (tinyMCEContent2 && tinymce.get('content_2_input')) {
        var content2Html = tinymce.get('content_2_input').getContent();
        var content2Input = document.getElementById('content_2_input');
        if (content2Input) {
            content2Input.value = content2Html;
        }
    }
}

// TinyMCE initialization fonksiyonu
function initTinyMCE(editorId) {
    if (typeof tinymce === 'undefined') {
        setTimeout(function() {
            initTinyMCE(editorId);
        }, 100);
        return;
    }
    
    // Eğer editör zaten başlatılmışsa önce kaldır
    if (tinymce.get(editorId)) {
        tinymce.get(editorId).remove();
    }
    
    // Textarea elementinin DOM'da olduğundan emin ol
    var textareaElement = document.getElementById(editorId);
    if (!textareaElement) {
        console.log('TinyMCE: Textarea bulunamadı:', editorId);
        setTimeout(function() {
            initTinyMCE(editorId);
        }, 200);
        return;
    }
    
    tinymce.init({
        selector: '#' + editorId,
        height: 400,
        menubar: false,
        base_url: '<?php echo e(url("/robust-assets/js/plugins/editors/tinymce")); ?>',
        suffix: '.min',
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste wordcount'
        ],
        toolbar: 'undo redo | formatselect | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code | fullscreen',
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
        setup: function(editor) {
            if (editorId === 'content_input') {
                tinyMCEContent = editor;
            } else if (editorId === 'content_2_input') {
                tinyMCEContent2 = editor;
            }
        }
    });
}

// Lang değiştiğinde count'u yeniden hesapla - Global fonksiyon
window.getCount = function(lang) {
    // type_id, customer_id, website_id ve lang değerlerini al
    var typeId = $('#form_type_id').val();
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer select'lerde değer yoksa session'dan al
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // Gerekli değerler yoksa işlem yapma
    if (!typeId || !customerId || !websiteId || !lang) {
        console.log('getCount: Gerekli parametreler eksik', {typeId, customerId, websiteId, lang});
        return;
    }
    
    // Count select'i kontrol et - eğer yoksa işlem yapma
    var countSelect = $('#count');
    if (countSelect.length === 0) {
        console.log('getCount: Count select bulunamadı');
        return;
    }
    
    // Backend'e istek gönder
    var url = '<?php echo e(route('get-count-for-lang')); ?>';
    $.get(url, {
        type_id: typeId,
        customer_id: customerId,
        website_id: websiteId,
        lang: lang
    }, function(response) {
        if (response.has_count) {
            // Count select'ini güncelle
            var currentCount = parseInt(countSelect.val()) || 1;
            var newCount = response.count;
            
            // Select'i temizle
            countSelect.empty();
            
            // Yeni seçenekleri ekle (count + 1'e kadar)
            for (var i = 1; i <= newCount + 1; i++) {
                var option = $('<option></option>')
                    .attr('value', i)
                    .text(i);
                
                // Eğer yeni eklenen için +1 ise seçili yap
                if (i === newCount + 1) {
                    option.attr('selected', 'selected');
                }
                
                countSelect.append(option);
            }
        }
    }).fail(function(xhr, status, error) {
        console.log('getCount: Count hesaplanırken hata oluştu', error, xhr.responseText);
    });
};

<?php if(!isset($isUpdate) || !$isUpdate): ?>
// Liste sayfasından type_id ile gelindiyse create formda tip seçili ve inner form otomatik yüklensin
var createPageSelectedTypeId = <?php echo e(isset($selectedTypeId) && $selectedTypeId ? (int)$selectedTypeId : 'null'); ?>;

function loadWebsitesForCreate(customerId) {
    // Öncelikle parametre olarak gelen customerId'yi kullan
    // Eğer customerId yoksa session'dan customer_id al, o da yoksa boş kabul et
    if (!customerId) {
        customerId = sessionCustomerId;
        if (!customerId) {
            $('#website_id_div').html('');
            $('#type_id_div').html('');
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
            return;
        }
    }
    
    // Route helper kullanarak doğru URL'i oluştur
    var url = '<?php echo e(route('get-websites', ['customerId' => 'CUSTOMER_ID'])); ?>';
    url = url.replace('CUSTOMER_ID', customerId);
    $.get(url, function(data) {
        $('#website_id_div').html(data);
        $('#type_id_div').html('');
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
        
        // Websites yüklendikten sonra onchange event'ini tekrar bağla
        $('#website_id').off('change').on('change', function() {
            loadTypesForCreate();
        });
        
        // Websites yüklendikten sonra, eğer bir website seçiliyse otomatik olarak types'ları yükle
        setTimeout(function() {
            var websiteId = $('#website_id').val();
            if (websiteId) {
                loadTypesForCreate();
            }
        }, 100);
    }).fail(function(xhr, status, error) {
        console.error('Websites yüklenirken hata oluştu:', error, xhr.responseText);
    });
}

function loadTypesForCreate() {
    // Öncelikle create sayfasındaki select'lerden değerleri al
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer create sayfasındaki select'lerde değer yoksa session'dan al
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // İkisi de null değilse types çek
    if (customerId && websiteId) {
        // Route'u dinamik olarak oluştur - base URL'i al ve customerId ile websiteId ile tamamla
        var routeBase = '<?php echo e(route('get-types', ['customerId' => 0, 'websiteId' => 0])); ?>';
        var url = routeBase.replace('/0/0', '/' + customerId + '/' + websiteId);
        $.get(url, function(data) {
            $('#type_id_div').html(data);
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        }).fail(function(xhr, status, error) {
            console.error('Types yüklenirken hata oluştu:', error, 'Status:', xhr.status, 'Response:', xhr.responseText);
            $('#type_id_div').html('');
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        });
    } else {
        $('#type_id_div').html('');
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
    }
}

var currentFields = [];
var currentSubmit = <?php echo e($submit ? 1 : 0); ?>;
var currentRoute = '<?php echo e(route('content-create-update-post')); ?>';

function loadInnerForm(typeId) {
    if (!typeId) {
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
        currentFields = [];
        return;
    }
    
    // Type ID'yi hidden input'a kaydet
    $('#form_type_id').val(typeId);
    
    // Lang değerini al
    var lang = $('#lang').val() || 'TR';
    
    // URL'i oluştur - lang parametresi ile
    // Route: /load-inner-form/{type_id}/{post_id?}/{lang?}
    var url = '<?php echo e(route('content-load-inner-form', ['type_id' => 'TYPE_ID', 'post_id' => 0, 'lang' => 'LANG'])); ?>';
    url = url.replace('TYPE_ID', typeId).replace('LANG', lang);
    $.get(url, function(data) {
        $('#inner_form_container').html(data);
        $('#submit_button_div').show();
        
        // Fields'ları JavaScript'e aktar
        var fieldsScript = $('#inner_form_container').find('script[data-fields]');
        if (fieldsScript.length > 0) {
            currentFields = JSON.parse(fieldsScript.attr('data-fields'));
            currentSubmit = parseInt(fieldsScript.attr('data-submit')) || 0;
            currentRoute = fieldsScript.attr('data-route') || '<?php echo e(route('content-create-update-post')); ?>';
            
            // Type slug'ını sakla
            var typeSlug = fieldsScript.attr('data-type-slug') || '';
            if (typeSlug) {
                $('#form_type_slug').remove(); // Eğer varsa önceki hidden input'u kaldır
                $('<input>').attr({
                    type: 'hidden',
                    id: 'form_type_slug',
                    value: typeSlug
                }).appendTo('form');
            }
        }
        
        // Lang değiştiğinde getCount fonksiyonunu çağır
        setTimeout(function() {
            var lang = $('#lang').val();
            if (lang && currentFields && currentFields.indexOf('count') !== -1) {
                if (typeof window.getCount === 'function') {
                    window.getCount(lang);
                }
            }
        }, 200);
        
        // TinyMCE editörlerini başlat - inner form yüklendikten sonra
        function initTinyMCEForCreate() {
            // TinyMCE script'inin yüklendiğinden emin ol
            if (typeof tinymce === 'undefined') {
                setTimeout(initTinyMCEForCreate, 100);
                return;
            }
            
            // Önce mevcut TinyMCE editörlerini kaldır (eğer varsa)
            if (tinymce.get('content_input')) {
                tinymce.get('content_input').remove();
            }
            if (tinymce.get('content_2_input')) {
                tinymce.get('content_2_input').remove();
            }
            
            // Sonra yeni editörleri başlat
            if (currentFields && currentFields.indexOf('content') !== -1) {
                const contentTextarea = document.getElementById('content_input');
                if (contentTextarea) {
                    // Textarea'nın DOM'da olduğundan emin ol
                    setTimeout(function() {
                        initTinyMCE('content_input');
                    }, 100);
                }
            }
            
            if (currentFields && currentFields.indexOf('content_2') !== -1) {
                const content2Textarea = document.getElementById('content_2_input');
                if (content2Textarea) {
                    // Textarea'nın DOM'da olduğundan emin ol
                    setTimeout(function() {
                        initTinyMCE('content_2_input');
                    }, 100);
                }
            }
        }
        
        setTimeout(initTinyMCEForCreate, 500);
    }).fail(function(xhr) {
        var detail = '';
        if (xhr.responseJSON) {
            detail = xhr.responseJSON.error || xhr.responseJSON.message || '';
        }
        if (!detail && xhr.responseText) {
            var plain = xhr.responseText.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            detail = plain.substring(0, 800);
        }
        if (!detail) {
            detail = (xhr.status || '') + ' ' + (xhr.statusText || '');
        }
        Swal.fire({
            icon: 'error',
            title: '<?php echo e(__('content.form_load_error')); ?>',
            html: '<p style="text-align:left;font-size:13px;word-break:break-word;max-height:240px;overflow:auto">' +
                $('<div>').text(detail).html() + '</p>'
        });
    });
}

$(document).ready(function() {
    // Lang değiştiğinde hem inner form'u yeniden yükle hem de count'u güncelle
    // Not: getCount fonksiyonu global scope'ta tanımlı (window.getCount)
    $('#lang').on('change', function() {
        var lang = $(this).val();
        var typeId = $('#form_type_id').val();
        
        if (typeId) {
            // TinyMCE editörleri kaldır
            if (tinymce.get('content_input')) {
                tinymce.get('content_input').remove();
            }
            if (tinymce.get('content_2_input')) {
                tinymce.get('content_2_input').remove();
            }
            
            // Inner form'u yeniden yükle
            loadInnerForm(typeId);
            
            // Count'u güncelle - getCount global fonksiyon
            if (typeof window.getCount === 'function') {
                window.getCount(lang);
            }
        }
    });
    
    
    // Sayfa yüklendiğinde eğer customer_id ve website_id varsa otomatik types yükle
    // Öncelikle create sayfasındaki select'lerden kontrol et, yoksa session'dan al
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer create sayfasındaki select'lerde değer yoksa session'dan kontrol et
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // İkisi de null değilse ve type_id_div boşsa types yükle
    // Liste sayfasından type_id ile gelindiyse type select zaten blade'de dolu, sadece inner form'u yükle
    if (createPageSelectedTypeId && $('#type_id').length && $('#type_id').val()) {
        loadInnerForm(createPageSelectedTypeId);
        return;
    }
    if (customerId && websiteId && customerId !== 'null' && websiteId !== 'null') {
        // Route'u dinamik olarak oluştur
        var routeBase = '<?php echo e(route('get-types', ['customerId' => 0, 'websiteId' => 0])); ?>';
        var url = routeBase.replace('/0/0', '/' + customerId + '/' + websiteId);
        $.get(url, function(data) {
            $('#type_id_div').html(data);
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        }).fail(function() {
            console.log('Types yüklenirken hata oluştu');
        });
    }
});
<?php endif; ?>

<?php if(isset($isUpdate) && $isUpdate): ?>
// Update mode variables
var currentFields = <?php echo json_encode(isset($fields) ? $fields : [], 15, 512) ?>;
var currentRoute = '<?php echo e(route('content-create-update-post')); ?>';

// Alanı (görsel / youtube vb.) sunucuda temizle — onay sonrası empty_field rotasına gider
function emptyField(id, field) {
    Swal.fire({
        title: field + ' silinecek eminmisiniz',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet!',
        cancelButtonText: 'Hayır'
    }).then(function (result) {
        if (result.isConfirmed) {
            var url = "<?php echo e(url('/content/empty_field')); ?>/" + encodeURIComponent(id) + "/" + encodeURIComponent(field);
            window.location.href = url;
        }
    });
    return false;
}

// Load images when images tab is clicked
function loadPostImages(postId) {
    var container = $('#images-container');
    var url = '<?php echo e(route('post-images', ['post_id' => 'PLACEHOLDER'])); ?>';
    url = url.replace('PLACEHOLDER', postId);
    
    // Loading göster
    container.html('<p class="text-muted text-center"><?php echo e(__('content.loading')); ?>...</p>');
    
    $.get(url, function(data) {
        container.html(data);
        container.data('loaded', true);
    }).fail(function() {
        container.html('<p class="text-danger text-center"><?php echo e(__('content.load_error')); ?></p>');
    });
}

// Load keywords when keywords tab is clicked
function loadPostKeywords(postId) {
    var container = $('#keywords-container');
    var url = '<?php echo e(route('post-keywords', ['post_id' => 'PLACEHOLDER'])); ?>';
    url = url.replace('PLACEHOLDER', postId);
    
    // Loading göster
    container.html('<p class="text-muted text-center"><?php echo e(__('content.loading')); ?>...</p>');
    
    $.get(url, function(data) {
        container.html(data);
        container.data('loaded', true);
    }).fail(function() {
        container.html('<p class="text-danger text-center"><?php echo e(__('content.load_error')); ?></p>');
    });
}

// Initialize TinyMCE editors for update mode
<?php if(isset($fields) && (in_array('content',$fields) || in_array('content_2',$fields))): ?>
$(document).ready(function() {
    setTimeout(function() {
        <?php if(isset($fields) && in_array('content', $fields)): ?>
        const contentTextarea = document.getElementById('content_input');
        if (contentTextarea) {
            initTinyMCE('content_input');
        }
        <?php endif; ?>
        
        <?php if(isset($fields) && in_array('content_2', $fields)): ?>
        const content2Textarea = document.getElementById('content_2_input');
        if (content2Textarea) {
            initTinyMCE('content_2_input');
        }
        <?php endif; ?>
    }, 300);
});
<?php endif; ?>
<?php endif; ?>

// Tab functionality
$(document).ready(function() {
    $('a[data-toggle="tab"]').on('click', function (e) {
        e.preventDefault();
        var target = $(this).attr('href');
        $('.nav-tabs a').removeClass('active');
        $('.tab-pane').removeClass('active');
        $(this).addClass('active');
        $(target).addClass('active');
        
        // Submit button'u kontrol et
        if (target === '#form-content') {
            // Form tab'ı seçildiğinde submit button'u göster
            $('#submit_button_div').show();
        } else if (target === '#images-content') {
            // Images tab'ı seçildiğinde submit button'u gizle
            $('#submit_button_div').hide();
            
            // Images tab'a tıklandığında resimleri yükle
            if (typeof loadPostImages === 'function') {
                loadPostImages(<?php echo e(isset($post) ? $post->id : 0); ?>);
            }
        } else if (target === '#keywords-content') {
            // Keywords tab'ı seçildiğinde submit button'u gizle
            $('#submit_button_div').hide();
            
            // Keywords tab'a tıklandığında keywords'leri yükle
            if (typeof loadPostKeywords === 'function') {
                loadPostKeywords(<?php echo e(isset($post) ? $post->id : 0); ?>);
            }
        }
    });
    
    // İçerik değiştir select'i için onchange event
    $('#change_content_select').on('change', function() {
        var postId = $(this).val();
        if (postId) {
            var url = "<?php echo e(route('content-update', ':id')); ?>";
            url = url.replace(':id', postId);
            window.location.href = url;
        }
    });
});

<?php if($submit==1): ?>
<?php else: ?>
async function formSubmit() {
    let error = false;
    
    // TinyMCE editörlerinden içeriği textarea'lara aktar
    fillblog();

    var $categorySelect = $('#category_id');
    if ($categorySelect.length && $categorySelect.is('select') && !$categorySelect.val()) {
        $categorySelect.focus();
        Swal.fire({
            icon: 'error',
            text: '<?php echo e(__('content.parent_post_required')); ?>'
        });
        return false;
    }
    
    <?php if(!isset($isUpdate) || !$isUpdate): ?>
    // Validasyonlar - Create mode
    if (!$('#customer_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '<?php echo e(__('content.select_customer')); ?>'
        });
        return false;
    }
    
    if (!$('#website_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '<?php echo e(__('content.select_website')); ?>'
        });
        return false;
    }
    
    if (!$('#type_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '<?php echo e(__('content.select_type')); ?>'
        });
        return false;
    }
    
    // Inner form'daki field'ları kontrol et
    var excludedFields = ['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill'];
    for (var i = 0; i < currentFields.length; i++) {
        var field = currentFields[i];
        if (excludedFields.indexOf(field) === -1) {
            if ($('#' + field).val() == '') {
                $('#' + field).focus();
                Swal.fire({
                    icon: 'error',
                    text: field + ' giriniz'
                });
                error = true;
                return false;
            }
        }
    }
    <?php else: ?>
    // Update mode: Fields validation
    var excludedFields = ['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill'];
    <?php if(isset($fields)): ?>
    <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if(  !in_array($field,['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill'])): ?>
        if ($('#<?php echo e($field); ?>').val() == '') {
            $('#<?php echo e($field); ?>').focus();
            Swal.fire({
                icon: 'error',
                text: '<?php echo e($field); ?> giriniz'
            });
            error = true;
            return false;
        }
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <?php endif; ?>
    <?php endif; ?>
    
    var formData = new FormData(document.getElementById('content-form'));
    $('#submit_button').prop('disabled', true);
    
    // save fonksiyonunun promise'ini bekleyerek response'u al
    save(formData, currentRoute, '', '').then(function(response) {
        var afterProcess = $('#after_process').val() || 'stay';
        
        <?php if(isset($isUpdate) && $isUpdate && isset($post)): ?>
        // Update modunda
        if (afterProcess === 'list') {
            // İçerik listesine geri dön - lang + type ile
            var typeSlug = '<?php echo e(isset($type) ? $type->slug : ""); ?>';
            var lang = $('#lang').val() || 'all';
            
            // Eğer type slug yoksa type_id kullan
            if (!typeSlug) {
                typeSlug = $('#form_type_id').val() || '';
            }
            
            // URL'i oluştur - type slug ve lang ile
            var url = "<?php echo e(route('content-list', ['type' => 'TYPE_SLUG', 'lang' => 'LANG'])); ?>";
            url = url.replace('TYPE_SLUG', typeSlug).replace('LANG', lang);
            
            window.open(url, "_self");
        } else {
            // Güncelleme sonrası yenilemeden önce 3 sn bekle
            setTimeout(function () {
                location.reload();
            }, 3000);
        }
        <?php else: ?>
        // Create modunda
        if (afterProcess === 'list') {
            // İçerik listesine geri dön - lang + type ile
            var lang = $('#lang').val() || 'all';
            
            // Type slug'ını kullan - önce hidden input'tan kontrol et
            var typeSlug = $('#form_type_slug').val() || '';
            // Eğer type slug yoksa type_id kullan
            if (!typeSlug) {
                typeSlug = $('#form_type_id').val() || '';
            }
            
            // URL'i oluştur - type slug ve lang ile
            var url = "<?php echo e(route('content-list', ['type' => 'TYPE_SLUG', 'lang' => 'LANG'])); ?>";
            url = url.replace('TYPE_SLUG', typeSlug).replace('LANG', lang);
            
            window.open(url, "_self");
        } else if (afterProcess === 'new') {
            // Yeni içerik ekle sayfasına dön
            var url = "<?php echo e(route('content-create')); ?>";
            window.location.href = url;
        } else {
            // stay_on_update_page seçiliyse oluşturulan post'un update sayfasına yönlendir
            // Swal kapandıktan sonra yönlendirme yap
            Swal.fire({
                title: 'Tebrikler',
                text: response.message || 'İçerik başarıyla oluşturuldu',
                icon: 'success',
                confirmButtonText: 'Tamamdır'
            }).then(() => {
                if (response && response.data && response.data.post_id) {
                    var updateUrl = "<?php echo e(route('content-update', ':id')); ?>";
                    updateUrl = updateUrl.replace(':id', response.data.post_id);
                    window.location.href = updateUrl;
                } else {
                    // Post ID yoksa sayfayı yenile
                    location.reload();
                }
            });
        }
        <?php endif; ?>
    }).catch(function(error) {
        // Hata durumunda butonu tekrar aktif et
        $('#submit_button').prop('disabled', false);
        console.error('Form submit hatası:', error);
    });
}
<?php endif; ?>
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/content_form.blade.php ENDPATH**/ ?>