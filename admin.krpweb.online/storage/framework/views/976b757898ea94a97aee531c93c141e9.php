<?php
    $currentLocale = Session::get('admin_locale', 'tr');
    app()->setLocale($currentLocale);
    \Illuminate\Support\Facades\App::setLocale($currentLocale);
?>
<!DOCTYPE html>
<html lang="<?php echo e($currentLocale); ?>" data-textdirection="LTR" class="loading">




  <?php echo $__env->make("admin_panel.partials.head", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
  <body data-open="click" data-menu="vertical-menu" data-col="2-columns" class="vertical-layout vertical-menu 2-columns  fixed-navbar">
    <!-- START PRELOADER-->
  <?php echo $__env->make("admin_panel.partials.loader", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
  <?php echo $__env->make("admin_panel.partials.nav", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->yieldContent("css"); ?>
    <!-- END PRELOADER-->


    <!-- ////////////////////////////////////////////////////////////////////////////-->


    <!-- main menu-->
    <?php echo $__env->make("admin_panel.partials.menu", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <!-- / main menu-->

    <div class="robust-content content container-fluid">
      <div class="content-wrapper">
        <div class="content-header row">

        </div>
        <div class="content-body" style="min-height: 1000px">
             <?php echo $__env->make('admin_panel.partials.demo_warning', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
             <?php echo $__env->yieldContent("content"); ?>

        </div>
      </div>
    </div>
    <!-- ////////////////////////////////////////////////////////////////////////////-->


    <footer class="footer footer-light">
      <p class="clearfix text-muted text-sm-center mb-0 px-2"><span class="float-md-left d-xs-block d-md-inline-block">Copyright  &copy; 2025 </p>
    </footer>

    <?php echo $__env->make("admin_panel.partials.scripts", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->yieldContent("scripts"); ?>
    <!-- END PAGE LEVEL JS-->
    
    <?php echo $__env->make("admin_panel.partials.modals", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <script>
        function logoutfx(){
            Swal.fire({
            title: '<?php echo e(__('menu.logout_confirm_title')); ?>',

            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('menu.logout_confirm_yes')); ?>',
            cancelButtonText: '<?php echo e(__('menu.logout_confirm_no')); ?>'
        }).then((result) => {
            // If confirmed
            if (result.isConfirmed) {
                    $('#logout-form').submit();
            }
        });
        }

        // Image Modal Fonksiyonları
        function openImageModal(mediaId) {
            console.log('openImageModal called with mediaId:', mediaId);
            
            // Modal body'ye resmi yükle (orijinal boyutta)
            const modalBody = document.getElementById('imageModalBody');
            if (!modalBody) {
                console.error('imageModalBody not found');
                return;
            }
            
            // IMAGE_SERVER - env'den al
            const imageServer = '<?php echo e(config("app.image_server") ?: env("IMAGE_SERVER")); ?>';
            const imageUrl = imageServer.replace(/\/$/, '') + '/get-files/' + mediaId + '?original=1';
            
            modalBody.innerHTML = '<div class="text-center"><img src="' + imageUrl + '" class="img-fluid" style="max-height: 80vh; max-width: 100%;" alt="Banner"></div>';
            
            // Modal'ı aç
            const modal = document.getElementById('imageModal');
            if (!modal) {
                console.error('imageModal not found');
                return;
            }
            
            // jQuery Bootstrap modal (Bootstrap 3/4) - önce bunu dene
            if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                console.log('Using jQuery Bootstrap modal');
                jQuery('#imageModal').modal('show');
            } 
            // Bootstrap 5 vanilla JS
            else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                console.log('Using Bootstrap 5 modal');
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
            } 
            // Manuel modal gösterimi (Bootstrap 3 için)
            else {
                console.log('Using manual modal');
                // Modal'ı göster
                modal.style.display = 'block';
                modal.style.zIndex = '1050';
                modal.classList.add('in');
                modal.setAttribute('aria-hidden', 'false');
                
                // Body'ye modal-open class'ı ekle
                document.body.classList.add('modal-open');
                document.body.style.overflow = 'hidden';
                document.body.style.paddingRight = '15px';
                
                // Backdrop oluştur (Bootstrap 3 için)
                let backdrop = document.getElementById('imageModalBackdrop');
                if (!backdrop) {
                    backdrop = document.createElement('div');
                    backdrop.className = 'modal-backdrop fade in';
                    backdrop.id = 'imageModalBackdrop';
                    backdrop.style.zIndex = '1040';
                    backdrop.style.position = 'fixed';
                    backdrop.style.top = '0';
                    backdrop.style.right = '0';
                    backdrop.style.bottom = '0';
                    backdrop.style.left = '0';
                    backdrop.style.backgroundColor = '#000';
                    backdrop.style.opacity = '0.5';
                    document.body.appendChild(backdrop);
                } else {
                    backdrop.classList.add('in');
                    backdrop.style.display = 'block';
                }
            }
        }
        
        function openPreviewImageModal(imgId) {
            console.log('openPreviewImageModal called with imgId:', imgId);
            
            // Önizleme resmini modal'da göster
            const previewImg = document.getElementById(imgId);
            if (!previewImg || !previewImg.src) {
                console.error('Preview image not found');
                return;
            }
            
            const modalBody = document.getElementById('imageModalBody');
            if (!modalBody) {
                console.error('imageModalBody not found');
                return;
            }
            
            modalBody.innerHTML = '<div class="text-center"><img src="' + previewImg.src + '" class="img-fluid" style="max-height: 80vh; max-width: 100%;" alt="Banner Önizleme"></div>';
            
            // Modal'ı aç
            const modal = document.getElementById('imageModal');
            if (!modal) {
                console.error('imageModal not found');
                return;
            }
            
            if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                jQuery('#imageModal').modal('show');
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const bsModal = new bootstrap.Modal(modal);
                bsModal.show();
            } else {
                // Manuel modal gösterimi (Bootstrap 3 için)
                modal.style.display = 'block';
                modal.style.zIndex = '1050';
                modal.classList.add('in');
                modal.setAttribute('aria-hidden', 'false');
                
                document.body.classList.add('modal-open');
                document.body.style.overflow = 'hidden';
                document.body.style.paddingRight = '15px';
                
                let backdrop = document.getElementById('imageModalBackdrop');
                if (!backdrop) {
                    backdrop = document.createElement('div');
                    backdrop.className = 'modal-backdrop fade in';
                    backdrop.id = 'imageModalBackdrop';
                    backdrop.style.zIndex = '1040';
                    backdrop.style.position = 'fixed';
                    backdrop.style.top = '0';
                    backdrop.style.right = '0';
                    backdrop.style.bottom = '0';
                    backdrop.style.left = '0';
                    backdrop.style.backgroundColor = '#000';
                    backdrop.style.opacity = '0.5';
                    document.body.appendChild(backdrop);
                } else {
                    backdrop.classList.add('in');
                    backdrop.style.display = 'block';
                }
            }
        }
        
        // Modal kapatma işlevi
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            if (!modal) return;
            
            if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                jQuery('#imageModal').modal('hide');
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const bsModal = bootstrap.Modal.getInstance(modal);
                if (bsModal) {
                    bsModal.hide();
                } else {
                    hideModalManually();
                }
            } else {
                hideModalManually();
            }
        }
        
        function hideModalManually() {
            const modal = document.getElementById('imageModal');
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('in', 'show');
                modal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
                
                const backdrop = document.getElementById('imageModalBackdrop');
                if (backdrop) {
                    backdrop.classList.remove('in');
                    backdrop.style.display = 'none';
                    backdrop.remove();
                }
            }
        }
        
        // Modal kapatma event listener'ları
        $(document).ready(function() {
            const modal = document.getElementById('imageModal');
            if (modal) {
                // Close butonuna tıklama
                const closeBtn = modal.querySelector('.close');
                if (closeBtn) {
                    closeBtn.addEventListener('click', closeImageModal);
                }
                
                // Footer'daki kapat butonuna tıklama
                const footerCloseBtn = modal.querySelector('.btn-secondary');
                if (footerCloseBtn) {
                    footerCloseBtn.addEventListener('click', closeImageModal);
                }
                
                // Backdrop'a tıklama (modal dışına tıklama)
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeImageModal();
                    }
                });
                
                // ESC tuşu ile kapatma
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && (modal.classList.contains('show') || modal.classList.contains('in'))) {
                        closeImageModal();
                    }
                });
            }
            
            // Dil değiştirme
            $(document).on('click', '.language-option', function(e) {
                e.preventDefault();
                var selectedLocale = $(this).data('locale');
                var flagIcon = selectedLocale === 'tr' ? 'flag-icon-tr' : 'flag-icon-gb';
                var languageText = selectedLocale === 'tr' ? 'Türkçe' : 'English';

                // Dropdown butonunu güncelle
                $('#selected-flag').html('<span class="flag-icon ' + flagIcon + '" style="margin-right: 5px;"></span> ' + languageText);

                // Active class'ı güncelle
                $('.language-option').removeClass('active');
                $(this).addClass('active');

                // Dil değiştir (sayfa yenileneceği için dropdown otomatik kapanacak)
                var url = '<?php echo e(route('admin-change-language', 'tr')); ?>'.replace('tr', selectedLocale);
                window.location.href = url;
            });
        });
        </script>
  </body>
</html>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/main_layout.blade.php ENDPATH**/ ?>