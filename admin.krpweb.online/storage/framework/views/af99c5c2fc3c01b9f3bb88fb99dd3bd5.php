<div class="row">
    <div class="col-md-12">
        
        <input type="hidden" id="customer_id" value="<?php echo e($post->customer_id); ?>">
        <input type="hidden" id="website_id" value="<?php echo e($post->website_id); ?>">
        
        
        <?php if($submit_form): ?>
            
            <form id="images-upload-form" action="<?php echo e(route('post-images-upload')); ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="post_id" value="<?php echo e($post->id); ?>">
                <input type="hidden" name="customer_id" value="<?php echo e($post->customer_id); ?>">
                <input type="hidden" name="website_id" value="<?php echo e($post->website_id); ?>">
                
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?php echo e(__('content.multiple_image_upload')); ?></h5>
                        <div>
                            <button type="button" class="btn btn-danger btn-sm mr-2" onclick="deleteAllPostImages(<?php echo e($post->id); ?>)">
                                <i class="bi bi-trash"></i> <?php echo e(__('content.delete_all_images')); ?>

                            </button>
                            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#largeImageUploadModal">
                                <i class="bi bi-images"></i> <?php echo e(__('content.image_library')); ?>

                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="images_normal"><?php echo e(__('content.select_images')); ?></label>
                            <input type="file" style="display: none;" id="images_normal" name="images[]" class="form-control" accept="image/*" multiple required>
                            <small class="form-text text-muted"><?php echo e(__('content.select_multiple_images')); ?></small>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <span class="glyphicon glyphicon-upload"></span> <?php echo e(__('content.upload')); ?>

                        </button>
                    </div>
                </div>
            </form>
        <?php else: ?>
            
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?php echo e(__('content.multiple_image_upload')); ?></h5>
                    <div>
                        <button type="button" class="btn btn-danger btn-sm mr-2" onclick="deleteAllPostImages(<?php echo e($post->id); ?>)">
                            <i class="bi bi-trash"></i> <?php echo e(__('content.delete_all_images')); ?>

                        </button>
                        <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#largeImageUploadModal">
                            <i class="bi bi-images"></i> <?php echo e(__('content.image_library')); ?>

                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="drop-zone" class="drop-zone" style="border: 2px dashed #ccc; border-radius: 8px; padding: 40px; text-align: center; background-color: #f9f9f9; cursor: pointer; transition: all 0.3s;">
                        <i class="bi bi-cloud-upload" style="font-size: 48px; color: #6c757d; margin-bottom: 15px;"></i>
                        <p class="mb-2" style="font-size: 16px; color: #6c757d;">
                            <strong><?php echo e(__('content.drag_drop_images')); ?></strong>
                        </p>
                        <p class="mb-3" style="font-size: 14px; color: #999;">
                            <?php echo e(__('content.or')); ?>

                        </p>
                        <input type="file" style="display: none;" id="upload_images" name="images[]" class="d-none" accept="image/*" multiple>
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('upload_images').click()">
                            <i class="bi bi-folder2-open"></i> <?php echo e(__('content.select_file')); ?>

                        </button>
                        <p class="mt-3 mb-0" style="font-size: 12px; color: #999;">
                            <?php echo e(__('content.select_multiple_images')); ?>

                        </p>
                    </div>
                    <div id="file-list" class="mt-3" style="display: none;">
                        <h6><?php echo e(__('content.selected_files')); ?></h6>
                        <div id="file-preview-container" class="row mb-3"></div>
                        <button type="button" id="upload-all-btn" class="btn btn-success mt-3" style="display: none;">
                            <span class="glyphicon glyphicon-upload"></span> <?php echo e(__('content.upload_all')); ?>

                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        
        <div class="modal fade" id="largeImageUploadModal" tabindex="-1" role="dialog" aria-labelledby="largeImageUploadModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl" role="document" style="max-width: 95%;">
                <div class="modal-content">
                    <div class="modal-header d-flex justify-content-between align-items-center">
                        <h5 class="modal-title mb-0" id="largeImageUploadModalLabel"><?php echo e(__('content.image_library')); ?></h5>
                        <div class="d-flex align-items-center">
                            <button type="button" id="add-selected-media-btn" class="btn btn-success btn-sm mr-2" disabled>
                                <i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?>

                            </button>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="margin: 0; padding: 0.5rem;">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body" style="min-height: 600px;">
                        
                        <div id="media-library-loading" class="text-center" style="padding: 50px;">
                            <i class="bi bi-arrow-repeat" style="font-size: 48px; animation: spin 1s linear infinite;"></i>
                            <p class="mt-3"><?php echo e(__('content.loading')); ?></p>
                        </div>
                        
                        
                        <div id="media-library-grid" style="display: none;">
                            <div class="row" id="media-library-items">
                                <!-- Media items buraya eklenecek -->
                            </div>
                            
                            
                            <div class="mt-3 mb-2 d-flex justify-content-center">
                                <button type="button" id="add-selected-media-btn-bottom" class="btn btn-success btn-sm" disabled>
                                    <i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?>

                                </button>
                            </div>
                            
                            
                            <div id="media-library-pagination" class="mt-4 d-flex justify-content-center">
                                <!-- Pagination buraya eklenecek -->
                            </div>
                        </div>
                        
                        
                        <div id="media-library-error" class="alert alert-danger" style="display: none;">
                            <!-- Hata mesajı buraya eklenecek -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('content.close')); ?></button>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="row" id="images-list">
            <?php if($images->count() > 0): ?>
                <?php $__currentLoopData = $images; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="col-md-3 mb-3" id="image-item-<?php echo e($image->id); ?>">
                        <div class="card">
                            <div class="card-body text-center">
                                <label for="order-select-<?php echo e($image->id); ?>" class="small mb-1"><?php echo e(__('content.order')); ?></label>
                                <select id="order-select-<?php echo e($image->id); ?>" 
                                        class="form-control form-control-sm mb-2" 
                                        style="width: 80px; margin: 0 auto;"
                                        onchange="updateImageOrder(<?php echo e($image->id); ?>, <?php echo e($image->count); ?>, this.value, <?php echo e($post->id); ?>)">
                                    <?php for($i = 1; $i <= $images->count(); $i++): ?>
                                        <option value="<?php echo e($i); ?>" <?php echo e(($image->count ?? $loop->iteration) == $i ? 'selected' : ''); ?>>
                                            <?php echo e($i); ?>

                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <?php
                                    // IMAGE_SERVER - env'den al
                                    $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                                    $imageServer = rtrim($imageServer, '/'); // Sonundaki slash'ı kaldır
                                    $thumbUrl = $imageServer . '/get-files/' . $image->id;
                                    $originalUrl = $imageServer . '/get-files/' . $image->id . '?original=1';
                                ?>
                               
                                <img src="<?php echo e($thumbUrl); ?>" 
                                     alt="Resim" 
                                     style="max-width: 100%; max-height: 200px; cursor: pointer;" 
                                     onclick="openImageModal(<?php echo e($image->id); ?>)"
                                     title="Resme tıklayarak büyütün"
                                     data-image-id="<?php echo e($image->id); ?>"
                                     data-thumb-url="<?php echo e($thumbUrl); ?>"
                                     data-original-url="<?php echo e($originalUrl); ?>"
                                     data-retry-count="0"
                                     onerror="handleImageError(this)"><br>
                                <button type="button" class="btn btn-sm btn-danger mt-2" onclick="deletePostImage(<?php echo e($image->id); ?>, event)">
                                    <span class="glyphicon glyphicon-trash"></span> <?php echo e(__('content.delete_image')); ?>

                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php else: ?>
                <div class="col-md-12">
                    <p class="text-muted text-center"><?php echo e(__('content.no_images_uploaded')); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    var selectedFiles = [];
    var submitForm = <?php echo e($submit_form ? 'true' : 'false'); ?>;
    // Post'a ait tüm media id'leri (zaten ekli olanlar - bunlar "ekle" ile tekrar eklenmesin)
    var postMediaIds = <?php echo json_encode($postMediaIds ?? [], 15, 512) ?>;
    
    // Language keys for JavaScript
    var langKeys = {
        remove: '<?php echo e(__('content.remove')); ?>',
        add_images: '<?php echo e(__('content.add_images')); ?>',
        uploading_files: '<?php echo e(__('content.uploading_files', ['count' => ':count'])); ?>',
        success: '<?php echo e(__('content.success')); ?>',
        error: '<?php echo e(__('content.error')); ?>',
        files_uploaded: '<?php echo e(__('content.files_uploaded', ['count' => ':count'])); ?>',
        upload_error: '<?php echo e(__('content.upload_error')); ?>',
        images_added: '<?php echo e(__('content.images_added', ['count' => ':count'])); ?>',
        add_images_error: '<?php echo e(__('content.add_images_error')); ?>'
    };
    
    $(document).ready(function() {
        <?php if($submit_form): ?>
        // Normal form submit için
        $('#images-upload-form').on('submit', function(e) {
            // Form normal submit olacak, hata durumunda sayfa yenilenecek ve hata gösterilecek
        });
        <?php else: ?>
        // AJAX upload için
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
            selectedFiles = [];
            $('#file-preview-container').empty();
            
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                if (file.type.startsWith('image/')) {
                    selectedFiles.push(file);
                    
                    // Preview oluştur
                    var reader = new FileReader();
                    reader.onload = (function(fileIndex) {
                        return function(e) {
                            var previewCol = $('<div class="col-md-3 mb-3" id="preview-' + fileIndex + '">' +
                                '<div class="card">' +
                                '<div class="card-body text-center p-2">' +
                                '<img src="' + e.target.result + '" alt="Preview" style="max-width: 100%; max-height: 150px; border-radius: 4px;">' +
                                '<button type="button" class="btn btn-xs btn-danger mt-2" onclick="removeFile(' + fileIndex + ')">' +
                                '<span class="glyphicon glyphicon-remove"></span> ' + langKeys.remove +
                                '</button>' +
                                '</div>' +
                                '</div>' +
                                '</div>');
                            $('#file-preview-container').append(previewCol);
                        };
                    })(selectedFiles.length - 1);
                    reader.readAsDataURL(file);
                }
            }
            
            if (selectedFiles.length > 0) {
                fileList.show();
                uploadAllBtn.show();
            } else {
                fileList.hide();
                uploadAllBtn.hide();
            }
        }
        
        // Remove file from list
        window.removeFile = function(index) {
            // Preview'ı kaldır
            $('#preview-' + index).remove();
            // Dosyayı array'den kaldır
            selectedFiles.splice(index, 1);
            
            // Index'leri güncelle
            updateIndices();
            
            if (selectedFiles.length === 0) {
                fileList.hide();
                uploadAllBtn.hide();
            }
        };
        
        // Index'leri güncelle
        function updateIndices() {
            $('#file-preview-container > div').each(function(index) {
                $(this).attr('id', 'preview-' + index);
                $(this).find('button').attr('onclick', 'removeFile(' + index + ')');
            });
        }
        
        // Format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
        
        // Upload all files
        uploadAllBtn.on('click', function() {
            if (selectedFiles.length === 0) {
                return;
            }
            
            var uploadBtn = $(this);
            var totalFiles = selectedFiles.length;
            var originalHtml = uploadBtn.html();
            uploadBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> <?php echo e(__('content.uploading_files', ['count' => ''])); ?>'.replace(':count', totalFiles));
            
            // Tüm dosyaları tek bir FormData'ya ekle
            var formData = new FormData();
            
            // Tüm dosyaları images[] array olarak ekle
            for (var i = 0; i < selectedFiles.length; i++) {
                formData.append('images[]', selectedFiles[i], selectedFiles[i].name);
            }
            
            formData.append('post_id', <?php echo e($post->id); ?>);
            formData.append('customer_id', $('#customer_id').val());
            formData.append('website_id', $('#website_id').val());
            formData.append('_token', '<?php echo e(csrf_token()); ?>');
            
            // Debug: FormData içeriğini kontrol et
            console.log('Gönderilen dosya sayısı:', selectedFiles.length);
            
            // Tek bir POST isteği gönder
            $.ajax({
                url: '<?php echo e(route("post-images-upload")); ?>',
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
                    if (typeof loadPostImages === 'function') {
                        console.log('loadPostImages fonksiyonu çağrılıyor');
                        loadPostImages(<?php echo e($post->id); ?>);
                    } else {
                        console.log('loadPostImages fonksiyonu bulunamadı, sayfa yenileniyor');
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
                            title: 'Başarılı!',
                            text: response.message || totalFiles + ' dosya başarıyla yüklendi.',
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
                    var errorMsg = response.error || 'Dosyalar yüklenirken bir hata oluştu.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hata!',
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
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hata!',
                            text: xhr.responseJSON.error,
                            icon: 'error'
                        });
                    } else {
                        alert('Hata: ' + xhr.responseJSON.error);
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hata!',
                            text: 'Resimler yüklenirken hata oluştu.',
                            icon: 'error'
                        });
                    } else {
                        alert('Resimler yüklenirken hata oluştu.');
                    }
                }
            });
        });
        <?php endif; ?>
    });
    
    // Tüm resimleri sil (global function)
    function deleteAllPostImages(postId) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<?php echo e(__('content.delete_all_images_confirm')); ?>',
                text: '<?php echo e(__('content.delete_all_images_warning')); ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<?php echo e(__('content.yes')); ?>',
                cancelButtonText: '<?php echo e(__('content.cancel')); ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo e(route("post-images-delete-all", ":id")); ?>'.replace(':id', postId),
                        type: 'DELETE',
                        data: {
                            _token: '<?php echo e(csrf_token()); ?>'
                        },
                        success: function(response) {
                            console.log('Tüm resimler silindi:', response);
                            Swal.fire({
                                title: '<?php echo e(__('content.success')); ?>',
                                text: response.message || '<?php echo e(__('content.all_images_deleted')); ?>',
                                icon: 'success'
                            }).then(function() {
                                // Resimleri yeniden yükle
                                if (typeof loadPostImages === 'function') {
                                    loadPostImages(postId);
                                } else {
                                    // Fallback: sayfayı yenile
                                    location.reload();
                                }
                            });
                        },
                        error: function(xhr, status, error) {
                            console.error('Tüm resimleri silme hatası:', error, xhr.responseText);
                            var errorMsg = '<?php echo e(__('content.delete_all_images_error')); ?>';
                            if (xhr.responseJSON && xhr.responseJSON.error) {
                                errorMsg = xhr.responseJSON.error;
                            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                title: '<?php echo e(__('content.error')); ?>',
                                text: errorMsg,
                                icon: 'error'
                            });
                        }
                    });
                }
            });
        } else {
            if (confirm('<?php echo e(__('content.delete_all_images_confirm')); ?>')) {
                $.ajax({
                    url: '<?php echo e(route("post-images-delete-all", ":id")); ?>'.replace(':id', postId),
                    type: 'DELETE',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>'
                    },
                    success: function(response) {
                        // Resimleri yeniden yükle
                        if (typeof loadPostImages === 'function') {
                            loadPostImages(postId);
                        } else {
                            // Fallback: sayfayı yenile
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        alert('<?php echo e(__('content.delete_all_images_error')); ?>');
                    }
                });
            }
        }
        return false;
    }
    
    // Resim silme (global function)
    function deletePostImage(imageId, event) {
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
                confirmButtonText: '<?php echo e(__('content.yes_delete')); ?>',
                cancelButtonText: 'İptal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo e(route("post-images-delete", ":id")); ?>'.replace(':id', imageId),
                        type: 'DELETE',
                        data: {
                            _token: '<?php echo e(csrf_token()); ?>'
                        },
                        success: function(response) {
                            console.log('Silme başarılı:', response);
                            Swal.fire('<?php echo e(__('content.deleted')); ?>', '<?php echo e(__('content.image_deleted_success')); ?>', 'success').then(function() {
                                // Resimleri yeniden yükle
                                if (typeof loadPostImages === 'function') {
                                    loadPostImages(<?php echo e($post->id); ?>);
                                } else {
                                    // Fallback: sayfayı yenile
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
                    url: '<?php echo e(route("post-images-delete", ":id")); ?>'.replace(':id', imageId),
                    type: 'DELETE',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>'
                    },
                    success: function(response) {
                        // Resimleri yeniden yükle
                        if (typeof loadPostImages === 'function') {
                            loadPostImages(<?php echo e($post->id); ?>);
                        } else {
                            // Fallback: sayfayı yenile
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
    function updateImageOrder(mediaId, oldOrder, newOrder, postId) {
        console.log('Sıra güncelleniyor:', mediaId, oldOrder, '->', newOrder);
        
        $.ajax({
            url: '<?php echo e(route("post-images-update-order")); ?>',
            type: 'POST',
            data: {
                _token: '<?php echo e(csrf_token()); ?>',
                media_id: mediaId,
                old_order: oldOrder,
                new_order: newOrder,
                post_id: postId
            },
            success: function(response) {
                console.log('Sıra güncellendi:', response);
                // Resimleri yeniden yükle
                if (typeof loadPostImages === 'function') {
                    loadPostImages(postId);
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
    
    var postImageLoadFailedSvg = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';

    function showPostImageLoadFailedPlaceholder(img) {
        img.src = postImageLoadFailedSvg;
    }

    // Resim yükleme hatası: thumbnail → orijinal; hâlâ yoksa IMAGE_SERVER success:false ise Media silinir
    function handleImageError(img) {
        img.onerror = null;

        var retryCount = parseInt(img.getAttribute('data-retry-count') || '0');

        if (retryCount >= 2) {
            console.log('Resim yüklenemedi, maksimum deneme sayısına ulaşıldı:', img.getAttribute('data-thumb-url'));
            var mediaId = img.getAttribute('data-image-id');
            if (mediaId) {
                $.ajax({
                    url: '<?php echo e(route("post-images-purge-if-missing", ":id")); ?>'.replace(':id', mediaId),
                    type: 'POST',
                    data: { _token: '<?php echo e(csrf_token()); ?>' },
                    success: function(r) {
                        if (r && r.deleted && typeof loadPostImages === 'function') {
                            loadPostImages(<?php echo e($post->id); ?>);
                            return;
                        }
                        showPostImageLoadFailedPlaceholder(img);
                    },
                    error: function() {
                        showPostImageLoadFailedPlaceholder(img);
                    }
                });
            } else {
                showPostImageLoadFailedPlaceholder(img);
            }
            return;
        }

        retryCount++;
        img.setAttribute('data-retry-count', retryCount);

        var originalUrl = img.getAttribute('data-original-url');
        if (originalUrl && retryCount === 1) {
            console.log('Thumbnail yüklenemedi, orijinal deneniyor:', originalUrl);
            img.onerror = function() {
                img.onerror = null;
                console.log('Orijinal resim de yüklenemedi');
                img.setAttribute('data-retry-count', '2');
                handleImageError(img);
            };
            img.src = originalUrl;
        } else {
            console.log('Resim yüklenemedi, deneme sayısı:', retryCount);
            img.setAttribute('data-retry-count', '2');
            handleImageError(img);
        }
    }

    // Resim Kütüphanesi Modal JavaScript
    var currentMediaPage = 1;
    var mediaPerPage = 24;
    var selectedMediaIds = []; // Seçili media ID'leri
    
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
    
    // Resim kütüphanesini yükle
    function loadMediaLibrary(page) {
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
        var url = '<?php echo e(route("website-media-library", ["website_id" => "PLACEHOLDER"])); ?>';
        url = url.replace('PLACEHOLDER', websiteId);
        url += '?page=' + page + '&per_page=' + mediaPerPage;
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
                    var errorMsg = 'Resimler yüklenirken bir hata oluştu.';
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
                var errorMsg = 'Resimler yüklenirken bir hata oluştu.';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                } else if (xhr.status === 404) {
                    errorMsg = 'Route bulunamadı. Lütfen sayfayı yenileyin.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Sunucu hatası: ' + (xhr.responseJSON ? xhr.responseJSON.error : xhr.responseText);
                } else if (xhr.responseText) {
                    errorMsg = 'Hata: ' + xhr.responseText.substring(0, 200);
                }
                $('#media-library-error').html('<strong>Hata:</strong> ' + errorMsg).show();
            }
        });
    }
    
    // Media kütüphanesini göster
    function displayMediaLibrary(mediaItems, pagination) {
        var container = $('#media-library-items');
        container.empty();
        
        if (mediaItems.length === 0) {
            container.html('<div class="col-md-12 text-center"><p class="text-muted"><?php echo e(__('content.no_images_uploaded')); ?></p></div>');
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
        var addBtn = $('#add-selected-media-btn');
        var addBtnBottom = $('#add-selected-media-btn-bottom');
        if (!addBtn.length) return;
        
        if (selectedMediaIds.length === 0) {
            addBtn.prop('disabled', true).html('<i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?>');
            if (addBtnBottom.length) addBtnBottom.prop('disabled', true).html('<i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?>');
        } else {
            addBtn.prop('disabled', false).html('<i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?> (' + selectedMediaIds.length + ')');
            if (addBtnBottom.length) addBtnBottom.prop('disabled', false).html('<i class="bi bi-plus-circle"></i> <?php echo e(__('content.add_images')); ?> (' + selectedMediaIds.length + ')');
        }
    }
    
    // Sayfa yüklendiğinde buton durumunu ayarla
    $(document).ready(function() {
        updateAddButtonState();
    });
    
    // Seçili resimleri post'a ekle (üst ve alt buton aynı işlem)
    function addSelectedMediaToPost(btn) {
        if (selectedMediaIds.length === 0) return;
        
        // Post'a zaten ait olan media id'lerini çıkar
        var toAdd = selectedMediaIds.filter(function(id) { return postMediaIds.indexOf(id) === -1; });
        
        if (toAdd.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Bilgi',
                    text: 'Seçilen resimler zaten bu içeriğe ekli.',
                    icon: 'info'
                });
            }
            return;
        }
        
        var originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> Ekleniyor...');
        
        $.ajax({
            url: '<?php echo e(route("add-media-to-post")); ?>',
            type: 'POST',
            data: {
                _token: '<?php echo e(csrf_token()); ?>',
                post_id: <?php echo e($post->id); ?>,
                media_ids: toAdd
            },
            dataType: 'json',
            success: function(response) {
                console.log('Media ekleme response:', response);
                btn.prop('disabled', false).html(originalHtml);
                
                if (response && response.success) {
                    var addedCount = (response.added_count !== undefined) ? response.added_count : toAdd.length;
                    selectedMediaIds = [];
                    updateAddButtonState();
                    
                    $('#largeImageUploadModal').modal('hide');
                    
                    if (typeof loadPostImages === 'function') {
                        loadPostImages(<?php echo e($post->id); ?>);
                    } else {
                        location.reload();
                    }
                    
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Başarılı!',
                            text: response.message || addedCount + ' resim başarıyla eklendi.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(function() {
                            $('body').removeClass('modal-open');
                            $('.modal-backdrop').remove();
                        });
                    } else {
                        alert(response.message || addedCount + ' resim eklendi.');
                    }
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ title: 'Hata', text: response.error || 'Eklenemedi', icon: 'error' });
                    } else {
                        alert(response.error || 'Eklenemedi');
                    }
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalHtml);
                var err = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Resimler eklenirken hata oluştu.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'Hata', text: err, icon: 'error' });
                } else {
                    alert(err);
                }
            }
        });
    }
    
    $('#add-selected-media-btn').on('click', function() {
        addSelectedMediaToPost($(this));
    });
    
    $('#add-selected-media-btn-bottom').on('click', function() {
        addSelectedMediaToPost($(this));
    });
    
    // CSS animasyonu için
    if (typeof document !== 'undefined') {
        var style = document.createElement('style');
        style.textContent = '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
        document.head.appendChild(style);
    }
</script>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/post_images.blade.php ENDPATH**/ ?>