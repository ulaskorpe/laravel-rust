<div class="row">
    <div class="col-md-12">
        {{-- Hidden inputs for customer_id and website_id --}}
        <input type="hidden" id="customer_id" value="{{ $product->customer_id }}">
        <input type="hidden" id="website_id" value="{{ $product->website_id }}">
        
        {{-- AJAX Upload --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('products.multiple_image_upload') }}</h5>
                <div>
                    <button type="button" class="btn btn-danger btn-sm mr-2" onclick="deleteAllProductImages({{ $product->id }})">
                        <i class="bi bi-trash"></i> {{ __('products.delete_all_images') }}
                    </button>
                    <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#largeImageUploadModal">
                        <i class="bi bi-images"></i> {{ __('products.image_library') }}
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div id="drop-zone" class="drop-zone" style="border: 2px dashed #ccc; border-radius: 8px; padding: 40px; text-align: center; background-color: #f9f9f9; cursor: pointer; transition: all 0.3s;">
                    <i class="bi bi-cloud-upload" style="font-size: 48px; color: #6c757d; margin-bottom: 15px;"></i>
                    <p class="mb-2" style="font-size: 16px; color: #6c757d;">
                        <strong> {{ __('products.drag_drop_images') }}</strong>
                    </p>
                    <p class="mb-3" style="font-size: 14px; color: #999;">
                        {{ __('products.or') }}
                    </p>
                    <input type="file" id="upload_images" name="images[]" style="display: none;" class="d-none" accept="image/*" multiple>
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('upload_images').click()">
                        <i class="bi bi-folder2-open"></i> {{ __('products.select_file') }}
                    </button>
                    <p class="mt-3 mb-0" style="font-size: 12px; color: #999;">
                        {{ __('products.select_multiple_images') }}
                    </p>
                </div>
                <div id="file-list" class="mt-3" style="display: none;">
                    <h6>{{ __('products.selected_files') }}</h6>
                    <div id="file-preview-container" class="row mb-3"></div>
                    <button type="button" id="upload-all-btn" class="btn btn-success mt-3" style="display: none;">
                        <span class="glyphicon glyphicon-upload"></span> {{ __('products.upload_all') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Resim Kütüphanesi Modal --}}
        <div class="modal fade" id="largeImageUploadModal" tabindex="-1" role="dialog" aria-labelledby="largeImageUploadModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document" style="max-width: 95%;">
                <div class="modal-content">
                    <div class="modal-header d-flex justify-content-between align-items-center">
                        <h5 class="modal-title mb-0" id="largeImageUploadModalLabel">{{ __('products.image_library') }}</h5>
                        <div class="d-flex align-items-center">
                            <button type="button" id="add-selected-media-btn" class="btn btn-success btn-sm mr-2 add-selected-media-btn" disabled>
                                <i class="bi bi-plus-circle"></i> {{ __('products.add_images') }}
                            </button>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin: 0; padding: 0.5rem;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body" style="min-height: 600px;">
                        {{-- Loading --}}
                        <div id="media-library-loading" class="text-center" style="padding: 50px;">
                            <i class="bi bi-arrow-repeat" style="font-size: 48px; animation: spin 1s linear infinite;"></i>
                            <p class="mt-3">{{ __('products.loading') }}</p>
                        </div>
                        
                        {{-- Media Grid --}}
                        <div id="media-library-grid" style="display: none;">
                            <div class="row" id="media-library-items">
                                <!-- Media items buraya eklenecek -->
                            </div>

                            <div class="d-flex justify-content-end mt-2">
                                <button type="button" id="add-selected-media-btn-bottom" class="btn btn-success btn-sm add-selected-media-btn" disabled>
                                    <i class="bi bi-plus-circle"></i> {{ __('products.add_images') }}
                                </button>
                            </div>
                            
                            {{-- Pagination --}}
                            <div id="media-library-pagination" class="mt-4 d-flex justify-content-center">
                                <!-- Pagination buraya eklenecek -->
                            </div>
                        </div>
                        
                        {{-- Error Message --}}
                        <div id="media-library-error" class="alert alert-danger" style="display: none;">
                            <!-- Hata mesajı buraya eklenecek -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('products.close') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Resim Listesi --}}
        <div class="row" id="images-list">
            @if($product->images && $product->images->count() > 0)
                @foreach($product->images->sortBy('count') as $image)
                    <div class="col-md-3 mb-3" id="image-item-{{ $image->id }}">
                        <div class="card">
                            <div class="card-body text-center">
                                <label for="order-select-{{ $image->id }}" class="small mb-1">{{ __('products.order') }}</label>
                                <select id="order-select-{{ $image->id }}" 
                                        class="form-control form-control-sm mb-2" 
                                        style="width: 80px; margin: 0 auto;"
                                        onchange="updateImageOrder({{ $image->id }}, {{ $image->count }}, this.value, {{ $product->id }})">
                                    @for($i = 1; $i <= $product->images->count(); $i++)
                                        <option value="{{ $i }}" {{ ($image->count ?? $loop->iteration) == $i ? 'selected' : '' }}>
                                            {{ $i }}
                                        </option>
                                    @endfor
                                </select>
                                @php
                                    $thumbUrl = route('product-media.show', $image->id);
                                    $originalUrl = route('product-media.show', $image->id) . '?original=1';
                                @endphp
                               
                                <img src="{{ $thumbUrl }}" 
                                     alt="Resim" 
                                     style="max-width: 100%; max-height: 200px; cursor: pointer;" 
                                     onclick="openImageModal({{ $image->id }})"
                                     title="Resme tıklayarak büyütün"
                                     data-image-id="{{ $image->id }}"
                                     data-thumb-url="{{ $thumbUrl }}"
                                     data-original-url="{{ $originalUrl }}"
                                     data-retry-count="0"
                                     onerror="handleImageError(this)"><br>
                                <button type="button" class="btn btn-sm btn-danger mt-2" onclick="deleteProductImage({{ $image->id }}, event)">
                                    <span class="glyphicon glyphicon-trash"></span> {{ __('products.delete_image') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="col-md-12">
                    <p class="text-muted text-center">{{ __('products.no_images_uploaded') }}</p>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    var selectedFiles = [];
    
    // Resim Kütüphanesi Modal JavaScript - Global değişkenler
    var currentMediaPage = 1;
    var mediaPerPage = 24;
    var selectedMediaIds = []; // Seçili media ID'leri
    
    // Language keys for JavaScript
    var langKeys = {
        remove: '{{ __('products.remove') }}',
        add_images: '{{ __('products.add_images') }}',
        uploading_files: '{{ __('products.uploading_files', ['count' => ':count']) }}',
        success: '{{ __('products.success') }}',
        error: '{{ __('products.error') }}',
        files_uploaded: '{{ __('products.files_uploaded', ['count' => ':count']) }}',
        upload_error: '{{ __('products.upload_error') }}',
        images_added: '{{ __('products.images_added', ['count' => ':count']) }}',
        add_images_error: '{{ __('products.add_images_error') }}'
    };
    
    // jQuery'nin yüklenmesini bekle
    (function() {
        function initProductImages() {
            if (typeof jQuery === 'undefined' && typeof $ === 'undefined') {
                setTimeout(initProductImages, 100);
                return;
            }
            
            var $ = jQuery || window.$;
            
            $(document).ready(function() {
                console.log('Product images script başlatılıyor...');
                var dropZone = $('#drop-zone');
                var fileInput = $('#upload_images');
                var fileList = $('#file-list');
                var uploadAllBtn = $('#upload-all-btn');
                
                // Drag & Drop event handlers
                dropZone.on('dragover', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).css({
                        'border-color': '#007bff',
                        'background-color': '#e7f3ff'
                    });
                });
                
                dropZone.on('dragleave', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).css({
                        'border-color': '#ccc',
                        'background-color': '#f9f9f9'
                    });
                });
                
                dropZone.on('drop', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).css({
                        'border-color': '#ccc',
                        'background-color': '#f9f9f9'
                    });
                    
                    var files = e.originalEvent.dataTransfer.files;
                    handleFiles(files);
                });
                
                // Drop zone click
                dropZone.on('click', function(e) {
                    if (!$(e.target).is('button') && !$(e.target).closest('button').length) {
                        fileInput.click();
                    }
                });
                
                // File input change
                fileInput.on('change', function(e) {
                    handleFiles(this.files);
                });
                
                // Handle selected files
                function handleFiles(files) {
                    console.log('handleFiles çağrıldı, dosya sayısı:', files.length);
                    selectedFiles = [];
                    $('#file-preview-container').empty();
                    
                    for (var i = 0; i < files.length; i++) {
                        var file = files[i];
                        if (file.type.startsWith('image/')) {
                            var fileIndex = selectedFiles.length;
                            selectedFiles.push(file);
                            
                            // Preview oluştur
                            var reader = new FileReader();
                            reader.onload = (function(idx) {
                                return function(e) {
                                    console.log('Preview oluşturuluyor, fileIndex:', idx);
                                    var previewCol = $('<div class="col-md-3 mb-3" id="preview-' + idx + '">' +
                                        '<div class="card">' +
                                        '<div class="card-body text-center p-2">' +
                                        '<img src="' + e.target.result + '" alt="Preview" style="max-width: 100%; max-height: 150px; border-radius: 4px;">' +
                                        '<button type="button" class="btn btn-xs btn-danger mt-2 remove-file-btn" data-file-index="' + idx + '">' +
                                        '<span class="glyphicon glyphicon-remove"></span> ' + langKeys.remove +
                                        '</button>' +
                                        '</div>' +
                                        '</div>' +
                                        '</div>');
                                    $('#file-preview-container').append(previewCol);
                                    console.log('Preview eklendi, container:', $('#file-preview-container').length);
                                };
                            })(fileIndex);
                            reader.readAsDataURL(file);
                        }
                    }
                    
                    console.log('Seçilen dosya sayısı:', selectedFiles.length);
                    if (selectedFiles.length > 0) {
                        console.log('fileList ve uploadAllBtn gösteriliyor');
                        fileList.show();
                        uploadAllBtn.show();
                    } else {
                        console.log('fileList ve uploadAllBtn gizleniyor');
                        fileList.hide();
                        uploadAllBtn.hide();
                    }
                }
                
                // Upload all files
                uploadAllBtn.on('click', function() {
                    if (selectedFiles.length === 0) {
                        return;
                    }
                    
                    var uploadBtn = $(this);
                    var totalFiles = selectedFiles.length;
                    var originalHtml = uploadBtn.html();
                    uploadBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> ' + langKeys.uploading_files.replace(':count', totalFiles));
                    
                    // Tüm dosyaları tek bir FormData'ya ekle
                    var formData = new FormData();
                    
                    // Tüm dosyaları images[] array olarak ekle
                    for (var i = 0; i < selectedFiles.length; i++) {
                        formData.append('product_images[]', selectedFiles[i], selectedFiles[i].name);
                    }
                    
                    formData.append('id', {{ $product->id }});
                    formData.append('customer_id', $('#customer_id').val());
                    formData.append('website_id', $('#website_id').val());
                    formData.append('_token', '{{ csrf_token() }}');
                    
                    // Tek bir POST isteği gönder
                    $.ajax({
                        url: '{{ route("products.update-product-images") }}',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        cache: false,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).done(function(response) {
                        console.log('Tüm dosyalar yüklendi:', response);
                        uploadBtn.prop('disabled', false).html(originalHtml);
                        
                        // Resimleri yenileme fonksiyonu
                        function reloadImages() {
                            console.log('Resimler yenileniyor...');
                            if (typeof loadProductImages === 'function') {
                                console.log('loadProductImages fonksiyonu çağrılıyor');
                                loadProductImages({{ $product->id }});
                            } else {
                                console.log('loadProductImages fonksiyonu bulunamadı, sayfa yenileniyor');
                                location.reload();
                            }
                        }
                        
                        // Response kontrolü
                        if (response && response.success !== false && !response.error) {
                            // Başarılı
                            selectedFiles = [];
                            fileList.hide();
                            uploadAllBtn.hide();
                            fileInput.val('');
                            
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: langKeys.success,
                                    text: response.message || langKeys.files_uploaded.replace(':count', totalFiles),
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(function() {
                                    reloadImages();
                                });
                            } else {
                                setTimeout(reloadImages, 500);
                            }
                        } else {
                            // Hata var
                            var errorMsg = response.error || langKeys.upload_error;
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: langKeys.error,
                                    text: errorMsg,
                                    icon: 'error'
                                });
                            } else {
                                alert(errorMsg);
                            }
                        }
                    }).fail(function(xhr, status, error) {
                        console.error('Upload hatası:', error, xhr.responseText);
                        uploadBtn.prop('disabled', false).html(originalHtml);
                        var errorMsg = langKeys.upload_error;
                        if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMsg = xhr.responseJSON.error;
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: langKeys.error,
                                text: errorMsg,
                                icon: 'error'
                            });
                        } else {
                            alert(errorMsg);
                        }
                    });
                });
            });
        }
        
        initProductImages();
    })();
    
    // Index'leri güncelle - Global fonksiyon
    window.updateIndices = function() {
        var $ = jQuery || window.$;
        if (!$) {
            console.error('jQuery yüklenmedi');
            return;
        }
        var containers = $('#file-preview-container > div');
        containers.each(function(index) {
            $(this).attr('id', 'preview-' + index);
            var btn = $(this).find('.remove-file-btn');
            if (btn.length) {
                btn.attr('data-file-index', index);
            }
        });
    };
    
    // Remove file button click handler - event delegation kullan (global scope, sadece bir kez)
    (function() {
        var handlerAttached = false;
        
        function initRemoveFileHandler() {
            if (typeof jQuery === 'undefined' && typeof $ === 'undefined') {
                setTimeout(initRemoveFileHandler, 100);
                return;
            }
            
            if (handlerAttached) {
                return; // Zaten eklenmiş, tekrar ekleme
            }
            
            var $ = jQuery || window.$;
            
            $(document).on('click', '.remove-file-btn', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var $ = jQuery || window.$;
                var index = parseInt($(this).data('file-index'));
                
                if (isNaN(index)) {
                    console.error('Geçersiz index:', index);
                    return;
                }
                
                console.log('removeFile çağrıldı, index:', index);
                
                // Preview'ı kaldır
                var previewElement = $('#preview-' + index);
                if (previewElement.length) {
                    previewElement.remove();
                }
                
                // Dosyayı array'den kaldır
                if (selectedFiles && selectedFiles.length > index) {
                    selectedFiles.splice(index, 1);
                }
                
                // Index'leri güncelle
                if (typeof window.updateIndices === 'function') {
                    window.updateIndices();
                }
                
                // fileList ve uploadAllBtn'ı kontrol et
                var fileList = $('#file-list');
                var uploadAllBtn = $('#upload-all-btn');
                if (selectedFiles && selectedFiles.length === 0) {
                    fileList.hide();
                    uploadAllBtn.hide();
                }
            });
            
            handlerAttached = true;
        }
        
        initRemoveFileHandler();
    })();
    
    // Tüm resimleri sil (global function)
    function deleteAllProductImages(productId) {
        var $ = jQuery || window.$;
        if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '{{ __('products.delete_all_images_confirm') }}',
                    text: '{{ __('products.delete_all_images_warning') }}',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: '{{ __('products.yes') }}',
                    cancelButtonText: '{{ __('products.cancel') }}'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                        url: '{{ route("products.delete-all-images", ":id") }}'.replace(':id', productId),
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            console.log('Tüm resimler silindi:', response);
                            Swal.fire({
                                title: '{{ __('products.success') }}',
                                text: response.message || '{{ __('products.all_images_deleted') }}',
                                icon: 'success'
                            }).then(function() {
                                // Resimleri yeniden yükle
                                if (typeof loadProductImages === 'function') {
                                    loadProductImages(productId);
                                } else {
                                    location.reload();
                                }
                            });
                        },
                        error: function(xhr, status, error) {
                            console.error('Tüm resimleri silme hatası:', error, xhr.responseText);
                            var errorMsg = '{{ __('products.delete_all_images_error') }}';
                            if (xhr.responseJSON && xhr.responseJSON.error) {
                                errorMsg = xhr.responseJSON.error;
                            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                title: '{{ __('products.error') }}',
                                text: errorMsg,
                                icon: 'error'
                            });
                        }
                    });
                    }
                });
            } else {
                if (confirm('{{ __('products.delete_all_images_confirm') }}')) {
                    $.ajax({
                    url: '{{ route("products.delete-all-images", ":id") }}'.replace(':id', productId),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (typeof loadProductImages === 'function') {
                            loadProductImages(productId);
                        } else {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        alert('{{ __('products.delete_all_images_error') }}');
                    }
                });
                }
            }
        return false;
    }
        
    // Resim silme (global function)
    function deleteProductImage(imageId, event) {
        var $ = jQuery || window.$;
        if (event) {
            event.preventDefault();
        }
        
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Resmi silmek istediğinize emin misiniz?',
                text: 'Bu işlem geri alınamaz!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '{{ __('products.yes_delete') }}',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{ route("products.delete-product-image", ":id") }}'.replace(':id', imageId),
                        type: 'GET',
                        success: function(response) {
                            console.log('Silme başarılı:', response);
                            Swal.fire('{{ __('products.deleted') }}', '{{ __('products.image_deleted_success') }}', 'success').then(function() {
                                // Resimleri yeniden yükle
                                if (typeof loadProductImages === 'function') {
                                    loadProductImages({{ $product->id }});
                                } else {
                                    location.reload();
                                }
                            });
                        },
                        error: function(xhr, status, error) {
                            console.error('Silme hatası:', error, xhr.responseText);
                            var errorMsg = 'Resim silinirken bir hata oluştu.';
                            if (xhr.responseJSON && xhr.responseJSON.error) {
                                errorMsg = xhr.responseJSON.error;
                            }
                            Swal.fire('Hata!', errorMsg, 'error');
                        }
                    });
                }
            });
        } else {
            if (confirm('Bu resmi silmek istediğinize emin misiniz?')) {
                $.ajax({
                    url: '{{ route("products.delete-product-image", ":id") }}'.replace(':id', imageId),
                    type: 'GET',
                    success: function(response) {
                        if (typeof loadProductImages === 'function') {
                            loadProductImages({{ $product->id }});
                        } else {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        alert('Resim silinirken bir hata oluştu.');
                    }
                });
            }
        }
        return false;
    }
        
    // Resim sırasını güncelle
    function updateImageOrder(mediaId, oldOrder, newOrder, productId) {
        var $ = jQuery || window.$;
        console.log('Sıra güncelleniyor:', mediaId, oldOrder, '->', newOrder);
        
        $.ajax({
            url: '{{ route("products.show-product-images", [0, 0, 0]) }}'.replace('0/0/0', productId + '/' + mediaId + '/' + newOrder),
            type: 'GET',
            success: function(response) {
                console.log('Sıra güncellendi:', response);
                // Resimleri yeniden yükle
                if (typeof loadProductImages === 'function') {
                    loadProductImages(productId);
                } else {
                    location.reload();
                }
            },
            error: function(xhr, status, error) {
                console.error('Sıra güncelleme hatası:', error, xhr.responseText);
                // Hata durumunda select'i eski değerine geri al
                $('#order-select-' + mediaId).val(oldOrder);
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Hata!', 'Sıra güncellenirken bir hata oluştu.', 'error');
                } else {
                    alert('Sıra güncellenirken bir hata oluştu.');
                }
            }
        });
    }
        
    // Resim yükleme hatası handler - maksimum 2 kere dener
    function handleImageError(img) {
        // Önce onerror'u kaldır ki sonsuz döngüye girmesin
        img.onerror = null;
        
        var retryCount = parseInt(img.getAttribute('data-retry-count') || '0');
        
        if (retryCount >= 2) {
            // 2 kere denendi, artık deneme
            console.log('Resim yüklenemedi, maksimum deneme sayısına ulaşıldı:', img.getAttribute('data-thumb-url'));
            img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
            return;
        }
        
        // Retry count'u artır
        retryCount++;
        img.setAttribute('data-retry-count', retryCount);
        
        // Orijinal URL'i dene
        var originalUrl = img.getAttribute('data-original-url');
        if (originalUrl && retryCount === 1) {
            console.log('Thumbnail yüklenemedi, orijinal deneniyor:', originalUrl);
            // Yeni bir onerror handler ekle, ama sadece bir kere daha denesin
            img.onerror = function() {
                img.onerror = null;
                console.log('Orijinal resim de yüklenemedi');
                img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
            };
            img.src = originalUrl;
        } else {
            // İkinci denemede de başarısız olursa durdur
            console.log('Resim yüklenemedi, deneme sayısı:', retryCount);
            img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
        }
    }

    // Resimleri yeniden yükleme fonksiyonu
    function loadProductImages(productId) {
        var $ = jQuery || window.$;
        $.ajax({
            url: '{{ route("products.show-product-images", [0, 0, 0]) }}'.replace('0/0/0', productId + '/0/0'),
            type: 'GET',
            success: function(response) {
                $('#images-list').html(response);
            },
            error: function(xhr, status, error) {
                console.error('Resimler yüklenirken hata:', error);
                $('#images-list').html('<div class="col-md-12"><div class="alert alert-danger">' + langKeys.upload_error + '</div></div>');
            }
        });
    }
    
    // jQuery'nin yüklenmesini bekle - Modal ve global fonksiyonlar için
    (function() {
        function initModalAndGlobalFunctions() {
            if (typeof jQuery === 'undefined' && typeof $ === 'undefined') {
                setTimeout(initModalAndGlobalFunctions, 100);
                return;
            }
            
            var $ = jQuery || window.$;
            
            // Resim Kütüphanesi Modal JavaScript
            // Modal açıldığında resim kütüphanesini yükle
            $('#largeImageUploadModal').on('shown.bs.modal', function() {
                currentMediaPage = 1;
                selectedMediaIds = []; // Seçimleri temizle
                updateAddButtonState();
                loadMediaLibrary(currentMediaPage);
            });
            
            // Modal kapandığında seçimleri temizle ve backdrop'u kaldır
            $('#largeImageUploadModal').on('hidden.bs.modal', function() {
                selectedMediaIds = [];
                updateAddButtonState();
                // Modal içeriğini temizle
                $('#media-library-items').empty();
                $('#media-library-pagination').empty();
                $('#media-library-loading').show();
                $('#media-library-grid').hide();
                $('#media-library-error').hide();
                
                // Backdrop'u temizle (eğer kaldıysa)
                $('body').removeClass('modal-open');
                $('.modal-backdrop').remove();
            });
            
            // Sayfa yüklendiğinde buton durumunu ayarla
            $(document).ready(function() {
                updateAddButtonState();
            });
            
            // Seçili resimleri product'a ekle
            $('.add-selected-media-btn').on('click', function() {
                if (selectedMediaIds.length === 0) {
                    return;
                }
                
                var addButtons = $('.add-selected-media-btn');
                addButtons.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> {{ __('products.loading') }}');
                
                $.ajax({
                    url: '{{ route("add-media-to-product") }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        product_id: {{ $product->id }},
                        media_ids: selectedMediaIds
                    },
                    dataType: 'json',
                    success: function(response) {
                        console.log('Media ekleme response:', response);
                        updateAddButtonState();
                        
                        if (response && response.success) {
                            // Seçilen resim sayısını sakla (temizlemeden önce)
                            var addedCount = selectedMediaIds.length;
                            
                            // Seçimleri temizle
                            selectedMediaIds = [];
                            
                            // Modal'ı tamamen kapat ve backdrop'u temizle
                            $('#largeImageUploadModal').modal('hide');
                            
                            // Resimleri yenile
                            if (typeof loadProductImages === 'function') {
                                loadProductImages({{ $product->id }});
                            } else {
                                location.reload();
                            }
                            
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: langKeys.success,
                                    text: response.message || langKeys.images_added.replace(':count', addedCount),
                                    icon: 'success',
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(function() {
                                    // Swal kapandıktan sonra backdrop'u temizle
                                    $('body').removeClass('modal-open');
                                    $('.modal-backdrop').remove();
                                });
                            } else {
                                // Swal yoksa direkt temizle
                                setTimeout(function() {
                                    $('body').removeClass('modal-open');
                                    $('.modal-backdrop').remove();
                                }, 100);
                            }
                        } else {
                            var errorMsg = response.error || langKeys.add_images_error;
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    title: langKeys.error,
                                    text: errorMsg,
                                    icon: 'error'
                                });
                            } else {
                                alert(errorMsg);
                            }
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Media ekleme hatası:', error, xhr.responseText);
                        updateAddButtonState();
                        var errorMsg = langKeys.add_images_error;
                        if (xhr.responseJSON && xhr.responseJSON.error) {
                            errorMsg = xhr.responseJSON.error;
                        }
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                title: langKeys.error,
                                text: errorMsg,
                                icon: 'error'
                            });
                        } else {
                            alert(errorMsg);
                        }
                    }
                });
            });
        }
        
        initModalAndGlobalFunctions();
    })();
    
    // Resim kütüphanesini yükle
    function loadMediaLibrary(page) {
        var $ = jQuery || window.$;
        var websiteId = $('#website_id').val();
        console.log('Website ID:', websiteId);
        
        if (!websiteId) {
            $('#media-library-error').html('Website ID bulunamadı.').show();
            $('#media-library-loading').hide();
            $('#media-library-grid').hide();
            return;
        }
        
        // Loading göster
        $('#media-library-loading').show();
        $('#media-library-grid').hide();
        $('#media-library-error').hide();
        
        // Route URL'ini oluştur - route helper kullanarak
        var url = '{{ route("website-product-media-library", ["website_id" => "PLACEHOLDER"]) }}';
        url = url.replace('PLACEHOLDER', websiteId);
        url += '?page=' + page + '&per_page=' + mediaPerPage + '&exclude_product_id=' + {{ $product->id }};
        console.log('Media library URL:', url);
        
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log('Media library response:', response);
                $('#media-library-loading').hide();
                
                if (response && response.success && response.data) {
                    displayMediaLibrary(response.data, response.pagination);
                    $('#media-library-grid').show();
                } else {
                    var errorMsg = langKeys.upload_error;
                    if (response && response.error) {
                        errorMsg = response.error;
                    }
                    $('#media-library-error').html(errorMsg).show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Media library yükleme hatası:', {
                    status: status,
                    error: error,
                    statusCode: xhr.status,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON
                });
                $('#media-library-loading').hide();
                var errorMsg = langKeys.upload_error;
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                } else if (xhr.status === 404) {
                    errorMsg = '{{ __('products.not_found') }}';
                } else if (xhr.status === 500) {
                    errorMsg = '{{ __('products.error_occurred') }}: ' + (xhr.responseJSON ? xhr.responseJSON.error : xhr.responseText);
                } else if (xhr.responseText) {
                    errorMsg = langKeys.error + ': ' + xhr.responseText.substring(0, 200);
                }
                $('#media-library-error').html('<strong>' + langKeys.error + ':</strong> ' + errorMsg).show();
            }
        });
    }
    
    // Media kütüphanesini göster
    function displayMediaLibrary(mediaItems, pagination) {
        var $ = jQuery || window.$;
        var container = $('#media-library-items');
        container.empty();
        
        if (mediaItems.length === 0) {
            container.html('<div class="col-md-12 text-center"><p class="text-muted">{{ __('products.no_images_uploaded') }}</p></div>');
            $('#media-library-pagination').empty();
            return;
        }
        
        // Her bir media item için card oluştur
        mediaItems.forEach(function(item) {
            var isSelected = selectedMediaIds.indexOf(item.id) !== -1;
            var checkedAttr = isSelected ? 'checked' : '';
            var selectedClass = isSelected ? 'border-primary border-2' : '';
            
            var mediaCard = $('<div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">' +
                '<div class="card media-library-item h-100 ' + selectedClass + '" style="cursor: pointer; transition: all 0.3s;" data-media-id="' + item.id + '">' +
                '<div class="card-body text-center p-2 d-flex flex-column" style="position: relative;">' +
                '<img src="' + item.thumb_url + '" alt="' + (item.name || 'Resim') + '" ' +
                'style="width: 100%; height: 150px; border-radius: 4px; object-fit: cover; flex: 1;" ' +
                'onerror="this.src=\'data:image/svg+xml,%3Csvg xmlns=\\\'http://www.w3.org/2000/svg\\\' width=\\\'200\\\' height=\\\'200\\\'%3E%3Crect fill=\\\'%23ddd\\\' width=\\\'200\\\' height=\\\'200\\\'/%3E%3Ctext fill=\\\'%23999\\\' font-family=\\\'sans-serif\\\' font-size=\\\'14\\\' x=\\\'50%25\\\' y=\\\'50%25\\\' text-anchor=\\\'middle\\\' dy=\\\'.3em\\\'%3EResim yüklenemedi%3C/text%3E%3C/svg%3E\'">' +
                '<div class="mt-2">' +
                '<input type="checkbox" class="media-checkbox" data-media-id="' + item.id + '" ' + checkedAttr + '>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '</div>');
            
            container.append(mediaCard);
        });
        
        // Pagination oluştur
        displayPagination(pagination);
        
        // Checkbox değişikliklerini dinle
        $('.media-checkbox').on('change', function(e) {
            e.stopPropagation(); // Card click event'ini engelle
            var mediaId = parseInt($(this).data('media-id'));
            var isChecked = $(this).is(':checked');
            
            if (isChecked) {
                if (selectedMediaIds.indexOf(mediaId) === -1) {
                    selectedMediaIds.push(mediaId);
                }
            } else {
                var index = selectedMediaIds.indexOf(mediaId);
                if (index !== -1) {
                    selectedMediaIds.splice(index, 1);
                }
            }
            
            // Card görünümünü güncelle
            var card = $(this).closest('.media-library-item');
            if (isChecked) {
                card.addClass('border-primary border-2');
            } else {
                card.removeClass('border-primary border-2');
            }
            
            updateAddButtonState();
        });
        
        // Card'a tıklandığında checkbox'ı toggle et
        $('.media-library-item').on('click', function(e) {
            if (!$(e.target).is('input[type="checkbox"]')) {
                var checkbox = $(this).find('.media-checkbox');
                checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
            }
        });
    }
        
    // Pagination göster
    function displayPagination(pagination) {
        var $ = jQuery || window.$;
        var paginationHtml = '<nav aria-label="Media library pagination">' +
            '<ul class="pagination">';
        
        // Önceki sayfa butonu
        if (pagination.current_page > 1) {
            paginationHtml += '<li class="page-item">' +
                '<a class="page-link" href="javascript:void(0)" onclick="loadMediaLibrary(' + (pagination.current_page - 1) + ')">Önceki</a>' +
                '</li>';
        } else {
            paginationHtml += '<li class="page-item disabled">' +
                '<span class="page-link">Önceki</span>' +
                '</li>';
        }
        
        // Sayfa numaraları
        for (var i = 1; i <= pagination.last_page; i++) {
            if (i === pagination.current_page) {
                paginationHtml += '<li class="page-item active">' +
                    '<span class="page-link">' + i + '</span>' +
                    '</li>';
            } else {
                paginationHtml += '<li class="page-item">' +
                    '<a class="page-link" href="javascript:void(0)" onclick="loadMediaLibrary(' + i + ')">' + i + '</a>' +
                    '</li>';
            }
        }
        
        // Sonraki sayfa butonu
        if (pagination.current_page < pagination.last_page) {
            paginationHtml += '<li class="page-item">' +
                '<a class="page-link" href="javascript:void(0)" onclick="loadMediaLibrary(' + (pagination.current_page + 1) + ')">Sonraki</a>' +
                '</li>';
        } else {
            paginationHtml += '<li class="page-item disabled">' +
                '<span class="page-link">Sonraki</span>' +
                '</li>';
        }
        
        paginationHtml += '</ul>' +
            '</nav>';
        
        // Toplam kayıt bilgisi
        paginationHtml += '<div class="text-center mt-2">' +
            '<small class="text-muted">Toplam ' + pagination.total + ' resim (Sayfa ' + pagination.current_page + ' / ' + pagination.last_page + ')</small>' +
            '</div>';
        
        $('#media-library-pagination').html(paginationHtml);
    }
        
    // "Resimleri Ekle" butonunun durumunu güncelle
    function updateAddButtonState() {
        var $ = jQuery || window.$;
        var addBtns = $('.add-selected-media-btn');
        if (!addBtns.length) return; // Buton henüz yüklenmemişse çık
        
        if (selectedMediaIds.length === 0) {
            addBtns.prop('disabled', true);
            addBtns.html('<i class="bi bi-plus-circle"></i> {{ __('products.add_images') }}');
        } else {
            addBtns.prop('disabled', false);
            addBtns.html('<i class="bi bi-plus-circle"></i> {{ __('products.add_images') }} (' + selectedMediaIds.length + ')');
        }
    }
</script>
