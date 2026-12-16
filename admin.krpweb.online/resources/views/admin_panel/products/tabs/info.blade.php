<form id="info-form" action="#" method="POST" enctype="multipart/form-data" onsubmit="return false;">
    @csrf
    @method('PUT')
    <input type="hidden" name="id" value="{{ $product->id }}">

<!-- Ürün Bilgileri -->
<div class="row form-group mb-4" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
    <div class="col-12">
        <h6 class="mb-3"><b>{{ __('products.product_info_title') }}</b></h6>
        <table class="table table-sm table-borderless mb-0">
            @if($product->customer)
            <tr>
                <td style="width: 150px;"><b>{{ __('products.customer') }}</b></td>
                <td>{{ $product->customer->name ?? '-' }}</td>
            </tr>
            @endif
            @if($product->website)
            <tr>
                <td><b>{{ __('products.website') }}</b></td>
                <td>{{ $product->website->domain ?? '-' }}</td>
            </tr>
            @endif
            @if($product->user)
            <tr>
                <td><b>{{ __('products.user') }}</b></td>
                <td>{{ $product->user->name ?? '-' }}</td>
            </tr>
            @endif
            <tr>
                <td><b>{{ __('products.created_at') }}</b></td>
                <td>{{ $product->created_at ? $product->created_at->format('d.m.Y H:i') : '-' }}</td>
            </tr>
        </table>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="title" class="form-control-label"><b>{{ __('products.title_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $product->title) }}" required>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="slug" class="form-control-label"><b>Slug</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="hidden" name="slug" id="slug" class="form-control" value="{{ old('slug', $product->slug) }}" required>
        <small class="form-text" id="slug-preview">{{ old('slug', $product->slug) }}</small>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="selected_category_id" class="form-control-label"><b>{{ __('products.category_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="hidden" name="selected_category_id" id="selected_category_id" value="{{ old('selected_category_id', $product->category_id ?? 0) }}">
        <div id="category_selects_container">
            <select name="category_level_0" id="category_level_0" class="form-control category-select" data-level="0" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, 1, true)">
                <option value="0"> {{ __('products.category_select') }}</option>
                @foreach($rootCategories ?? [] as $category)
                    @php
                        // CategoryTree'deki ilk kategori (en üst kategori) seçili olmalı
                        $isSelected = false;
                        if (isset($categoryTree) && $categoryTree && $categoryTree->count() > 0) {
                            $firstCategory = $categoryTree->first();
                            $isSelected = $firstCategory && $firstCategory->id == $category->id;
                        }
                    @endphp
                    <option value="{{ $category->id }}" {{ $isSelected ? 'selected' : '' }}>{{ $category->name }}</option>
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
        <textarea name="prologue" id="prologue" rows="3" class="form-control" placeholder="{{ __('products.prologue_placeholder') }}">{{ old('prologue', $product->prologue) }}</textarea>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="product" class="form-control-label"><b>{{ __('products.description_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <textarea name="product" id="product" class="form-control richtext" style="height: 300px">{{ old('product', $product_txt) }}</textarea>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="start_price" class="form-control-label"><b>{{ __('products.start_price_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="number" name="start_price" id="start_price" class="form-control" step="0.01" value="{{ old('start_price', $product->start_price) }}" required>
    </div>
</div>

<input type="hidden" name="buy_now_price" value="0">
<input type="hidden" name="bid_price" value="0">

<div class="row form-group">
    <div class="col col-md-3">
        <label for="youtube_link" class="form-control-label"><b>{{ __('products.youtube_link_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="youtube_link" id="youtube_link" class="form-control" value="{{ old('youtube_link', !empty($product->youtube_link) ? 'https://www.youtube.com/watch?v=' . $product->youtube_link : '') }}" placeholder="{{ __('products.youtube_link_placeholder') }}" onchange="updateYouTubeThumbnail()">
        @if(!empty($product->youtube_link))
            @php
                // youtube_link zaten video ID olarak saklanıyor (youtube_post metodu ile)
                $youtubeId = $product->youtube_link;
            @endphp
            @if($youtubeId)
                <div class="mt-2" id="youtube-thumbnail-container">
                    <span class="d-block mb-1">{{ __('products.youtube_thumbnail') }}</span>
                    <div class="position-relative" style="display: inline-block;">
                        <img src="https://img.youtube.com/vi/{{ $youtubeId }}/hqdefault.jpg" alt="YouTube Thumbnail" class="img-thumbnail" style="max-width: 320px; max-height: 180px; cursor: pointer;" onclick="openYouTubeModal('{{ $youtubeId }}')">
                        <button type="button" class="btn btn-danger btn-sm" style="position: absolute; top: 5px; right: 5px; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.3);" onclick="event.stopPropagation(); deleteYouTubeVideo({{ $product->id }});" title="{{ __('products.delete_video') }}">
                            <i class="icon-trash"></i> {{ __('products.delete_video') }}
                        </button>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>


<div class="row form-group">
    <div class="col col-md-3">
        <label class="form-control-label"><b>{{ __('products.approval_status_label') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" name="verified" id="verified" value="1" {{ old('verified', $product->verified) ? 'checked' : '' }}>
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description">
                <span id="approval-status-text">{{ $product->verified ? __('products.approved') : __('products.not_approved') }}</span>
            </span>
        </label>
        @if($product->verified)
            <div class="mt-2 small text-muted">
                {{ __('products.verified_at') }}: {{ \Carbon\Carbon::parse($product->verified)->format('d.m.Y H:i') }}
                @if($product->relationLoaded('verified_by') && $product->getRelation('verified_by'))
                    | {{ __('products.verified_by') }}: {{ $product->getRelation('verified_by')->name }}
                @elseif($product->verified_by)
                    | {{ __('products.verified_by') }}: {{ \App\Models\User::find($product->verified_by)?->name ?? '-' }}
                @endif
            </div>
        @endif
    </div>
</div>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-primary" onclick="infoFormSubmit()" id="submit_button_info">
        <span id="submit_text_info">{{ __('products.save') }}</span>
        <span id="submit_loading_info" style="display: none;">
            <i class="icon-spinner icon-spin"></i> {{ __('products.saving') }}
        </span>
    </button>
</div>
</form>

<script src="{{url('/richtexteditor/rte.js')}}" type="text/javascript"></script>
<script src="{{url('/richtexteditor/plugins/all_plugins.js')}}" type="text/javascript"></script>
<script>
var editorProductInstance = null;

// Global fonksiyonlar - kategori seçimi için (create form yapısına göre)
function loadCategoryLevel(selectedCategoryId = 0, parentCategoryId = null, level = 1, autoLoadNext = true) {
    const selectedParentId = parentCategoryId || $('#category_level_' + (level - 1)).val();

    if (!selectedParentId || selectedParentId == 0) {
        // Parent seçilmediyse, bu seviyeden sonraki tüm select'leri temizle
        removeCategoryLevels(level);
        $('#selected_category_id').val(0);
        $('#product_count_div').hide();
        $('#category_error').hide();
        return;
    }

    // Alt kategorileri yükle
    $.ajax({
        url: '{{ route("products.get-category-children", 0) }}'.replace('/0', '/' + selectedParentId),
        type: 'GET',
        dataType: 'json',
        timeout: 10000, // 10 saniye timeout
        success: function(data) {
            if (data && data.success && data.categories && data.categories.length > 0) {
                // Mevcut alt seviyeleri temizle
                removeCategoryLevels(level);

                // selectedCategoryId'nin bu seviyedeki kategorilerden biri olup olmadığını kontrol et
                const selectedCategoryExists = selectedCategoryId && selectedCategoryId > 0 && data.categories.some(cat => cat.id == selectedCategoryId);

                // Yeni select oluştur - selectedCategoryId varsa ve bu seviyedeyse seçili yap
                const selectHtml = `
                    <select name="category_level_${level}" id="category_level_${level}" class="form-control category-select" data-level="${level}" style="margin-bottom: 10px;" onchange="loadCategoryLevel(0, null, ${level + 1}, true)">
                        <option value="0">{{ __('products.subcategory_select') }}</option>
                        ${data.categories.map(cat => {
                            // selectedCategoryId parametresi geçildiyse ve bu kategori o ID'ye eşitse seçili yap
                            const isSelected = selectedCategoryId && selectedCategoryId > 0 && cat.id == selectedCategoryId;
                            return `<option value="${cat.id}" ${isSelected ? 'selected' : ''}>${cat.name}</option>`;
                        }).join('')}
                    </select>
                `;

                $('#category_selects_container').append(selectHtml);
                $('#category_error').hide();
                
                // Bir önceki seviyedeki selectbox'ta parent kategoriyi seçili yap
                if (level > 0) {
                    const parentSelect = $('#category_level_' + (level - 1));
                    if (parentSelect.length > 0) {
                        parentSelect.val(selectedParentId);
                    }
                }
                
                // Eğer selectedCategoryId varsa ve bu seviyedeki kategorilerden biri ise, onu seçili yap ve bir sonraki seviyeyi yükle
                if (selectedCategoryExists) {
                    // selectedCategoryId bu seviyede, onu seçili yap
                    $('#selected_category_id').val(selectedCategoryId);
                    if (typeof window.updateProductCount === 'function') {
                        // İlk yükleme mi kontrol et (categoryTreeIds varsa ve level 0'dan başlıyorsa)
                        const isInitialLoad = typeof categoryTreeIds !== 'undefined' && categoryTreeIds.length > 0;
                        window.updateProductCount(selectedCategoryId, {{ $product->count ?? 0 }}, isInitialLoad);
                    }
                    // Bir sonraki seviyeyi yükle
                    // Eğer autoLoadNext true ise ve categoryTreeIds'de bir sonraki kategori varsa, onu yükle
                    // Aksi halde, seçili kategorinin alt kategorilerini kontrol et ve varsa yükle
                    if (autoLoadNext && typeof categoryTreeIds !== 'undefined' && categoryTreeIds.length > level + 1) {
                        // categoryTreeIds'de bir sonraki kategori var, onu yükle
                        setTimeout(function() {
                            loadCategoryLevel(categoryTreeIds[level + 1], selectedCategoryId, level + 1, false);
                        }, 100);
                    } else {
                        // categoryTreeIds'de bir sonraki kategori yok veya autoLoadNext false
                        // Seçili kategorinin alt kategorilerini kontrol et ve varsa yükle
                        setTimeout(function() {
                            loadCategoryLevel(0, selectedCategoryId, level + 1, true);
                        }, 100);
                    }
                } else {
                    // selectedCategoryId bu seviyede değil, parent'ı seçili yap
                    $('#selected_category_id').val(selectedParentId);
                    if (typeof window.updateProductCount === 'function') {
                        window.updateProductCount(selectedParentId, {{ $product->count ?? 0 }});
                    }
                }
                } else {
                    // Alt kategori yoksa, bu kategori seçilebilir
                    // selectedCategoryId varsa onu kullan, yoksa selectedParentId'yi kullan
                    // Eğer selectedCategoryId parent'ın ID'si değilse, onu kullan (en alt kategori)
                    // Ama eğer selectedCategoryId 0 ise (sadece alt kategorileri kontrol etmek için), selected_category_id'yi değiştirme
                    if (selectedCategoryId && selectedCategoryId > 0) {
                        let finalCategoryId = selectedParentId;
                        if (selectedCategoryId != selectedParentId) {
                            // selectedCategoryId parent'ın ID'si değilse, onu kullan (en alt kategori)
                            finalCategoryId = selectedCategoryId;
                        }
                        
                        $('#selected_category_id').val(finalCategoryId);
                        
                        // Eğer selectedCategoryId parent'ın ID'si değilse, onu bir önceki selectbox'ta seçili yap
                        // Çünkü bu seviyede selectbox oluşturulmadı (alt kategori yok)
                        if (selectedCategoryId != selectedParentId && level > 0) {
                            // selectedCategoryId'yi bir önceki selectbox'ta seçili yap
                            const prevSelect = $('#category_level_' + (level - 1));
                            if (prevSelect.length > 0) {
                                // Change event'i tetiklemeden değeri güncelle
                                prevSelect[0].value = selectedCategoryId;
                                // Trigger etme, sadece değeri set et
                            }
                        }
                        
                        if (typeof window.updateProductCount === 'function') {
                            window.updateProductCount(finalCategoryId, {{ $product->count ?? 0 }}, false);
                        }
                    } else {
                        // selectedCategoryId 0 ise, sadece alt kategorileri kontrol etmek için çağrıldı
                        // selected_category_id'yi değiştirme, sadece alt kategorileri kontrol et
                        // Eğer selectedParentId'nin alt kategorileri varsa, onları yükle
                        setTimeout(function() {
                            loadCategoryLevel(0, selectedParentId, level + 1, true);
                        }, 100);
                    }
                    
                    $('#category_error').hide();
                    removeCategoryLevels(level);
                }
        },
        error: function(xhr, status, error) {
            console.error('{{ __('products.js_loading_categories_error') }}', error, xhr);
            // Hata durumunda direkt kategoriyi seç
            $('#selected_category_id').val(selectedParentId);
            $('#category_error').hide();
            removeCategoryLevels(level);
            if (typeof window.updateProductCount === 'function') {
                window.updateProductCount(selectedParentId, {{ $product->count ?? 0 }});
            }
        }
    });
}

// Belirli seviyeden sonraki tüm select'leri temizle
function removeCategoryLevels(fromLevel) {
    for (let i = fromLevel; i < 10; i++) { // Maksimum 10 seviye
        $('#category_level_' + i).remove();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Başlıktan slug oluştur (create formu ile aynı davranış)
    $('#title').on('input', function() {
        const title = $(this).val();
        if (title) {
            $('#slug').val(slugify(title));
        } else {
            $('#slug').val('');
        }
        $('#slug-preview').text($('#slug').val());
    });

    $('#slug').on('input', function() {
        $('#slug-preview').text($(this).val());
    });

    // RTE Editor başlatma
    setTimeout(function() {
        const productTextarea = document.getElementById('product');
        if (productTextarea && typeof RichTextEditor !== 'undefined') {
            try {
                editorProductInstance = new RichTextEditor(productTextarea);
            } catch (e) {
                console.error('RTE Editor başlatılamadı:', e);
            }
        }
    }, 200);

    // Mevcut kategoriyi yükle - categoryTree'den tüm seviyeleri yükle
    @if($product->category_id && isset($categoryTree) && $categoryTree && $categoryTree->count() > 0)
        @php
            $categoryArray = $categoryTree->toArray();
            $currentCategoryId = $product->category_id;
            $totalLevels = count($categoryArray);
            // Category ağacındaki sadece ID'leri al (Türkiye: 3, İstanbul: 15, Bakırköy: 222 gibi)
            $categoryIds = array_map(function($cat) {
                return $cat['id'];
            }, $categoryArray);
        @endphp
        // Category ID'lerini JavaScript'e aktar
        var categoryTreeIds = [{{ implode(',', $categoryIds) }}];
        
        // İlk kategori zaten blade'de seçili (index 0)
        // Sırayla her seviyeyi yükle: 3 -> 15 -> 222
        @foreach($categoryArray as $index => $cat)
            @if($index > 0)
                // {{ $index }}. seviye: {{ $cat['name'] }} (ID: {{ $cat['id'] }})
                // Parent: {{ $categoryArray[$index-1]['name'] }} (ID: {{ $categoryArray[$index-1]['id'] }})
                setTimeout(function() {
                    // Parent kategoriyi bir önceki selectbox'ta seçili yap (change event tetiklemeden)
                    const parentSelect = $('#category_level_' + ({{ $index }} - 1));
                    if (parentSelect.length > 0) {
                        parentSelect[0].value = {{ $categoryArray[$index-1]['id'] }};
                    }
                    // Alt kategorileri yükle
                    // Eğer bu son kategori ise (index == totalLevels - 1), autoLoadNext false yap
                    // Ama yine de seçili kategorinin alt kategorilerini kontrol etmek için true geçiyoruz
                    const isLastCategory = {{ $index }} == {{ $totalLevels - 1 }};
                    loadCategoryLevel({{ $cat['id'] }}, {{ $categoryArray[$index-1]['id'] }}, {{ $index }}, true);
                }, {{ $index * 300 }});
            @endif
        @endforeach
        
        // Son kategori yüklendikten sonra, o kategorinin alt kategorilerini kontrol et ve varsa yükle
        setTimeout(function() {
            const lastCategoryId = {{ $currentCategoryId }};
            // Son kategorinin alt kategorilerini kontrol et ve varsa yükle
            loadCategoryLevel(0, lastCategoryId, {{ $totalLevels }}, true);
            
            // İlk yüklemede count'u güncelle
            if (typeof window.updateProductCount === 'function') {
                window.updateProductCount(lastCategoryId, {{ $product->count ?? 0 }}, true);
            }
        }, {{ ($totalLevels + 1) * 300 }});
        
    @endif
    
    // Kategori seçimi - her seviyede count göster ve üst kategori değiştiğinde yeniden başlat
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

        // Üst kategori değiştiyse (level 0 - Türkiye gibi), tüm alt seviyeleri temizle ve yeniden başlat
        if (level == 0) {
            removeCategoryLevels(1);
            $('#selected_category_id').val(0);
            $('#product_count_div').hide();
            // Yeni kategori seçildi, bir sonraki seviyeyi yükle
            if (selectedCategoryId && selectedCategoryId > 0) {
                setTimeout(function() {
                    loadCategoryLevel(0, selectedCategoryId, 1);
                }, 100);
            }
            return;
        }

        // Her kategori seçiminde count'u güncelle (seçim tamamlanmadan da)
        // Herhangi bir seviyedeki kategori seçilebilir
        $('#selected_category_id').val(selectedCategoryId);
        $('#category_error').hide();
        if (typeof window.updateProductCount === 'function') {
            // Kategori değişti, yeni kategori için count + 1 seçili olmalı
            window.updateProductCount(selectedCategoryId, 0, false);
        }
    });
    
    // Count güncelleme fonksiyonu
    function updateProductCount(categoryId, currentCount, isInitialLoad = false) {
        if (!categoryId || categoryId == 0) {
            $('#product_count_div').hide();
            return;
        }
        
        // currentCount parametresini kullan, eğer 0 ise product.count'u kullan
        const productCountValue = currentCount || {{ $product->count ?? 0 }} || 0;
        
        $.ajax({
            url: '{{ route("products.get-count", 0) }}'.replace('/0', '/' + categoryId),
            type: 'GET',
            dataType: 'json',
            timeout: 10000,
            success: function(data) {
                if (!data) {
                    console.error('{{ __('products.js_count_error_empty') }}');
                    $('#product_count_div').hide();
                    return;
                }

                const countSelect = $('#count');
                countSelect.empty();

                const productCount = data.product_count || 0;
                const maxCount = data.max_count || 0;
                const currentProductCount = productCountValue;

                // İlk sayfa yüklendiğinde: mevcut count'u kullan
                // Kategori değiştiğinde: productCount + 1'e kadar ve productCount + 1 seçili
                let maxSelectableCount;
                let selectedValue;
                
                if (isInitialLoad) {
                    // İlk yükleme: mevcut count dahil, maksimum count + 1'e kadar seçenekler
                    maxSelectableCount = Math.max(maxCount, currentProductCount, 1);
                    selectedValue = currentProductCount > 0 ? currentProductCount : maxSelectableCount;
                } else {
                    // Kategori değişti: productCount + 1'e kadar ve productCount + 1 seçili
                    maxSelectableCount = productCount + 1;
                    selectedValue = maxSelectableCount;
                }

                for (let i = 1; i <= maxSelectableCount; i++) {
                    const selected = (i == selectedValue) ? 'selected' : '';
                    countSelect.append('<option value="' + i + '" ' + selected + '>' + i + '</option>');
                }

                countSelect.val(selectedValue);
                $('#product_count_div').show();
            },
            error: function(xhr, status, error) {
                console.error('{{ __('products.js_count_error') }}:', error, xhr);
                const countSelect = $('#count');
                if (countSelect.children().length == 0) {
                    const defaultCount = productCountValue || 1;
                    countSelect.append('<option value="' + defaultCount + '" selected>' + defaultCount + '</option>');
                    $('#product_count_div').show();
                }
            }
        });
    }
    
    // updateProductCount'u global yap
    window.updateProductCount = updateProductCount;
    
    // Onay durumu checkbox değiştiğinde metni güncelle
    $('#verified').on('change', function() {
        const isChecked = $(this).is(':checked');
        $('#approval-status-text').text(isChecked ? '{{ __('products.approved') }}' : '{{ __('products.not_approved') }}');
    });
});

function infoFormSubmit() {
    // Hata sınıflarını temizle
    $('#title').removeClass('border-danger');
    $('#slug').removeClass('border-danger');
    $('#selected_category_id').removeClass('border-danger');
    $('#start_price').removeClass('border-danger');
    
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
    
    if (categoryId === '') {
        $('#selected_category_id').focus();
        $('#selected_category_id').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('products.js_error_title') }}',
            text: '{{ __('products.validation_category_required') }}'
        });
        return false;
    }
    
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
    const formData = new FormData(document.getElementById('info-form'));
    const route = '{{ route('Products.update', $product->id) }}';
    save(formData, route, 'info-form', 'submit_button_info', 'reload');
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

function updateYouTubeThumbnail() {
    const youtubeLink = $('#youtube_link').val().trim();
    const container = $('#youtube-thumbnail-container');
    
    if (youtubeLink === '') {
        container.hide();
        return;
    }
    
    // YouTube video ID'sini çıkar
    let videoId = '';
    const urlPatterns = [
        /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/,
        /youtube\.com\/watch\?.*v=([^&\n?#]+)/
    ];
    
    for (let pattern of urlPatterns) {
        const match = youtubeLink.match(pattern);
        if (match && match[1]) {
            videoId = match[1];
            break;
        }
    }
    
    if (videoId) {
        const thumbnailUrl = 'https://img.youtube.com/vi/' + videoId + '/hqdefault.jpg';
        const thumbnailHtml = '<span class="d-block mb-1">{{ __('products.youtube_thumbnail') }}</span>' +
            '<div class="position-relative" style="display: inline-block;">' +
            '<img src="' + thumbnailUrl + '" alt="YouTube Thumbnail" class="img-thumbnail" style="max-width: 320px; max-height: 180px; cursor: pointer;" onclick="openYouTubeModal(\'' + videoId + '\')">' +
            '<button type="button" class="btn btn-danger btn-sm" style="position: absolute; top: 5px; right: 5px; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.3);" onclick="event.stopPropagation(); deleteYouTubeVideo({{ $product->id }});" title="{{ __('products.delete_video') }}">' +
            '<i class="icon-trash"></i> {{ __('products.delete_video') }}' +
            '</button>' +
            '</div>';
        
        if (container.length) {
            container.html(thumbnailHtml).show();
        } else {
            $('#youtube_link').after('<div class="mt-2" id="youtube-thumbnail-container">' + thumbnailHtml + '</div>');
        }
    } else {
        container.hide();
    }
}

function openYouTubeModal(videoId) {
    const modalHtml = `
        <div class="modal fade" id="youtubeModal" tabindex="-1" role="dialog" aria-labelledby="youtubeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="youtubeModalLabel">{{ __('products.youtube_video') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="closeYouTubeModal()">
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
    
    // Eğer modal zaten varsa kaldır
    const existingModal = document.getElementById('youtubeModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Modal'ı ekle
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    const modal = document.getElementById('youtubeModal');
    
    if (!modal) {
        console.error('YouTube modal oluşturulamadı');
        return;
    }
    
    // jQuery Bootstrap modal (Bootstrap 3/4) - önce bunu dene
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#youtubeModal').modal('show');
        // Modal kapandığında iframe'i kaldır
        jQuery('#youtubeModal').on('hidden.bs.modal', function () {
            jQuery(this).remove();
        });
    } 
    // Bootstrap 5 vanilla JS
    else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
        // Modal kapandığında iframe'i kaldır
        modal.addEventListener('hidden.bs.modal', function () {
            modal.remove();
        });
    } 
    // Manuel modal gösterimi (Bootstrap 3 için)
    else {
        // Modal'ı göster
        modal.style.display = 'block';
        modal.style.zIndex = '1050';
        modal.classList.add('in', 'show');
        modal.setAttribute('aria-hidden', 'false');
        
        // Body'ye modal-open class'ı ekle
        document.body.classList.add('modal-open');
        document.body.style.overflow = 'hidden';
        document.body.style.paddingRight = '15px';
        
        // Backdrop oluştur
        let backdrop = document.getElementById('youtubeModalBackdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade in';
            backdrop.id = 'youtubeModalBackdrop';
            backdrop.style.zIndex = '1040';
            backdrop.style.position = 'fixed';
            backdrop.style.top = '0';
            backdrop.style.right = '0';
            backdrop.style.bottom = '0';
            backdrop.style.left = '0';
            backdrop.style.backgroundColor = '#000';
            backdrop.style.opacity = '0.5';
            backdrop.onclick = closeYouTubeModal;
            document.body.appendChild(backdrop);
        } else {
            backdrop.classList.add('in');
            backdrop.style.display = 'block';
        }
    }
}

function closeYouTubeModal() {
    const modal = document.getElementById('youtubeModal');
    if (!modal) return;
    
    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
        jQuery('#youtubeModal').modal('hide');
    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        const bsModal = bootstrap.Modal.getInstance(modal);
        if (bsModal) {
            bsModal.hide();
        } else {
            hideYouTubeModalManually();
        }
    } else {
        hideYouTubeModalManually();
    }
}

function hideYouTubeModalManually() {
    const modal = document.getElementById('youtubeModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('in', 'show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
        
        const backdrop = document.getElementById('youtubeModalBackdrop');
        if (backdrop) {
            backdrop.classList.remove('in');
            backdrop.style.display = 'none';
            backdrop.remove();
        }
        
        modal.remove();
    }
}

function deleteYouTubeVideo(productId) {
    Swal.fire({
        title: '{{ __('products.delete_video_confirm_title') }}',
        text: '{{ __('products.delete_video_confirm_text') }}',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '{{ __('products.delete_video_confirm_yes') }}',
        cancelButtonText: '{{ __('products.delete_video_confirm_no') }}'
    }).then((result) => {
        if (result.isConfirmed) {
            // GET request ile sayfaya yönlendir
            window.location.href = '{{ route("products.delete-youtube-video", 0) }}'.replace('/0', '/' + productId);
        }
    });
}
</script>
