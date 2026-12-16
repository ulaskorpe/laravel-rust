

<?php $__env->startSection('css'); ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
    .media-thumbnail {
        width: 100%;
        height: 120px;
        object-fit: cover;
        border-radius: 4px;
        cursor: pointer;
    }
    .media-card {
        transition: all 0.3s;
        height: 100%;
    }
    .media-card:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    .media-info {
        padding: 10px;
        font-size: 12px;
    }
    .media-name {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-weight: bold;
    }
    .media-meta {
        color: #666;
        font-size: 11px;
    }
    .file-icon {
        width: 100%;
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f5f5f5;
        border-radius: 4px;
    }
    .file-icon i {
        font-size: 2.5rem;
        color: #999;
    }
    .drop-zone {
        padding: 20px !important;
    }
    .drop-zone i {
        font-size: 32px !important;
        margin-bottom: 8px !important;
    }
    .drop-zone p {
        font-size: 14px !important;
        margin-bottom: 8px !important;
    }
    .drop-zone .btn {
        font-size: 14px;
        padding: 6px 12px;
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><?php echo e(__('menu.media_library')); ?></h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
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

                    <!-- Tab Navigation (sayfa yenilenmeden geçiş) -->
                    <ul class="nav nav-tabs" role="tablist" id="media-library-tabs">
                        <li class="nav-item">
                            <a class="nav-link <?php echo e($activeTab == 'post-media' ? 'active' : ''); ?>" 
                               data-toggle="tab" href="#post-media-tab" role="tab" data-tab-name="post-media">
                                <?php echo e(__('menu.post_media')); ?>

                                <span class="badge badge-primary"><?php echo e($postMedia->total()); ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo e($activeTab == 'product-media' ? 'active' : ''); ?>" 
                               data-toggle="tab" href="#product-media-tab" role="tab" data-tab-name="product-media">
                                <?php echo e(__('menu.product_media')); ?>

                                <span class="badge badge-primary"><?php echo e($productMedia->total()); ?></span>
                            </a>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content mt-3">
                        <!-- Post Media Tab -->
                        <div class="tab-pane <?php echo e($activeTab == 'post-media' ? 'active show' : ''); ?>" id="post-media-tab">
                            <!-- Upload Area -->
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div id="drop-zone-post" class="drop-zone" style="border: 2px dashed #ccc; border-radius: 8px; text-align: center; background-color: #f9f9f9; cursor: pointer; transition: all 0.3s;">
                                        <i class="bi bi-cloud-upload" style="color: #6c757d;"></i>
                                        <p class="mb-1" style="color: #6c757d;">
                                            <strong><?php echo e(__('menu.drag_drop_images')); ?></strong>
                                        </p>
                                        <p class="mb-2" style="color: #999;">
                                            <?php echo e(__('menu.or')); ?>

                                        </p>
                                        <input type="file" id="upload_images_post" style="display: none;" name="images[]" class="d-none" accept="image/*" multiple>
                                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('upload_images_post').click()">
                                            <i class="bi bi-folder2-open"></i> <?php echo e(__('menu.select_file')); ?>

                                        </button>
                                    </div>
                                    <div id="file-list-post" class="mt-3" style="display: none;">
                                        <h6><?php echo e(__('menu.selected_files')); ?></h6>
                                        <div id="file-preview-container-post" class="row mb-3"></div>
                                        <button type="button" id="upload-all-btn-post" class="btn btn-success mt-3" style="display: none;">
                                            <span class="glyphicon glyphicon-upload"></span> <?php echo e(__('menu.upload_all')); ?>

                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mb-3">
                                
                                <div>
                                    <span class="text-muted"><?php echo e(__('menu.total')); ?>: <?php echo e($postMedia->total()); ?> <?php echo e(__('menu.items')); ?></span>
                                </div>
                            </div>

                            <?php if($postMedia->count() > 0): ?>
                                <div class="row" id="post-media-grid">
                                    <?php $__currentLoopData = $postMedia; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $media): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="col-md-3 col-sm-4 col-6 mb-3" data-media-id="<?php echo e($media->id); ?>">
                                            <div class="card media-card" data-type="post" data-id="<?php echo e($media->id); ?>">
                                                <div class="card-body p-2 position-relative">
                                                    <?php
                                                        $imageServer = $imageServer ?? '';
                                                        $thumbUrl = $imageServer ? $imageServer . '/get-files/' . $media->id : (asset($media->path ?? ''));
                                                        $originalUrl = $imageServer ? $imageServer . '/get-files/' . $media->id . '?original=1' : (asset($media->path ?? ''));
                                                        $extension = $media->path ? strtolower(pathinfo($media->path, PATHINFO_EXTENSION)) : '';
                                                        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
                                                    ?>
                                                    <?php if($media->path && in_array($extension, $imageExtensions)): ?>
                                                        <img src="<?php echo e($thumbUrl); ?>" 
                                                             alt="<?php echo e($media->name); ?>" 
                                                             class="media-thumbnail"
                                                             onclick="previewImage('<?php echo e($originalUrl); ?>', '<?php echo e($media->name); ?>')"
                                                             data-image-id="<?php echo e($media->id); ?>"
                                                             data-thumb-url="<?php echo e($thumbUrl); ?>"
                                                             data-original-url="<?php echo e($originalUrl); ?>"
                                                             data-retry-count="0"
                                                             onerror="handleImageError(this)">
                                                    <?php else: ?>
                                                        <div class="file-icon">
                                                            <i class="icon-file-text"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="media-info">
                                                        <div class="media-name" title="<?php echo e($media->name); ?>">
                                                            <?php echo e($media->name); ?>

                                                        </div>
                                                        <div class="media-meta">
                                                            <?php if($media->mime_type): ?>
                                                                <?php echo e($media->mime_type); ?>

                                                            <?php endif; ?>
                                                            <?php if($media->size): ?>
                                                                | <?php echo e(number_format($media->size / 1024, 2)); ?> KB
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="media-meta mt-1">
                                                            <?php echo e($media->created_at->format('d.m.Y H:i')); ?>

                                                        </div>
                                                    </div>
                                                    <div class="text-center mt-2">
                                                        <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('menu.delete')); ?>" onclick="deleteMedia(<?php echo e($media->id); ?>, 'post')">
                                                            <i class="icon-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                                <?php if($postMedia->hasPages()): ?>
                                    <?php echo e($postMedia->appends(['tab' => 'post-media'])->links('pagination::page-numbers-bootstrap')); ?>

                                <?php endif; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <?php echo e(__('menu.no_post_media')); ?>

                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Product Media Tab -->
                        <div class="tab-pane <?php echo e($activeTab == 'product-media' ? 'active show' : ''); ?>" id="product-media-tab">
                            <!-- Upload Area -->
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div id="drop-zone-product" class="drop-zone" style="border: 2px dashed #ccc; border-radius: 8px; text-align: center; background-color: #f9f9f9; cursor: pointer; transition: all 0.3s;">
                                        <i class="bi bi-cloud-upload" style="color: #6c757d;"></i>
                                        <p class="mb-1" style="color: #6c757d;">
                                            <strong><?php echo e(__('menu.drag_drop_images')); ?></strong>
                                        </p>
                                        <p class="mb-2" style="color: #999;">
                                            <?php echo e(__('menu.or')); ?>

                                        </p>
                                        <input type="file" id="upload_images_product" style="display: none;" name="images[]" class="d-none" accept="image/*" multiple>
                                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('upload_images_product').click()">
                                            <i class="bi bi-folder2-open"></i> <?php echo e(__('menu.select_file')); ?>

                                        </button>
                                        <p class="mt-2 mb-0" style="font-size: 11px; color: #999;">
                                            <?php echo e(__('menu.select_multiple_images')); ?>

                                        </p>
                                    </div>
                                    <div id="file-list-product" class="mt-3" style="display: none;">
                                        <h6><?php echo e(__('menu.selected_files')); ?></h6>
                                        <div id="file-preview-container-product" class="row mb-3"></div>
                                        <button type="button" id="upload-all-btn-product" class="btn btn-success mt-3" style="display: none;">
                                            <span class="glyphicon glyphicon-upload"></span> <?php echo e(__('menu.upload_all')); ?>

                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mb-3">
                                <div>
                                    <span class="text-muted"><?php echo e(__('menu.total')); ?>: <?php echo e($productMedia->total()); ?> <?php echo e(__('menu.items')); ?></span>
                                </div>
                            </div>

                            <?php if($productMedia->count() > 0): ?>
                                <div class="row" id="product-media-grid">
                                    <?php $__currentLoopData = $productMedia; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $media): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <div class="col-md-3 col-sm-4 col-6 mb-3" data-media-id="<?php echo e($media->id); ?>">
                                            <div class="card media-card" data-type="product" data-id="<?php echo e($media->id); ?>">
                                                <div class="card-body p-2 position-relative">
                                                    <?php
                                                        // Product media: IMAGE_SERVER varsa oradan, yoksa yerel media-library.product-media.show
                                                        $imageServerProduct = $imageServer ?? '';
                                                        $productMediaThumbUrl = $imageServerProduct ? $imageServerProduct . '/api/get-product-file/' . $media->id : route('media-library.product-media.show', $media->id);
                                                        $productMediaOriginalUrl = $imageServerProduct ? $imageServerProduct . '/api/get-product-file/' . $media->id . '?original=1' : route('media-library.product-media.show', $media->id);
                                                        $extension = $media->path ? strtolower(pathinfo($media->path, PATHINFO_EXTENSION)) : '';
                                                        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
                                                    ?>
                                                    <?php if($media->path && in_array($extension, $imageExtensions)): ?>
                                                        <img src="<?php echo e($productMediaThumbUrl); ?>" 
                                                             alt="<?php echo e($media->name); ?>" 
                                                             class="media-thumbnail"
                                                             onclick="previewImage('<?php echo e($productMediaOriginalUrl); ?>', '<?php echo e($media->name); ?>')"
                                                             data-image-id="<?php echo e($media->id); ?>"
                                                             data-thumb-url="<?php echo e($productMediaThumbUrl); ?>"
                                                             data-original-url="<?php echo e($productMediaOriginalUrl); ?>"
                                                             data-retry-count="0"
                                                             onerror="handleImageError(this)">
                                                    <?php else: ?>
                                                        <div class="file-icon">
                                                            <i class="icon-file-text"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="media-info">
                                                        <div class="media-name" title="<?php echo e($media->name); ?>">
                                                            <?php echo e($media->name); ?>

                                                        </div>
                                                        <div class="media-meta">
                                                            <?php if($media->mime_type): ?>
                                                                <?php echo e($media->mime_type); ?>

                                                            <?php endif; ?>
                                                            <?php if($media->size): ?>
                                                                | <?php echo e(number_format($media->size / 1024, 2)); ?> KB
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="media-meta mt-1">
                                                            <?php echo e($media->created_at->format('d.m.Y H:i')); ?>

                                                        </div>
                                                    </div>
                                                    <div class="text-center mt-2">
                                                        <button type="button" class="btn btn-sm btn-danger" title="<?php echo e(__('menu.delete')); ?>" onclick="deleteMedia(<?php echo e($media->id); ?>, 'product')">
                                                            <i class="icon-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                                <?php if($productMedia->hasPages()): ?>
                                    <?php echo e($productMedia->appends(['tab' => 'product-media'])->links('pagination::page-numbers-bootstrap')); ?>

                                <?php endif; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <?php echo e(__('menu.no_product_media')); ?>

                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Preview Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imagePreviewTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center position-relative">
                <button type="button" class="btn btn-link position-absolute" style="left: 10px; top: 50%; transform: translateY(-50%); z-index: 10; color: #333;" id="prevImageBtn" onclick="navigateImage(-1)" title="<?php echo e(__('menu.previous')); ?>">
                    <i class="icon-arrow-left" style="font-size: 24px;"></i>
                </button>
                <img id="previewImageSrc" src="" alt="" style="max-width: 100%; max-height: 70vh;">
                <button type="button" class="btn btn-link position-absolute" style="right: 10px; top: 50%; transform: translateY(-50%); z-index: 10; color: #333;" id="nextImageBtn" onclick="navigateImage(1)" title="<?php echo e(__('menu.next')); ?>">
                    <i class="icon-arrow-right" style="font-size: 24px;"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
