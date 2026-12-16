@extends('admin_panel.main_layout')

@section('css')
<link rel="stylesheet" type="text/css" href="{{ url('/richtexteditor/rte_theme_default.css') }}">
<style>
.switch {
    position: relative;
    display: inline-block;
    width: 60px;
    height: 34px;
}
.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    -webkit-transition: .4s;
    transition: .4s;
}
.slider:before {
    position: absolute;
    content: "";
    height: 26px;
    width: 26px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    -webkit-transition: .4s;
    transition: .4s;
}
input:checked + .slider {
    background-color: #007bff;
}
input:checked + .slider:before {
    -webkit-transform: translateX(26px);
    -ms-transform: translateX(26px);
    transform: translateX(26px);
}
.slider.round {
    border-radius: 34px;
}
.slider.round:before {
    border-radius: 50%;
}
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 650px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('category.edit') }}</h3>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> {{ __('category.index') }}
                </a>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">
                    @if(false)
                    <form id="category-form" action="{{ route("categories.update") }}" method="POST" enctype="multipart/form-data"  >

                      
                        @endif
                        <form id="category-form" action="#" method="POST" enctype="multipart/form-data" onsubmit="return false;">
                            <input type="hidden" name="parent_id" id="parent_id" value="{{ $parent_id ?? 0 }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="id" id="id" value="{{ $category->id }}">
                        <input type="hidden" name="customer_id" id="customer_id" value="{{ $selectedCustomerId }}">

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="category_website_id" class="form-control-label"><b>{{ __('menu.websites') }} <span class="text-danger">*</span></b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <select name="website_id" id="category_website_id" class="form-control" required>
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
                                <label for="name" class="form-control-label"><b>{{ __('category.name') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $category->name) }}" required>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="slug" class="form-control-label"><b>{{ __('category.slug') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <span id="slug-span">{{ $category->slug }}</span>
                                <input type="hidden" name="slug" id="slug" class="form-control" value="{{ old('slug', $category->slug) }}" required>
                                <small class="form-text text-muted">{{ __('category.slug_help') }}</small>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="description" class="form-control-label"><b>{{ __('category.description') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <textarea name="description" id="description" rows="3" class="form-control" placeholder="{{ __('category.description_placeholder') }}">{{ old('description', $category->description) }}</textarea>
                            </div>
                        </div>

                        <div id="cats_div"></div>

                  
                     

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="show" class="form-control-label"><b>{{ __('category.show') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <label class="switch switch-primary">
                                    <input type="checkbox" name="show" id="show" value="1" {{ $category->show ? 'checked' : '' }}>
                                    <span class="slider"></span>
                                </label>
                                <small class="form-text text-muted d-block mt-1">{{ __('category.hide_help') }}</small>
                            </div>
                        </div>

                        <div class="row form-group">
                            <div class="col col-md-3">
                                <label for="icon" class="form-control-label"><b>{{ __('category.icon') }}</b></label>
                            </div>
                            <div class="col-12 col-md-9">
                                <input type="file" name="image" id="image" class="form-control" accept="image/png,image/jpeg,image/jpg">
                                <small class="form-text text-muted">{{ __('category.image_help_update') }}</small>
                                @if($category->icon && $category->icon > 0 && $category->iconMedia)
                                    @php
                                        // IMAGE_SERVER - env'den al
                                        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                                        $imageServer = rtrim($imageServer, '/'); // Sonundaki slash'ı kaldır
                                        $imageUrl = $imageServer . '/get-files/' . $category->icon;
                                    @endphp
                                    <div class="mt-2" id="preview_icon">
                                        <div class="col col-md-3"></div>
                                        <div class="col-12 col-md-9">
                                            <span class="d-block mb-1">{{ __('category.current_image_label') }}:</span>
                                            <img src="{{ $imageUrl }}" alt="Kategori Resmi" class="img-thumbnail" style="max-width: 200px; max-height: 200px;" onerror="this.style.display='none'">

                                        </div>
                                    </div>
                                @else
                                    <div class="mt-2" id="preview_icon"></div>
                                @endif
                                <div class="mt-2" id="preview_pic" style="display: none;">
                                    <div class="col col-md-3"></div>
                                    <div class="col-12 col-md-9">
                                        <span class="d-block mb-1">{{ __('category.new_image_preview_label') }}:</span>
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

                        <div class="row ">
                            <div class="col-12">

                                <div id="category-images"></div>
                            </div>


                       </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for image preview -->
<div class="modal fade" id="mediumModal" tabindex="-1" role="dialog" aria-labelledby="mediumModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediumModalLabel">{{ __('category.preview_modal_title') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="mediumModalBody">
                <!-- Image will be loaded here -->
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
document.addEventListener('DOMContentLoaded', function () {
    // Resimleri yükle
   // bring_images();

    // Kategori seçimini başlat (show=1 çünkü count select'i categories_div içinde gösterilecek)
    // Mevcut count, parent_id ve category_id'yi de gönder
    select_cats({{ $category->parent_id ?? 0 }}, 1, {{ $current_count ?? $category->count ?? 1 }}, {{ $category->parent_id ?? 0 }}, {{ $category->id }});
    $('#parent_id').val($('#selected_category_id').val() || {{ $category->parent_id ?? 0 }});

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

    // Kategori icon'unu sil
    function emptyCategoryIcon(categoryId) {
        event.preventDefault();
        Swal.fire({
            title: '{{ __('category.delete_image_confirm_title') }}',
            text: '{{ __('category.delete_image_confirm_text') }}',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '{{ __('category.yes_delete') }}',
            cancelButtonText: '{{ __('menu.cancel') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('id', categoryId);
                formData.append('icon_delete', true);
                formData.append('_token', '{{ csrf_token() }}');
                formData.append('_method', 'PUT');

                $.ajax({
                    url: '{{ route("categories.update") }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.status === 'successfull' || response.success) {
                            $('#preview_icon').html('');
                            Swal.fire({
                                icon: 'success',
                                title: '{{ __('category.success') }}!',
                                text: '{{ __('category.image_deleted_successfully') }}',
                                timer: 1500
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('{{ __('menu.error') }}!', response.message || '{{ __('category.an_error_occurred') }}', 'error');
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = '{{ __('category.an_error_occurred') }}';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire('{{ __('menu.error') }}!', errorMessage, 'error');
                    }
                });
            }
        });
        return false;
    }
});

// Kategori icon önizleme fonksiyonu
function previewCategoryIcon(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic').show();
                $('#preview_icon').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        $('#preview_pic').hide();
    }
}

// Count hesaplama fonksiyonu - customer_id, website_id ve parent_id ile (Update için)
window.getCategoryCount = function(parentId = null) {
    var customerId = $('#customer_id').val();
    var websiteId = $('#category_website_id').val();
    var currentCategoryId = $('#id').val(); // Mevcut kategori ID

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

            // Yeni seçenekleri ekle (count'a kadar - update için)
            for (var i = 1; i <= newCount; i++) {
                var option = $('<option></option>')
                    .attr('value', i)
                    .text(i);

                // Mevcut count'u seçili yap
                if (i === currentCount) {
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
        // Eğer farklı bir kategori seçildiyse, parent_id değiştiği için +1 eklenebilir
        // Bu durumda currentCount=0 gönder ki yeni parent için +1 eklensin (create mantığı)
        select_cats(selectedCategoryId || 0, 1, 0, null, null);
        // Count'u güncelle
        if (typeof window.getCategoryCount === 'function') {
            window.getCategoryCount(selectedCategoryId || 0);
        }
    }, 200);
});

async function bring_images(image_id = 0, rank = 0) {
    await $.get('{{ route('categories.show-category-images', [$category->id, 0, 0]) }}'.replace('{{ $category->id }}/0/0', '{{ $category->id }}/' + image_id + '/' + rank), function(data, status) {
        $("#category-images").html(data);
    });
}

async function show_image(type = 'image', id) {
    await $.get('{{ route('categories.show-image', ['', 0]) }}'.replace("''", "'" + type + "'").replace('/0', '/' + id), function(data, status) {
        $("#mediumModalBody").html(data);
    });
}

function deleteImage(image_id) {
    Swal.fire({
        title: '{{ __('category.delete_image_confirm_title') }}',
        text: '{{ __('category.delete_image_confirm_text') }}',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: '{{ __('category.yes_delete') }}',
        cancelButtonText: '{{ __('menu.cancel') }}'
    }).then((result) => {
        if (result.isConfirmed) {
            $.get('{{ route('categories.delete-category-image', 0) }}'.replace('0', image_id), function(data, status) {
                if (data == "ok") {
                    bring_images();
                    Swal.fire({
                        icon: 'success',
                        title: '{{ __('category.success') }}!',
                        text: '{{ __('category.image_deleted_successfully') }}',
                        timer: 1500
                    });
                }
            });
        }
    });
}

async function categoryFormSubmit() {
    // Hata sınıflarını temizle
    $('#name').removeClass('border-danger');
    $('#slug').removeClass('border-danger');

    const name = $('#name').val().trim();
    const slug = $('#slug').val().trim();

    // Validasyon kontrolleri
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
            // Update için name input'u category->name değerine döndür
            const originalName = '{{ addslashes($category->name) }}';
            const originalSlug = '{{ $category->slug }}';

            // Name input'unu değiştir (event listener slug oluşturacak)
            $('#name').val(originalName).focus();

            // Slug'ı orijinal değerine döndür (event listener'dan sonra)
            setTimeout(() => {
                $('#slug').val(originalSlug);
                $('#slug-span').text(originalSlug);
            }, 10);
        });
        return false;
    }

    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('category-form'));

    // Show checkbox'unun durumunu kontrol et ve FormData'ya ekle
    const showCheckbox = $('#show');
    if (showCheckbox.length > 0) {
        // Checkbox checked ise 1, unchecked ise 0
        const showValue = showCheckbox.is(':checked') ? 1 : 0;
        formData.set('show', showValue);
    }

    const route = '{{ route('categories.update') }}';
    const selectedCategoryId = $('#selected_category_id').val();
    let redirectUrl = '{{ route('categories.index') }}';
    if (selectedCategoryId && selectedCategoryId > 0) {
        redirectUrl += '?parent_id=' + selectedCategoryId;
    }
    save(formData, route, 'category-form', 'submit_button_category', 'redirect:' + redirectUrl);
    return false;
}

