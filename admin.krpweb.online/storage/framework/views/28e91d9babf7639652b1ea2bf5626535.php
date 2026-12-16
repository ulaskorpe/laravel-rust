<?php
    $currentLocale = isset($locale) ? $locale : Session::get('admin_locale', 'tr');
    app()->setLocale($currentLocale);
    \Illuminate\Support\Facades\App::setLocale($currentLocale);
?>
<!DOCTYPE html>
<html lang="<?php echo e($currentLocale); ?>" data-textdirection="LTR" class="loading">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Robust admin is super flexible, powerful, clean &amp; modern responsive bootstrap 4 admin template with unlimited possibilities.">
    <meta name="keywords" content="admin template, robust admin template, dashboard template, flat admin template, responsive admin template, web app">
    <meta name="author" content="PIXINVENT">
    <title><?php echo e(__('admin.page_title')); ?></title>


    <link rel="apple-touch-icon" sizes="60x60" href="<?php echo e(url('/robust-assets/ico/apple-icon-60.png')); ?>">
    <link rel="apple-touch-icon" sizes="76x76" href="<?php echo e(url('/robust-assets/ico/apple-icon-76.png')); ?>">
    <link rel="apple-touch-icon" sizes="120x120" href="<?php echo e(url('/robust-assets/ico/apple-icon-120.png')); ?>">
    <link rel="apple-touch-icon" sizes="152x152" href="<?php echo e(url('/robust-assets/ico/apple-icon-152.png')); ?>">

    <link rel="shortcut icon" type="image/x-icon" href="<?php echo e(url('/robust-assets/ico/favicon.ico')); ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo e(url('/robust-assets/ico/favicon-32.png')); ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-touch-fullscreen" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <!-- BEGIN VENDOR CSS-->
    <!-- build:css robust-assets/css/vendors.min.css-->
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/bootstrap.css')); ?>">
    <!-- /build-->
    <!-- BEGIN VENDOR CSS-->
    <!-- BEGIN Font icons-->
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/fonts/icomoon.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/fonts/flag-icon-css/css/flag-icon.min.css')); ?>">
    <!-- END Font icons-->
    <!-- BEGIN Plugins CSS-->
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/plugins/sliders/slick/slick.css')); ?>">
    <!-- END Plugins CSS-->

    <!-- BEGIN Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/plugins/forms/icheck/icheck.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/plugins/forms/icheck/custom.css')); ?>">
    <!-- END Vendor CSS-->
    <!-- BEGIN ROBUST CSS-->
    <!-- build:css robust-assets/css/app.min.css-->
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/bootstrap-robust.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/components.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/colors.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(url('/assets/css/style.css')); ?>">

    <!-- END Custom CSS-->
  </head>
  <body data-open="click" data-menu="vertical-menu" data-col="1-column" class="vertical-layout vertical-menu 1-column  blank-page blank-page">
    <!-- START PRELOADER-->

    <div id="preloader-wrapper">
      <div id="loader">
        <div class="line-scale-pulse-out-rapid loader-white">
          <div></div>
          <div></div>
          <div></div>
          <div></div>
          <div></div>
        </div>
      </div>
      <div class="loader-section section-top bg-cyan"></div>
      <div class="loader-section section-bottom bg-cyan"></div>
    </div>

    <!-- END PRELOADER-->
    <!-- ////////////////////////////////////////////////////////////////////////////-->
    <div class="robust-content content container-fluid">
      <div class="content-wrapper">
        <div class="content-header row">
          <div class="col-12 text-right" style="padding: 15px; position: absolute; top: 0; right: 0; z-index: 1000;">
            <div class="dropdown" style="display: inline-block;">
              <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="language-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="min-width: 120px;">
                <span id="selected-flag">
                  <?php if(Session::get('admin_locale', 'tr') == 'tr'): ?>
                    <span class="flag-icon flag-icon-tr" style="margin-right: 5px;"></span> <?php echo e(__('admin.locale_tr')); ?>

                  <?php else: ?>
                    <span class="flag-icon flag-icon-gb" style="margin-right: 5px;"></span> <?php echo e(__('admin.locale_en')); ?>

                  <?php endif; ?>
                </span>
              </button>
              <div class="dropdown-menu dropdown-menu-right" aria-labelledby="language-dropdown">
                <a class="dropdown-item language-option <?php echo e(Session::get('admin_locale', 'tr') == 'tr' ? 'active' : ''); ?>" href="#" data-locale="tr">
                  <span class="flag-icon flag-icon-tr" style="margin-right: 8px;"></span> <?php echo e(__('admin.locale_tr')); ?>

                </a>
                <a class="dropdown-item language-option <?php echo e(Session::get('admin_locale', 'tr') == 'en' ? 'active' : ''); ?>" href="#" data-locale="en">
                  <span class="flag-icon flag-icon-gb" style="margin-right: 8px;"></span> <?php echo e(__('admin.locale_en')); ?>

                </a>
              </div>
            </div>
          </div>
        </div>
        <div class="content-body"><section class="flexbox-container">
    <div class="col-md-4 offset-md-4 col-xs-10 offset-xs-1  box-shadow-2 p-0 bg-gray">
        <div class="card border-grey border-lighten-3 m-0">
            <div class="card-header no-border" style="background-color:rgb(13, 36, 105)">
                <div class="card-title text-xs-center">
                    <div class="p-1"><img src="<?php echo e(url('/images/krp666.png')); ?>" alt="branding logo">

                    <h1 style="color: white;"><?php echo e(__('admin.admin_panel')); ?></h1>
                    </div>
                </div>
                <h6 class="card-subtitle line-on-side text-muted text-xs-center font-small-3 pt-2"><span><?php echo e(__('admin.krpweb')); ?></span></h6>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">


                    <form class="form-horizontal form-simple" id="login-form"
                     name="login-form" action="<?php echo e(route('admin-login-post')); ?>" onsubmit="return false"
                    method="post" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="_token" id="_token" value="<?php echo e(csrf_token()); ?>">


                        <fieldset class="form-group has-feedback has-icon-left mb-0">
                            <input type="text" class="form-control form-control-lg input-lg" id="admin_code"
                            name="admin_code" placeholder="<?php echo e(__('admin.admin_code')); ?>"    >
                            <div class="form-control-position">
                                <i class="icon-head"></i>
                            </div>
                        </fieldset>
                        <fieldset class="form-group has-feedback has-icon-left">
                            <input type="password" class="form-control form-control-lg input-lg" id="password" name="password" value="" placeholder="<?php echo e(__('admin.enter_password')); ?>"  >
                            <div class="form-control-position">
                                <i class="icon-key3"></i>
                            </div>
                        </fieldset>
                        <fieldset class="form-group">
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-lg input-lg" id="captcha" name="captcha" placeholder="<?php echo e(__('admin.captcha_code')); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center justify-content-center" style="gap: 10px;">
                                        <?php if(isset($captcha_image)): ?>
                                            <img id="captcha-image" src="<?php echo e(route('captcha-image', $captcha_image)); ?>" alt="<?php echo e(__('admin.captcha_code')); ?>" style="max-height: 50px; cursor: pointer;" onclick="refreshCaptcha()" title="<?php echo e(__('admin.captcha_code')); ?>">
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshCaptcha()" title="<?php echo e(__('admin.refresh_captcha_btn')); ?>">
                                                <i class="icon-refresh"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset class="form-group row">
                            <div class="col-md-6 col-xs-12 text-xs-center text-md-left">
                                <fieldset>
                                    <input type="checkbox" id="remember-me" class="chk-remember" name="remember_me">
                                    <label for="remember-me"> <?php echo e(__('admin.remember_me')); ?></label>
                                </fieldset>
                            </div>
                            <div class="col-md-6 col-xs-12 text-xs-center text-md-right"><a href="#" class="card-link"><?php echo e(__('admin.forgot_password')); ?></a></div>
                        </fieldset>
                        <button type="button" id="login-submit-btn"
                        onclick="submitLoginForm()"
                        class="btn btn-primary btn-lg btn-block"><i class="icon-unlock2"></i> <?php echo e(__('admin.login')); ?></button>
                    </form>
                </div>
            </div>
            <div class="card-footer">
                <div class="">
                    <!--
                    <p class="float-sm-left text-xs-center m-0"><a href="recover-password.html" class="card-link">Recover password</a></p>
                    <p class="float-sm-right text-xs-center m-0">New to Robust? <a href="register-simple.html" class="card-link">Sign Up</a></p>
                    -->
                </div>
            </div>
        </div>
    </div>
