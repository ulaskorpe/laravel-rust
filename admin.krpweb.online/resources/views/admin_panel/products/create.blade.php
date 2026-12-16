@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{url('/richtexteditor/rte_theme_default.css')}}">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 650px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('products.create_title') }}</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">
                    <form id="product-form" action="{{ route('Products.store') }}" method="POST" enctype="multipart/form-data"
                    onsubmit="return false;">
                        @csrf
                        <input type="hidden" name="role_id" value="4">

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="product_customer_id" class="form-control-label"><b>{{ __('products.customer_label') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <select name="customer_id" id="product_customer_id" class="form-control" required onchange="loadProductWebsites(this.value)">
                                    <option value="">{{ __('products.select_customer') }}</option>
                                    @foreach($customers ?? [] as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id', $selectedCustomerId ?? '') == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                @error('customer_id')
                                    <small class="form-text text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="product_website_id" class="form-control-label"><b>{{ __('products.website_label') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <select name="website_id" id="product_website_id" class="form-control" required disabled onchange="loadRootCategoriesForProduct()">
                                    <option value="">{{ __('products.select_website') }}</option>
                                    @if($selectedCustomerId)
                                        @foreach(\App\Models\WebSite::where('customer_id', $selectedCustomerId)->orderBy('domain')->get() as $ws)
                                            <option value="{{ $ws->id }}" {{ old('website_id', $selectedWebsiteId ?? '') == $ws->id ? 'selected' : '' }}>{{ $ws->domain }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                @error('website_id')
                                    <small class="form-text text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="title" class="form-control-label"><b>{{ __('products.title_label') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="text" name="title" id="title" class="form-control" value="{{ old('title') }}" required>
                            </div>
                        </div>

                        <input type="hidden" name="slug" id="slug" value="">

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="selected_category_id" class="form-control-label"><b>{{ __('products.category_label') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="hidden" name="selected_category_id" id="selected_category_id" value="{{ old('selected_category_id', 0) }}">
                                <div id="category_selects_container">
                                    <select name="category_level_0" id="category_level_0" class="form-control category-select" data-level="0" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, 1)">
                                        <option value="0">{{ __('products.category_select') }}</option>
                                        @foreach($rootCategories ?? [] as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <small class="form-text text-danger" id="category_error" style="display: none;">{{ __('products.category_error') }}</small>
                            </div>
                        </div>

                        <div class="row form-group" id="product_count_div" style="display: none;">
                            <div class="col col-md-3">
                                <label for="count" class="form-control-label"><b>{{ __('products.count_label') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <select name="count" id="count" class="form-control">
                                    <option value="1">1</option>
                                </select>
                                <small class="form-text text-muted">{{ __('products.count_description') }}</small>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="prologue" class="form-control-label"><b>{{ __('products.prologue_label') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <textarea name="prologue" id="prologue" rows="3" class="form-control" placeholder="{{ __('products.prologue_placeholder') }}">{{ old('prologue') }}</textarea>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="product" class="form-control-label"><b>{{ __('products.description_label') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <textarea name="product" id="product" class="form-control richtext" style="height: 300px">{{ old('product') }}</textarea>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="start_price" class="form-control-label"><b>{{ __('products.start_price_label') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="number" name="start_price" id="start_price" class="form-control" step="0.01" value="{{ old('start_price') }}" required>
                            </div>
                        </div>

                        <input type="hidden" name="buy_now_price" value="0">
                        <input type="hidden" name="bid_price" value="0">

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="youtube_link" class="form-control-label"><b>{{ __('products.youtube_link_label') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="text" name="youtube_link" id="youtube_link" class="form-control" value="{{ old('youtube_link') }}" placeholder="{{ __('products.youtube_link_placeholder') }}" onchange="updateYouTubeThumbnailCreate()">
                                <div class="mt-2" id="youtube-thumbnail-container" style="display: none;"></div>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label class="form-control-label"><b>{{ __('products.approval_status_label') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <label class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" name="verified" id="verified" value="1" {{ old('verified') ? 'checked' : '' }}>
                                    <span class="custom-control-indicator"></span>
                                    <span class="custom-control-description" id="approval-status-text">{{ old('verified') ? __('products.approved') : __('products.not_approved') }}</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
               <button type="button" class="btn btn-primary" onclick="productFormSubmit()" id="submit_button_product">
                                <span id="submit_text_product">{{ __('products.save') }}</span>
                                <span id="submit_loading_product" style="display: none;">
                                    <i class="icon-spinner icon-spin"></i> {{ __('products.saving') }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script src="{{url('/richtexteditor/rte.js')}}" type="text/javascript"></script>
<script src="{{url('/richtexteditor/plugins/all_plugins.js')}}" type="text/javascript"></script>
<script src="{{url('/assets/js/categories2.js')}}" type="text/javascript"></script>
<script>
var editorProductInstance = null;

// Create formunda customer_id ve website_id form alanlarından alınır (AJAX parametreleri için)
function getProductCustomerWebsiteParams() {
    return {
        customer_id: $('#product_customer_id').val() || '',
        website_id: $('#product_website_id').val() || ''
    };
}

// Seçilen customer'a ait website listesini yükle (create formu)
function loadProductWebsites(customerId) {
    var websiteSelect = document.getElementById('product_website_id');
    if (!websiteSelect) return;
    websiteSelect.disabled = true;
    websiteSelect.innerHTML = '<option value="">{{ __("products.select_website") }}</option>';
    $('#category_selects_container').html('<select name="category_level_0" id="category_level_0" class="form-control category-select" data-level="0" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, 1)"><option value="0">{{ __("products.category_select") }}</option></select>');
    $('#selected_category_id').val(0);
    $('#product_count_div').hide();
    if (!customerId) {
        websiteSelect.disabled = true;
        return;
    }
    var url = '{{ route("products.get-websites", ":customerId") }}'.replace(':customerId', customerId);
    fetch(url)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            websiteSelect.innerHTML = '<option value="">{{ __("products.select_website") }}</option>';
            if (data && data.length > 0) {
                data.forEach(function(w) {
                    var opt = document.createElement('option');
                    opt.value = w.id;
                    opt.textContent = w.domain;
                    websiteSelect.appendChild(opt);
                });
            }
            websiteSelect.disabled = false;
        })
        .catch(function(err) {
            console.error('Websites yüklenirken hata:', err);
            websiteSelect.disabled = false;
        });
}

// Website seçildiğinde root kategorileri yükle (create formu)
function loadRootCategoriesForProduct() {
    var customerId = $('#product_customer_id').val();
    var websiteId = $('#product_website_id').val();
    var container = $('#category_selects_container');
    var firstSelect = $('#category_level_0');
    if (!customerId || !websiteId) {
        if (firstSelect.length) {
            firstSelect.find('option').not(':first').remove();
        }
        $('#selected_category_id').val(0);
        $('#product_count_div').hide();
        return;
    }
    var url = '{{ route("products.get-category-children", 0) }}'.replace('/0', '/0') + '?customer_id=' + encodeURIComponent(customerId) + '&website_id=' + encodeURIComponent(websiteId);
    $.get(url, function(data) {
        var options = '<option value="0">{{ __("products.category_select") }}</option>';
        if (data && data.success && data.categories && data.categories.length > 0) {
            data.categories.forEach(function(c) {
                options += '<option value="' + c.id + '">' + (c.name || '') + '</option>';
            });
        }
        if (firstSelect.length) {
            firstSelect.html(options);
        } else {
            container.html('<select name="category_level_0" id="category_level_0" class="form-control category-select" data-level="0" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, 1)">' + options + '</select>');
        }
        removeCategoryLevels(1);
        $('#selected_category_id').val(0);
        $('#category_error').hide();
        $('#product_count_div').hide();
    }).fail(function() {
        container.find('select').first().html('<option value="0">{{ __("products.category_select") }}</option>');
    });
}

// Global fonksiyonlar - kategori seçimi için (address form yapısına göre)
function loadCategoryLevel(selectedCategoryId = 0, parentCategoryId = null, level = 1) {
    const selectedParentId = parentCategoryId || $('#category_level_' + (level - 1)).val();
    const params = getProductCustomerWebsiteParams();

    if (!selectedParentId || selectedParentId == 0) {
        // Parent seçilmediyse, bu seviyeden sonraki tüm select'leri temizle
        removeCategoryLevels(level);
        $('#selected_category_id').val(0);
        $('#product_count_div').hide();
        $('#category_error').hide();
        return;
    }

    // Alt kategorileri yükle (create formunda customer_id ve website_id gönder)
    $.ajax({
        url: '{{ route("products.get-category-children", 0) }}'.replace('/0', '/' + selectedParentId) + (params.customer_id ? '?customer_id=' + encodeURIComponent(params.customer_id) + '&website_id=' + encodeURIComponent(params.website_id) : ''),
        type: 'GET',
        dataType: 'json',
        timeout: 10000, // 10 saniye timeout
        success: function(data) {
            if (data && data.success && data.categories && data.categories.length > 0) {
                // Mevcut alt seviyeleri temizle
                removeCategoryLevels(level);

                // Yeni select oluştur
                const selectHtml = `
                    <select name="category_level_${level}" id="category_level_${level}" class="form-control category-select" data-level="${level}" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, ${level + 1})">
                        <option value="0">{{ __('products.subcategory_select') }}</option>
                        ${data.categories.map(cat => `<option value="${cat.id}" ${(selectedCategoryId && cat.id == selectedCategoryId) ? 'selected' : ''}>${cat.name}</option>`).join('')}
                    </select>
                `;

                $('#category_selects_container').append(selectHtml);
                $('#category_error').hide();
                
                // Parent kategoriyi seçili olarak işaretle (herhangi bir seviyedeki kategori seçilebilir)
                $('#selected_category_id').val(selectedParentId);
                if (typeof window.updateProductCount === 'function') {
                    window.updateProductCount(selectedParentId, 0);
                }

                // Eğer selectedCategoryId varsa ve bu seviyedeki kategorilerden biri ise, bir sonraki seviyeyi de yükle
                if (selectedCategoryId && selectedCategoryId > 0) {
                    // selectedCategoryId'nin bu seviyedeki kategorilerden biri olup olmadığını kontrol et
                    const selectedCategoryExists = data.categories.some(cat => cat.id == selectedCategoryId);
                    if (selectedCategoryExists) {
                        // selectedCategoryId bu seviyede, bir sonraki seviyeyi yükle
                        setTimeout(function() {
                            loadCategoryLevel(selectedCategoryId, selectedCategoryId, level + 1);
                        }, 100);
                    }
                }
                } else {
                    // Alt kategori yoksa, bu kategori seçilebilir
                    // selectedCategoryId varsa onu kullan, yoksa selectedParentId'yi kullan
                    const finalCategoryId = selectedCategoryId && selectedCategoryId > 0 ? selectedCategoryId : selectedParentId;
                    $('#selected_category_id').val(finalCategoryId);
                    $('#category_error').hide();
                    removeCategoryLevels(level);
                    updateProductCount(finalCategoryId, 0);
                }
        },
        error: function(xhr, status, error) {
            console.error('{{ __('products.js_loading_categories_error') }}', error, xhr);
            // Hata durumunda direkt kategoriyi seç
            $('#selected_category_id').val(selectedParentId);
            $('#category_error').hide();
            removeCategoryLevels(level);
            updateProductCount(selectedParentId, 0);
        }
    });
}

// Belirli seviyeden sonraki tüm select'leri temizle
function removeCategoryLevels(fromLevel) {
    for (let i = fromLevel; i < 10; i++) { // Maksimum 10 seviye
        $('#category_level_' + i).remove();
    }
}

// Create formu için YouTube önizleme ve temizleme (ürün henüz yok, productId yok)
function updateYouTubeThumbnailCreate() {
    const youtubeLink = $('#youtube_link').val().trim();
    const container = $('#youtube-thumbnail-container');

    if (youtubeLink === '') {
        container.hide().empty();
        return;
    }

    const urlPatterns = [
        /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/,
        /youtube\.com\/watch\?.*v=([^&\n?#]+)/
    ];
    let videoId = '';
    for (let pattern of urlPatterns) {
        const match = youtubeLink.match(pattern);
        if (match && match[1]) {
            videoId = match[1];
            break;
        }
    }

    if (videoId) {
        const thumbnailUrl = 'https://img.youtube.com/vi/' + videoId + '/hqdefault.jpg';
        const thumbnailHtml = '<span class="d-block mb-1">{{ __("products.youtube_thumbnail") }}</span>' +
            '<div class="position-relative" style="display: inline-block;">' +
            '<img src="' + thumbnailUrl + '" alt="YouTube Thumbnail" class="img-thumbnail" style="max-width: 320px; max-height: 180px; cursor: pointer;" onclick="openYouTubeModalCreate(\'' + videoId + '\')">' +
            '<button type="button" class="btn btn-danger btn-sm" style="position: absolute; top: 5px; right: 5px; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.3);" onclick="event.stopPropagation(); clearYouTubePreviewCreate();" title="{{ __("products.delete_video") }}">' +
            '<i class="icon-trash"></i> {{ __("products.delete_video") }}' +
            '</button>' +
            '</div>';
        container.html(thumbnailHtml).show();
    } else {
        container.hide().empty();
    }
}

function clearYouTubePreviewCreate() {
    Swal.fire({
        title: '{{ __("products.youtube_clear_confirm_title") }}',
        text: '{{ __("products.youtube_clear_confirm_text") }}',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '{{ __("products.delete_video_confirm_yes") }}',
        cancelButtonText: '{{ __("products.delete_video_confirm_no") }}'
    }).then((result) => {
        if (result.isConfirmed) {
            $('#youtube_link').val('');
            $('#youtube-thumbnail-container').hide().empty();
        }
    });
}

function openYouTubeModalCreate(videoId) {
    const modalHtml = `
        <div class="modal fade" id="youtubeModal" tabindex="-1" role="dialog" aria-labelledby="youtubeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="youtubeModalLabel">{{ __("products.youtube_video") }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="closeYouTubeModalCreate()">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="embed-responsive embed-responsive-16by9">
                            <iframe class="embed-responsive-item" src="https://www.youtube.com/embed/${videoId}" allowfullscreen></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    const existingModal = document.getElementById('youtubeModal');
    if (existingModal) existingModal.remove();
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    const modal = document.getElementById('youtubeModal');
    if (!modal) return;
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#youtubeModal').modal('show');
        jQuery('#youtubeModal').on('hidden.bs.modal', function () { jQuery(this).remove(); });
    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        modal.addEventListener('hidden.bs.modal', function () { modal.remove(); });
    } else {
        modal.style.display = 'block';
        modal.style.zIndex = '1050';
        modal.classList.add('in', 'show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        document.body.style.paddingRight = '15px';
        let backdrop = document.getElementById('youtubeModalBackdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade in';
            backdrop.id = 'youtubeModalBackdrop';
            backdrop.style.zIndex = '1040';
            backdrop.style.position = 'fixed';
            backdrop.style.top = '0'; backdrop.style.right = '0'; backdrop.style.bottom = '0'; backdrop.style.left = '0';
            backdrop.style.backgroundColor = '#000';
            backdrop.style.opacity = '0.5';
            backdrop.onclick = closeYouTubeModalCreate;
            document.body.appendChild(backdrop);
        }
    }
}

function closeYouTubeModalCreate() {
    const modal = document.getElementById('youtubeModal');
    if (!modal) return;
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#youtubeModal').modal('hide');
    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) bsModal.hide();
        else hideYouTubeModalManuallyCreate();
    } else {
        hideYouTubeModalManuallyCreate();
    }
}

function hideYouTubeModalManuallyCreate() {
    const modal = document.getElementById('youtubeModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('in', 'show');
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        const backdrop = document.getElementById('youtubeModalBackdrop');
        if (backdrop) { backdrop.remove(); }
        modal.remove();
    }
}

$(document).ready(function() {
    // RTE Editor başlatma - script'ler yüklendikten sonra
    setTimeout(function() {
        const productTextarea = document.getElementById('product');
        if (productTextarea && typeof RichTextEditor !== 'undefined') {
            try {
                editorProductInstance = new RichTextEditor(productTextarea);
                console.log('RTE Editor başlatıldı');
            } catch (e) {
                console.error('RTE Editor başlatılamadı:', e);
            }
        } else {
            console.error('RTE Editor: textarea bulunamadı veya RichTextEditor tanımlı değil');
        }
    }, 200);

    // Başlıktan slug oluştur (content_form'daki gibi)
    $('#title').on('input', function() {
        const title = $(this).val();
        if (title) {
            $('#slug').val(slugify(title));
        }
    });

    // Sayfa yüklendiğinde YouTube link varsa (validation hatası sonrası) önizlemeyi göster
    if ($('#youtube_link').val().trim()) {
        updateYouTubeThumbnailCreate();
    }

    // Create formu: website select'te seçenek varsa (validation hatası sonrası) etkinleştir ve root kategorileri yükle
    var $websiteSelect = $('#product_website_id');
    if ($websiteSelect.length && $websiteSelect.find('option').length > 1) {
        $websiteSelect.prop('disabled', false);
        if ($websiteSelect.val()) {
            loadRootCategoriesForProduct();
        }
    }

    // Onay durumu checkbox değiştiğinde metni güncelle
    $('#verified').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('#approval-status-text').text(isChecked ? '{{ __("products.approved") }}' : '{{ __("products.not_approved") }}');
    });

    // Kategori seçimi - her seviyede count göster
    $(document).on('change', '.category-select', function() {
        const selectedCategoryId = $(this).val();
        const level = parseInt($(this).data('level')) || 0;

        if (!selectedCategoryId || selectedCategoryId == 0) {
            // Kategori seçimi kaldırıldıysa, alt seviyeleri temizle
            removeCategoryLevels(level + 1);
            $('#selected_category_id').val(0);
            $('#product_count_div').hide();
            $('#category_error').hide();
            return;
        }

        // Her kategori seçiminde count'u güncelle (seçim tamamlanmadan da)
        $('#selected_category_id').val(selectedCategoryId);
        $('#category_error').hide();
        updateProductCount(selectedCategoryId, 0);

        // Bir sonraki seviye var mı kontrol et
        const nextSelect = $('#category_level_' + (level + 1));
        if (nextSelect.length == 0 || nextSelect.val() == 0 || nextSelect.val() == '0') {
            // Alt kategori yoksa veya seçilmemişse, bu kategoriyi seçili olarak işaretle
            // (Zaten yukarıda selected_category_id set edildi)
        }
    });

});


// Count güncelleme fonksiyonu (create formunda customer_id ve website_id gönderilir)
function updateProductCount(categoryId, currentCount) {
    if (!categoryId || categoryId == 0) {
        $('#product_count_div').hide();
        return;
    }
    var params = getProductCustomerWebsiteParams();
    var url = '{{ route("products.get-count", 0) }}'.replace('/0', '/' + categoryId);
    if (params.customer_id && params.website_id) {
        url += '?customer_id=' + encodeURIComponent(params.customer_id) + '&website_id=' + encodeURIComponent(params.website_id);
    }

    $.ajax({
        url: url,
        type: 'GET',
        dataType: 'json',
        timeout: 10000, // 10 saniye timeout
        success: function(data) {
            if (!data) {
                console.error('{{ __('products.js_count_error_empty') }}');
                $('#product_count_div').hide();
                return;
            }

            const countSelect = $('#count');
            countSelect.empty();

            const productCount = data.product_count || 0; // Seçili kategoriye ait toplam kayıt sayısı
            const maxCount = data.max_count || 0; // En yüksek count değeri
            const currentProductCount = currentCount || 0;

            // Yeni ürün için: mevcut kayıt sayısı + 1'e kadar seçenekler
            // Örnek: 5 kayıt varsa, 1'den 6'ya kadar seçenekler (yeni kayıt 6. sırada olabilir)
            const maxSelectableCount = Math.max(productCount + 1, 1); // En az 1 olmalı

            for (let i = 1; i <= maxSelectableCount; i++) {
                const selected = (currentProductCount > 0 && i == currentProductCount) ? 'selected' : '';
                countSelect.append('<option value="' + i + '" ' + selected + '>' + i + '</option>');
            }

            // Eğer mevcut count yoksa (yeni kayıt), en sona ekle
            if (currentProductCount == 0) {
                countSelect.val(maxSelectableCount);
            }

            $('#product_count_div').show();
        },
        error: function(xhr, status, error) {
            console.error('{{ __('products.js_count_error') }}:', error, xhr);
            // Hata durumunda da count select'i göster, varsayılan değerle
            const countSelect = $('#count');
            if (countSelect.children().length == 0) {
                countSelect.append('<option value="1" selected>1</option>');
                $('#product_count_div').show();
            }
        }
    });
}

// Form submit fonksiyonu
function productFormSubmit() {
    // Hata sınıflarını temizle
    $('#title').removeClass('border-danger');
    $('#slug').removeClass('border-danger');
    $('#selected_category_id').removeClass('border-danger');
    $('#start_price').removeClass('border-danger');
    $('#product_customer_id').removeClass('border-danger');
    $('#product_website_id').removeClass('border-danger');
    $('#category_error').hide();

    const customerId = $('#product_customer_id').val();
    const websiteId = $('#product_website_id').val();
    if (!customerId || customerId === '') {
        $('#product_customer_id').focus().addClass('border-danger');
        Swal.fire({ icon: 'error', title: '{{ __("products.js_error_title") }}', text: '{{ __("products.customer_website_required") }}' });
        return false;
    }
    if (!websiteId || websiteId === '') {
        $('#product_website_id').focus().addClass('border-danger');
        Swal.fire({ icon: 'error', title: '{{ __("products.js_error_title") }}', text: '{{ __("products.customer_website_required") }}' });
        return false;
    }

    const title = $('#title').val().trim();
    const slug = $('#slug').val().trim();
    const categoryId = $('#selected_category_id').val();
    const startPrice = $('#start_price').val();

    // Validasyon kontrolleri
    if (title === '') {
        $('#title').focus();
        $('#title').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('products.js_error_title') }}',
            text: '{{ __('products.validation_title_required') }}'
        });
        return false;
    }

    if (slug === '') {
        $('#slug').focus();
        $('#slug').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('products.js_error_title') }}',
            text: '{{ __('products.validation_slug_required') }}'
        });
        return false;
    }

    if (!categoryId || categoryId == 0) {
        $('#category_error').show();
        Swal.fire({
            icon: 'error',
            title: '{{ __('products.js_error_title') }}',
            text: '{{ __('products.category_error') }}'
        });
        return false;
    }

    // Seçili kategoriyi al - herhangi bir seviyedeki kategori seçilebilir
    const finalCategoryId = $('#selected_category_id').val() || categoryId;
    if (!finalCategoryId || finalCategoryId == 0) {
        $('#category_error').show();
        Swal.fire({
            icon: 'error',
            title: '{{ __('products.js_error_title') }}',
            text: '{{ __('products.category_error') }}'
        });
        return false;
    }
    submitProductForm(finalCategoryId);
}

// Form submit fonksiyonu (global)
function submitProductForm(finalCategoryId) {
    const startPrice = $('#start_price').val();

    if (startPrice === '' || parseFloat(startPrice) <= 0) {
            $('#start_price').focus();
            $('#start_price').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                title: '{{ __('products.js_error_title') }}',
                text: '{{ __('products.validation_start_price_required') }}'
            });
            return false;
        }

        // Editor içeriğini senkronize et
        if (editorProductInstance) {
            editorProductInstance.syncToTextarea();
        }

        // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('product-form'));
    formData.set('selected_category_id', finalCategoryId);
    const route = '{{ route('Products.store') }}';
    save(formData, route, 'product-form', 'submit_button_product', 'reload');
    return false;
}

function slugify(str) {
    const turkishMap = {
        'ı': 'i', 'İ': 'i', 'ğ': 'g', 'Ğ': 'g',
        'ü': 'u', 'Ü': 'u', 'ş': 's', 'Ş': 's',
        'ö': 'o', 'Ö': 'o', 'ç': 'c', 'Ç': 'c'
    };

    return String(str)
        .split('')
        .map(char => {
            if (turkishMap[char]) {
                return turkishMap[char];
            }
            return char;
        })
        .join('')
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9 -]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-');
}
</script>
@endsection