async function checkSlug(slug) {
    // customer_id ve website_id değerlerini formdan al
    const customerId = $('#customer_id').val();
    const websiteId = $('#category_website_id').val();
    const categoryId = $('#id').val() || {{ $category->id ?? 0 }};

    // customer_id ve website_id seçilmeden kontrol yapma
    if (!customerId || customerId === '' || !websiteId || websiteId === '') {
        console.log('checkSlug: Customer ve Website seçimi zorunludur');
        return false;
    }

    try {
        // Route'u hidden input'lardan alınan değerlerle oluştur
        const url = '{{ route('categories.check-slug', ['slug' => '__SLUG__', 'id' => '__ID__', 'customer_id' => '__CUSTOMER_ID__', 'website_id' => '__WEBSITE_ID__']) }}'
            .replace('__SLUG__', encodeURIComponent(slug))
            .replace('__ID__', categoryId)
            .replace('__CUSTOMER_ID__', customerId)
            .replace('__WEBSITE_ID__', websiteId);

        console.log('checkSlug URL:', url);
        console.log('checkSlug params:', { slug, categoryId, customerId, websiteId });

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
        return (data === 'ok');
    } catch (error) {
        console.error('Slug kontrolü hatası:', error);
        return false;
    }
}
</script>
@endsection