</section>

        </div>
      </div>
    </div>
    <!-- ////////////////////////////////////////////////////////////////////////////-->

    <!-- BEGIN VENDOR JS-->
    <!-- build:js robust-assets/js/vendors.min.js-->
    <script src="<?php echo e(url('/robust-assets/js/core/libraries/jquery.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/assets/js/saveV3.js')); ?> " type="text/javascript"></script>
    <script src="<?php echo e(url('/assets/js/form-button-loader.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/tether.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/core/libraries/bootstrap.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/perfect-scrollbar.jquery.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/unison.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/blockUI.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/jquery.matchHeight-min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/jquery-sliding-menu.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/sliders/slick/slick.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/ui/screenfull.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/forms/icheck/icheck.min.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/plugins/forms/validation/jqBootstrapValidation.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/core/robust-menu.js')); ?>" type="text/javascript"></script>
    <script src="<?php echo e(url('/robust-assets/js/core/robust.js')); ?>" type="text/javascript"></script>




    <script>

        // Giriş butonunun orijinal HTML'i sayfa yüklendiğinde saklanır; reset için kullanılır
        var loginButtonOriginalHtml = (function() {
            var el = document.getElementById('login-submit-btn');
            return el ? el.innerHTML : '<i class="icon-unlock2"></i> <?php echo e(__('admin.login')); ?>';
        })();

        function setLoginButtonLoading() {
            var $btn = $('#login-submit-btn');
            if ($btn.length === 0) return;
            $btn.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> <?php echo e(__('admin.logging_in')); ?>');
        }

        function resetLoginButton() {
            var $btn = $('#login-submit-btn');
            if ($btn.length === 0) return;
            $btn.html(loginButtonOriginalHtml).prop('disabled', false);
        }

        /**
         * Login formunu readme/saveV3 kurallarına göre gönderir:
         * - Zorunlu alanlar Swal ile kontrol edilir
         * - Gönderimde buton disabled + spinner
         * - Backend JSON döner; error ise error.message, değilse success; mesaj sonrası buton normale döner
         */
        function submitLoginForm() {
            var adminCode = $('#admin_code').val();
            var password = $('#password').val();
            var captcha = $('#captcha').val();

            if (!adminCode || !adminCode.trim()) {
                $('#admin_code').focus();
                Swal.fire({ icon: 'error', text: '<?php echo e(__('admin.enter_admin_code')); ?>' });
                return;
            }
            if (!password || !password.trim()) {
                $('#password').focus();
                Swal.fire({ icon: 'error', text: '<?php echo e(__('admin.enter_password')); ?>' });
                return;
            }
            if (!captcha || !captcha.trim()) {
                $('#captcha').focus();
                Swal.fire({ icon: 'error', text: '<?php echo e(__('admin.enter_captcha')); ?>' });
                return;
            }

            setLoginButtonLoading();

            var formData = new FormData(document.getElementById('login-form'));
            $.ajax({
                url: '<?php echo e(route('admin-login-post')); ?>',
                type: 'POST',
                data: formData,
                cache: false,
                contentType: false,
                processData: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(data) {
                    if (data && data.status === 'error') {
                        refreshCaptcha();
                        Swal.fire({
                            title: '<?php echo e(__('admin.error_title')); ?>',
                            text: data.message || '<?php echo e(__('admin.error_generic')); ?>',
                            icon: 'error',
                            confirmButtonText: '<?php echo e(__('admin.confirm_ok')); ?>'
                        }).then(function() {
                            resetLoginButton();
                        });
                        return;
                    }
                    Swal.fire({
                        title: '<?php echo e(__('admin.success')); ?>',
                        text: (data && data.message) ? data.message : '<?php echo e(__('admin.login_success')); ?>',
                        icon: 'success',
                        confirmButtonText: '<?php echo e(__('admin.ok')); ?>'
                    }).then(function() {
                        resetLoginButton();
                        window.location.href = '/';
                    });
                },
                error: function(xhr) {
                    refreshCaptcha();
                    var errorMessage = '<?php echo e(__('admin.error_generic')); ?>';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        var msg = '';
                        $.each(xhr.responseJSON.errors, function(key, val) {
                            msg += (Array.isArray(val) ? val.join(', ') : val) + '\n';
                        });
                        errorMessage = msg.trim() || '<?php echo e(__('admin.validation_error')); ?>';
                    } else if (xhr.status === 500) {
                        errorMessage = '<?php echo e(__('admin.server_error')); ?>';
                    }
                    Swal.fire({
                        title: '<?php echo e(__('admin.error_title')); ?>',
                        text: errorMessage,
                        icon: 'error',
                        confirmButtonText: '<?php echo e(__('admin.confirm_ok')); ?>'
                    }).then(function() {
                        resetLoginButton();
                    });
                }
            });
        }

        function refreshCaptcha() {
            $.ajax({
                url: '<?php echo e(route('refresh-captcha')); ?>',
                type: 'GET',
                success: function(response) {
                    if(response.success) {
                        $('#captcha-image').attr('src', response.image_url + '?t=' + Math.random());
                        $('#captcha').val(''); // Input'u temizle
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        text: '<?php echo e(__('admin.refresh_captcha_error')); ?>'
                    });
                }
            });
        }

        // Dil seçimi
        $('.language-option').on('click', function(e) {
            e.preventDefault();
            var selectedLocale = $(this).data('locale');
            var flagIcon = selectedLocale === 'tr' ? 'flag-icon-tr' : 'flag-icon-gb';
            var languageText = selectedLocale === 'tr' ? '<?php echo e(__('admin.locale_tr')); ?>' : '<?php echo e(__('admin.locale_en')); ?>';
            $('#selected-flag').html('<span class="flag-icon ' + flagIcon + '"></span> ' + languageText);
            $('.language-option').removeClass('active');
            $(this).addClass('active');
            var url = '<?php echo e(route('admin-change-language', 'tr')); ?>'.replace('tr', selectedLocale);
            window.location.href = url;
        });
    
    </script>
    <!-- END PAGE LEVEL JS-->
  </body>
</html>
<?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/login.blade.php ENDPATH**/ ?>