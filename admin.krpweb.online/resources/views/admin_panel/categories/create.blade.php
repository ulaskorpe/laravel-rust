@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/richtexteditor/rte_theme_default.css') }}">
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 650px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('category.new') }}</h3>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> {{ __('category.index') }}
                </a>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">
                    @if($parentCategory)
                        <div class="alert alert-info">
                            <strong>{{ __('category.parent_category') }}:</strong> {{ $parentCategoryPath ?? $parentCategory->name }}
                        </div>
                    @endif

                    <form id="category-form" action="{{ route('categories.store') }}" method="POST" enctype="multipart/form-data"  >
                        @csrf

                        <input type="hidden" name="parent_id" id="parent_id" value="{{ $parent_id ?? 0 }}">
                        <input type="hidden" name="customer_id" id="customer_id" value="{{ $selectedCustomerId }}">

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="category_website_id" class="form-control-label"><b>{{ __('menu.websites') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <select name="website_id" id="category_website_id" class="form-control" required {{ !$selectedCustomerId ? 'disabled' : '' }}>
                                    <option value="">{{ __('menu.select') }}</option>
                                    @if($selectedCustomerId)
                                        @foreach($websites as $website)
                                            <option value="{{ $website->id }}" {{ old('website_id', $selectedWebsiteId) == $website->id ? 'selected' : '' }}>
                                                {{ $website->domain }}
                                            </option>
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
                                <label for="name" class="form-control-label"><b>{{ __('category.name') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="slug" class="form-control-label"><b>{{ __('category.slug') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <span id="slug-span" class="text-muted"></span>
                                <input type="hidden" name="slug" id="slug" class="form-control" required>
                                <small class="form-text text-muted">{{ __('category.slug_help') }}</small>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="description" class="form-control-label"><b>{{ __('category.description') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <textarea name="description" id="description" rows="3" class="form-control" placeholder="{{ __('category.description_placeholder') }}">{{ old('description') }}</textarea>
                            </div>
                        </div>

                        <div id="cats_div"></div>

                     
                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="icon" class="form-control-label"><b>{{ __('category.icon') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="file" name="image" id="image" class="form-control" accept="image/png,image/jpeg,image/jpg">
                                <small class="form-text text-muted">{{ __('category.image_help') }}</small>
                                <div class="mt-2" id="preview_pic" style="display: none;">
                                    <div class="col col-md-3"></div>
                                    <div class="col-12 col-md-9">
                                        <span class="d-block mb-1">{{ __('category.image_preview_label') }}:</span>
                                        <img id="previewImage" src="#" alt="Preview Image" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                    </div>
                                </div>
                            </div>
                        </div>



                        <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">

 
                            <button type="button" class="btn btn-primary" onclick="categoryFormSubmit()" id="submit_button_category">
                                <span id="submit_text_category">{{ __('menu.save') }}</span>
                                <span id="submit_loading_category" style="display: none;">
                                    <i class="icon-spinner icon-spin"></i> {{ __('category.saving') }}...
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
<script src="{{ url('assets/js/categories2.js') }}" type="text/javascript"></script>
<script>
// Kategori icon önizleme fonksiyonu
function previewCategoryIcon(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic').show();
            }
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        $('#preview_pic').hide();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Slug oluşturma
    document.getElementById('name').addEventListener('input', function(event) {
        let slug = slugify($('#name').val());
        $('#slug').val(slug);
        $('#slug-span').html(slug);
    });

    // Icon input için event listener ekle
    const iconInput = document.getElementById('image');
    if (iconInput) {
        iconInput.addEventListener('change', function(event) {
            previewCategoryIcon(this);
        });
    }

    // Kategori seçimini başlat
    @if($parent_id > 0)
        select_cats({{ $parent_id }}, 1, 0, null);
    @else
        select_cats(0, 1, 0, null);
    @endif
    $('#parent_id').val($('#selected_category_id').val() || {{ $parent_id ?? 0 }});
});

// Count hesaplama fonksiyonu - customer_id, website_id ve parent_id ile
window.getCategoryCount = function(parentId = null) {
    var customerId = $('#customer_id').val();
    var websiteId = $('#category_website_id').val();

    // Eğer parent_id verilmemişse, selected_category_id'den al
    if (parentId === null) {
        parentId = $('#selected_category_id').val() || 0;
    }

    // Gerekli değerler yoksa işlem yapma
    if (!customerId || !websiteId) {
        console.log('getCategoryCount: Gerekli parametreler eksik', {customerId, websiteId, parentId});
        return;
    }

    // Count select'i kontrol et - eğer yoksa işlem yapma
    var countSelect = $('#count');
    if (countSelect.length === 0) {
        console.log('getCategoryCount: Count select bulunamadı');
        return;
    }

    // Backend'e istek gönder
    var url = '{{ route('categories.get-count-for-category') }}';
    $.get(url, {
        customer_id: customerId,
        website_id: websiteId,
        parent_id: parentId
    }, function(response) {
        if (response.has_count) {
            // Count select'ini güncelle
            var currentCount = parseInt(countSelect.val()) || 1;
            var newCount = response.count;

            // Select'i temizle
            countSelect.empty();

            // Yeni seçenekleri ekle (count + 1'e kadar - create için)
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
        console.log('getCategoryCount: Count hesaplanırken hata oluştu', error, xhr.responseText);
    });
};

// Kategori değiştiğinde count select'i güncelle
$(document).on('change', '#cats_div select[name="cat_select"]', function() {
    setTimeout(function() {
        // Kategori değiştiğinde count select'i yeniden yükle
        const selectedCategoryId = $('#selected_category_id').val();
        $('#parent_id').val(selectedCategoryId || 0);
        // Create işlemi için current_count = 0 (yeni kayıt için +1 eklenecek)
        select_cats(selectedCategoryId || 0, 1, 0, null);
        // Count'u güncelle
        if (typeof window.getCategoryCount === 'function') {
            window.getCategoryCount(selectedCategoryId || 0);
        }
    }, 200);
});

// Website değiştiğinde count'u güncelle (sadece ana kategori için)
$(document).on('change', '#category_website_id', function() {
    var parentId = {{ $parent_id ?? 0 }};
    // Alt kategori oluşturuluyorsa (parent_id > 0), count güncelleme
    if (parentId > 0) {
        return;
    }
    if (typeof window.getCategoryCount === 'function') {
        window.getCategoryCount();
    }
});

async function categoryFormSubmit() {
    // Hata sınıflarını temizle
    $('#name').removeClass('border-danger');
    $('#slug').removeClass('border-danger');
    $('#category_website_id').removeClass('border-danger');

    const name = $('#name').val().trim();
    const slug = $('#slug').val().trim();
    const customerId = $('#customer_id').val();
    const websiteId = $('#category_website_id').val();

    // Validasyon kontrolleri
    if (!websiteId || websiteId === '') {
        $('#category_website_id').focus();
        $('#category_website_id').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('menu.error') }}!',
            text: '{{ __('menu.websites') }} seçimi zorunludur'
        });
        return false;
    }

    if (name === '') {
        $('#name').focus();
        $('#name').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('menu.error') }}!',
            text: '{{ __('category.name_required') }}'
        });
        return false;
    }

    if (slug === '') {
        Swal.fire({
            icon: 'error',
            title: '{{ __('menu.error') }}!',
            text: '{{ __('category.slug_cannot_be_created') }}'
        });
        return false;
    }

    // Slug kontrolü
    const isValid = await checkSlug(slug);
    if (!isValid) {
        Swal.fire({
            icon: 'error',
            title: '{{ __('menu.error') }}!',
            text: '{{ __('category.slug_exists') }}'
        }).then(() => {
            // Create için name input'u boş yap (slug otomatik boş olacak - event listener sayesinde)
            $('#name').val('').focus();
            $('#slug').val('');
            $('#slug-span').text('').addClass('text-muted');
        });
        return false;
    }

    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('category-form'));

    // Debug: FormData içeriğini kontrol et
    const imageFile = document.getElementById('image').files[0];
    console.log('Image file:', imageFile);
    if (imageFile) {
        console.log('Image file name:', imageFile.name);
        console.log('Image file size:', imageFile.size);
        console.log('Image file type:', imageFile.type);
    } else {
        console.log('No image file selected');
    }

    // FormData'ya image dosyasını manuel olarak ekle (eğer varsa)
    if (imageFile) {
        formData.append('image', imageFile);
    }

    const route = '{{ route('categories.store') }}';
    const selectedCategoryId = $('#selected_category_id').val();
    let redirectUrl = '{{ route('categories.index') }}';
    if (selectedCategoryId && selectedCategoryId > 0) {
        redirectUrl += '?parent_id=' + selectedCategoryId;
    }
    save(formData, route, 'category-form', 'submit_button_category', 'redirect:' + redirectUrl);
    return false;
}

async function checkSlug(slug) {
    // customer_id ve website_id değerlerini al
    const customerId = $('#customer_id').val();
    const websiteId = $('#category_website_id').val();

    // customer_id ve website_id seçilmeden kontrol yapma
    if (!customerId || customerId === '' || !websiteId || websiteId === '') {
        console.log('checkSlug: Customer ve Website seçimi zorunludur');
        return false;
    }

    try {
        const url = '{{ route('categories.check-slug', ['slug' => '__SLUG__', 'id' => 0, 'customer_id' => '__CUSTOMER_ID__', 'website_id' => '__WEBSITE_ID__']) }}'
            .replace('__SLUG__', encodeURIComponent(slug))
            .replace('__CUSTOMER_ID__', customerId)
            .replace('__WEBSITE_ID__', websiteId);

        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            console.error('HTTP error! status:', response.status);
            return false;
        }

        const data = await response.json();
        return data === 'ok';
    } catch (error) {
        console.error('Slug kontrolü hatası:', error);
        return false;
    }
}
</script>
@endsection