<script>
    var currentImageIndex = -1;
    var allImages = [];

    // Tab geçişinde sayfa yenilenmeden URL güncelle
    $(document).ready(function() {
        $('#media-library-tabs a[data-toggle="tab"]').on('shown.bs.tab', function() {
            var tabName = $(this).data('tab-name');
            var newUrl = '<?php echo e(route("media-library")); ?>?tab=' + tabName;
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', newUrl);
            }
        });
    });

    function previewImage(src, name) {
        // Tüm resimleri topla
        allImages = [];
        $('.media-thumbnail').each(function() {
            allImages.push({
                src: $(this).attr('data-original-url') || $(this).attr('src'),
                name: $(this).attr('alt') || 'Image'
            });
        });

        // Mevcut resmin index'ini bul
        currentImageIndex = allImages.findIndex(img => img.src === src);
        if (currentImageIndex === -1) {
            currentImageIndex = 0;
        }

        updatePreviewImage();
        $('#imagePreviewModal').modal('show');
    }

    function updatePreviewImage() {
        if (currentImageIndex >= 0 && currentImageIndex < allImages.length) {
            var img = allImages[currentImageIndex];
            $('#imagePreviewTitle').text(img.name);
            $('#previewImageSrc').attr('src', img.src).attr('alt', img.name);
            
            // Prev/Next butonlarını göster/gizle
            $('#prevImageBtn').toggle(currentImageIndex > 0);
            $('#nextImageBtn').toggle(currentImageIndex < allImages.length - 1);
        }
    }

    function navigateImage(direction) {
        currentImageIndex += direction;
        if (currentImageIndex < 0) currentImageIndex = 0;
        if (currentImageIndex >= allImages.length) currentImageIndex = allImages.length - 1;
        updatePreviewImage();
    }

    function deleteMedia(id, type) {
        const confirmTitle = type === 'product' ? '<?php echo e(__('menu.product_image_delete_confirm')); ?>' : '<?php echo e(__('menu.post_media_delete_confirm')); ?>';
        Swal.fire({
            title: confirmTitle,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('menu.yes')); ?>',
            cancelButtonText: '<?php echo e(__('menu.no')); ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '<?php echo e(route("media-library.delete", ":id")); ?>'.replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '<?php echo e(csrf_token()); ?>',
                        type: type
                    },
                    success: function(response) {
                        if (response.status === 'successfull') {
                            Swal.fire({
                                icon: 'success',
                                title: '<?php echo e(__('menu.media_deleted')); ?>',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: '<?php echo e(__('menu.error')); ?>',
                                text: response.message || '<?php echo e(__('menu.media_delete_error')); ?>'
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = '<?php echo e(__('menu.media_delete_error')); ?>';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: '<?php echo e(__('menu.error')); ?>',
                            text: errorMessage
                        });
                    }
                });
            }
        });
    }

    // Resim yükleme hatası handler
    function handleImageError(img) {
        img.onerror = null;
        var retryCount = parseInt(img.getAttribute('data-retry-count') || '0');
        
        if (retryCount >= 2) {
            img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
            return;
        }
        
        retryCount++;
        img.setAttribute('data-retry-count', retryCount);
        
        var originalUrl = img.getAttribute('data-original-url');
        if (originalUrl && retryCount === 1) {
            img.onerror = function() {
                img.onerror = null;
                img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
            };
            img.src = originalUrl;
        } else {
            img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E';
        }
    }

    // Upload functionality for Post Media
    var selectedFilesPost = [];
    var dropZonePost = $('#drop-zone-post');
    var fileInputPost = $('#upload_images_post');
    var fileListPost = $('#file-list-post');
    var uploadAllBtnPost = $('#upload-all-btn-post');

    // Drag & Drop event handlers for Post Media
    dropZonePost.on('dragover', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#007bff',
            'background-color': '#e7f3ff'
        });
    });

    dropZonePost.on('dragleave', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#ccc',
            'background-color': '#f9f9f9'
        });
    });

    dropZonePost.on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#ccc',
            'background-color': '#f9f9f9'
        });
        var files = e.originalEvent.dataTransfer.files;
        handleFilesPost(files);
    });

    dropZonePost.on('click', function(e) {
        if (!$(e.target).is('button') && !$(e.target).closest('button').length) {
            fileInputPost.click();
        }
    });

    fileInputPost.on('change', function(e) {
        handleFilesPost(this.files);
    });

    function handleFilesPost(files) {
        selectedFilesPost = [];
        $('#file-preview-container-post').empty();
        
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (file.type.startsWith('image/')) {
                selectedFilesPost.push(file);
                
                var reader = new FileReader();
                reader.onload = (function(fileIndex) {
                    return function(e) {
                        var previewCol = $('<div class="col-md-2 col-sm-3 col-4 mb-2" id="preview-post-' + fileIndex + '">' +
                            '<div class="card">' +
                            '<div class="card-body text-center p-1">' +
                            '<img src="' + e.target.result + '" alt="Preview" style="max-width: 100%; max-height: 80px; border-radius: 4px;">' +
                            '<button type="button" class="btn btn-xs btn-danger mt-1" onclick="removeFilePost(' + fileIndex + ')">' +
                            '<span class="glyphicon glyphicon-remove"></span> <?php echo e(__('menu.remove')); ?>' +
                            '</button>' +
                            '</div>' +
                            '</div>' +
                            '</div>');
                        $('#file-preview-container-post').append(previewCol);
                    };
                })(selectedFilesPost.length - 1);
                reader.readAsDataURL(file);
            }
        }
        
        if (selectedFilesPost.length > 0) {
            fileListPost.show();
            uploadAllBtnPost.show();
        } else {
            fileListPost.hide();
            uploadAllBtnPost.hide();
        }
    }

    window.removeFilePost = function(index) {
        $('#preview-post-' + index).remove();
        selectedFilesPost.splice(index, 1);
        updateIndicesPost();
        
        if (selectedFilesPost.length === 0) {
            fileListPost.hide();
            uploadAllBtnPost.hide();
        }
    };

    function updateIndicesPost() {
        $('#file-preview-container-post > div').each(function(index) {
            $(this).attr('id', 'preview-post-' + index);
            $(this).find('button').attr('onclick', 'removeFilePost(' + index + ')');
        });
    }

    uploadAllBtnPost.on('click', function() {
        if (selectedFilesPost.length === 0) return;
        
        var uploadBtn = $(this);
        var totalFiles = selectedFilesPost.length;
        var originalHtml = uploadBtn.html();
        uploadBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> <?php echo e(__('menu.uploading')); ?>');
        
        var formData = new FormData();
        for (var i = 0; i < selectedFilesPost.length; i++) {
            formData.append('images[]', selectedFilesPost[i], selectedFilesPost[i].name);
        }
        formData.append('type', 'post');
        formData.append('_token', '<?php echo e(csrf_token()); ?>');
        
        $.ajax({
            url: '<?php echo e(route("media-library.upload")); ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            cache: false,
            success: function(response) {
                uploadBtn.prop('disabled', false).html(originalHtml);
                if (response.success) {
                    selectedFilesPost = [];
                    fileListPost.hide();
                    uploadAllBtnPost.hide();
                    fileInputPost.val('');
                    Swal.fire({
                        icon: 'success',
                        title: '<?php echo e(__('menu.success')); ?>',
                        text: response.message || totalFiles + ' <?php echo e(__('menu.files_uploaded')); ?>',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('menu.error')); ?>',
                        text: response.error || '<?php echo e(__('menu.upload_error')); ?>'
                    });
                }
            },
            error: function(xhr) {
                uploadBtn.prop('disabled', false).html(originalHtml);
                var errorMsg = '<?php echo e(__('menu.upload_error')); ?>';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                }
                Swal.fire({
                    icon: 'error',
                    title: '<?php echo e(__('menu.error')); ?>',
                    text: errorMsg
                });
            }
        });
    });

    // Upload functionality for Product Media
    var selectedFilesProduct = [];
    var dropZoneProduct = $('#drop-zone-product');
    var fileInputProduct = $('#upload_images_product');
    var fileListProduct = $('#file-list-product');
    var uploadAllBtnProduct = $('#upload-all-btn-product');

    // Drag & Drop event handlers for Product Media
    dropZoneProduct.on('dragover', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#007bff',
            'background-color': '#e7f3ff'
        });
    });

    dropZoneProduct.on('dragleave', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#ccc',
            'background-color': '#f9f9f9'
        });
    });

    dropZoneProduct.on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).css({
            'border-color': '#ccc',
            'background-color': '#f9f9f9'
        });
        var files = e.originalEvent.dataTransfer.files;
        handleFilesProduct(files);
    });

    dropZoneProduct.on('click', function(e) {
        if (!$(e.target).is('button') && !$(e.target).closest('button').length) {
            fileInputProduct.click();
        }
    });

    fileInputProduct.on('change', function(e) {
        handleFilesProduct(this.files);
    });

    function handleFilesProduct(files) {
        selectedFilesProduct = [];
        $('#file-preview-container-product').empty();
        
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (file.type.startsWith('image/')) {
                selectedFilesProduct.push(file);
                
                var reader = new FileReader();
                reader.onload = (function(fileIndex) {
                    return function(e) {
                        var previewCol = $('<div class="col-md-2 col-sm-3 col-4 mb-2" id="preview-product-' + fileIndex + '">' +
                            '<div class="card">' +
                            '<div class="card-body text-center p-1">' +
                            '<img src="' + e.target.result + '" alt="Preview" style="max-width: 100%; max-height: 80px; border-radius: 4px;">' +
                            '<button type="button" class="btn btn-xs btn-danger mt-1" onclick="removeFileProduct(' + fileIndex + ')">' +
                            '<span class="glyphicon glyphicon-remove"></span> <?php echo e(__('menu.remove')); ?>' +
                            '</button>' +
                            '</div>' +
                            '</div>' +
                            '</div>');
                        $('#file-preview-container-product').append(previewCol);
                    };
                })(selectedFilesProduct.length - 1);
                reader.readAsDataURL(file);
            }
        }
        
        if (selectedFilesProduct.length > 0) {
            fileListProduct.show();
            uploadAllBtnProduct.show();
        } else {
            fileListProduct.hide();
            uploadAllBtnProduct.hide();
        }
    }

    window.removeFileProduct = function(index) {
        $('#preview-product-' + index).remove();
        selectedFilesProduct.splice(index, 1);
        updateIndicesProduct();
        
        if (selectedFilesProduct.length === 0) {
            fileListProduct.hide();
            uploadAllBtnProduct.hide();
        }
    };

    function updateIndicesProduct() {
        $('#file-preview-container-product > div').each(function(index) {
            $(this).attr('id', 'preview-product-' + index);
            $(this).find('button').attr('onclick', 'removeFileProduct(' + index + ')');
        });
    }

    uploadAllBtnProduct.on('click', function() {
        if (selectedFilesProduct.length === 0) return;
        
        var uploadBtn = $(this);
        var totalFiles = selectedFilesProduct.length;
        var originalHtml = uploadBtn.html();
        uploadBtn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> <?php echo e(__('menu.uploading')); ?>');
        
        var formData = new FormData();
        for (var i = 0; i < selectedFilesProduct.length; i++) {
            formData.append('images[]', selectedFilesProduct[i], selectedFilesProduct[i].name);
        }
        formData.append('type', 'product');
        formData.append('_token', '<?php echo e(csrf_token()); ?>');
        
        $.ajax({
            url: '<?php echo e(route("media-library.upload")); ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            cache: false,
            success: function(response) {
                uploadBtn.prop('disabled', false).html(originalHtml);
                if (response.success) {
                    selectedFilesProduct = [];
                    fileListProduct.hide();
                    uploadAllBtnProduct.hide();
                    fileInputProduct.val('');
                    Swal.fire({
                        icon: 'success',
                        title: '<?php echo e(__('menu.success')); ?>',
                        text: response.message || totalFiles + ' <?php echo e(__('menu.files_uploaded')); ?>',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '<?php echo e(__('menu.error')); ?>',
                        text: response.error || '<?php echo e(__('menu.upload_error')); ?>'
                    });
                }
            },
            error: function(xhr) {
                uploadBtn.prop('disabled', false).html(originalHtml);
                var errorMsg = '<?php echo e(__('menu.upload_error')); ?>';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMsg = xhr.responseJSON.error;
                }
                Swal.fire({
                    icon: 'error',
                    title: '<?php echo e(__('menu.error')); ?>',
                    text: errorMsg
                });
            }
        });
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/media_library/index.blade.php ENDPATH**/ ?>