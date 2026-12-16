<?php $__env->startSection('content'); ?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body collapse in">
                <div class="card-block">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="personal-tab" data-toggle="tab" href="#personal" aria-controls="personal" role="tab" aria-selected="true">
                                <i class="icon-head"></i> <?php echo e(__('profile.personal_info')); ?>

                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="password-tab" data-toggle="tab" href="#password" aria-controls="password" role="tab" aria-selected="false">
                                <i class="icon-lock2"></i> <?php echo e(__('profile.update_password')); ?>

                            </a>
                        </li>
                    </ul>
                    <div class="tab-content" style="padding: 20px 10px;">
                        <div class="tab-pane active" id="personal" role="tabpanel" aria-labelledby="personal-tab">
                            <form class="form" id="user-form" name="user-form" action="<?php echo e(route('profile-post')); ?>"
                            method="post" enctype="multipart/form-data">
                            <input type="hidden" name="_token" id="_token" value="<?php echo e(csrf_token()); ?>">

                                <div class="form-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="projectinput1"><?php echo e(__('profile.admin_code')); ?> </label>
                                                <input type="text" id="admin_code" name="admin_code" disabled
                                                value="<?php echo e($user['admin_code']); ?>" class="form-control">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label for="projectinput1"><?php echo e(__('profile.name_surname')); ?></label>
                                                <input type="text" id="name" value="<?php echo e($user['name']); ?>" class="form-control" placeholder="<?php echo e(__('profile.name_placeholder')); ?>" name="name">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="projectinput3"><?php echo e(__('profile.email')); ?></label>
                                                <input type="text" id="email" value="<?php echo e($user['email']); ?>" class="form-control" placeholder="<?php echo e(__('profile.email_placeholder')); ?>" name="email">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="projectinput4"><?php echo e(__('profile.phone_number')); ?></label>
                                                <input type="text" id="phone" class="form-control" placeholder="<?php echo e(__('profile.phone_placeholder')); ?>" value="<?php echo e($user['phone_number']); ?>" name="phone">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="language"><?php echo e(__('profile.language')); ?></label>
                                                <select id="language" name="language" class="form-control">
                                                    <option value="tr" <?php echo e(($user->language ?? 'tr') == 'tr' ? 'selected' : ''); ?>>Türkçe</option>
                                                    <option value="en" <?php echo e(($user->language ?? 'tr') == 'en' ? 'selected' : ''); ?>>English</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label><?php echo e(__('profile.select_file')); ?></label>
                                        <label id="projectinput7" class="file center-block">
                                            <input type="file" id="avatar" name="avatar">
                                            <span class="file-custom"></span>
                                        </label>
                                    </div>
                                    <?php if(!empty($user['avatar'])): ?>
                                    <div class="form-group" id="avatar_pic">
                                        <div class="input-group">
                                            <?php
                                                $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                                                $imageServer = $imageServer ? rtrim($imageServer, '/') : '';
                                                $avatarUrl = $imageServer && is_numeric($user['avatar'])
                                                    ? $imageServer . '/get-files/' . $user['avatar']
                                                    : route('media.show', $user['avatar']);
                                            ?>
                                           <img src="<?php echo e($avatarUrl); ?>" alt="Avatar" style="max-height: 200px;" onerror="this.src='<?php echo e(route('media.show', $user['avatar'])); ?>'">
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <div class="form-group" id="preview_pic" style="display: none;">
                                        <div class="input-group">
                                            <img id="previewImage"  style="max-height:200px"  src="#" alt="Preview Image">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-actions right">
                         
                                    <button type="button" id="save-profile-btn" class="btn btn-primary" onclick="userFormSubmit()" >
                                        <i class="icon-check2" id="save-profile-icon"></i> 
                                        <span id="save-profile-text"><?php echo e(__('profile.save')); ?></span>
                                        <span id="save-profile-loading" style="display: none;">
                                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('profile.saving')); ?>

                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div class="tab-pane" id="password" role="tabpanel" aria-labelledby="password-tab">
                            <form class="form" id="password-form" name="password-form"  onsubmit="return false"
                            action="<?php echo e(route('password-post')); ?>" method="post" enctype="multipart/form-data">
                            <input type="hidden" name="_token" id="_token" value="<?php echo e(csrf_token()); ?>">

                                <div class="form-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="userinput1"><?php echo e(__('profile.old_password')); ?></label>
                                                <input type="password" id="password_old" class="form-control" name="password_old">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="userinput3"><?php echo e(__('profile.new_password')); ?></label>
                                                <input type="password" id="password_new" name="password_new" placeholder="<?php echo e(__('profile.new_password_placeholder')); ?>"
                                                class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="userinput4"><?php echo e(__('profile.password_confirm')); ?></label>
                                                <input type="password" id="password_confirm" class="form-control" name="password_confirm">
                                            </div>
                                        </div>
                                    </div> 
                                </div>

                                <div class="form-actions right">
                                    <button type="button" id="save-password-btn" class="btn btn-primary" onclick="passwordFormSubmit()">
                                        <i class="icon-check2"></i>
                                        <span id="save-password-text"><?php echo e(__('profile.save')); ?></span>
                                        <span id="save-password-loading" style="display: none;">
                                            <i class="fa fa-spinner fa-spin"></i> <?php echo e(__('profile.saving')); ?>

                                        </span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

 

<?php $__env->stopSection(); ?>



<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('assets/js/jquery3.7.1.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/saveV3.js')); ?>" type="text/javascript"></script>
    <script>
 document.getElementById('avatar').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const reader = new FileReader();

        reader.onload = function(e) {
            document.getElementById('previewImage').src = e.target.result;
          $('#avatar_pic').hide();
          $('#preview_pic').show();
        };

        reader.readAsDataURL(file);
    });

async function passwordFormSubmit(){

    let error = false;

    $('#password_old').removeClass('border-danger');
    $('#password').removeClass('border-danger');
    $('#password_confirm').removeClass('border-danger');


if ($('#password_old').val() == '') {

$('#password_old').focus();
$('#password_old').addClass('border-danger');

 

Swal.fire({
    icon: 'error',
    text: '<?php echo e(__('profile.enter_old_password')); ?>'
});

error = true;
return false;
} else {
  
    const response = await fetch('<?php echo e(route('check-old-pw', '')); ?>/' + $('#password_old').val());
        const data = await response.json();
        if(data !== 'ok'){
            $('#password_old').val('');
            $('#password_old').addClass('border-danger');
        Swal.fire({
                    icon: 'error',
                    text: data
                });

                error = true;
                return false;
            }

}

if ($('#password_new').val()=='') {
            $('#password').focus();
            $('#password_new').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                text: '<?php echo e(__('profile.enter_password')); ?>'
            });

            error = true;
            return false;

        }
    if ($('#password_new').val().length < 8) {
            $('#password_new').focus();
            $('#password_new').val('');
            $('#password_new').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                text: '<?php echo e(__('profile.password_min_length')); ?>'
            });

            error = true;
            return false;

        }

        if ($('#password_new').val()!== $('#password_confirm').val()) {
            $('#password_confirm').focus();
            $('#password_confirm').val('');
            $('#password_confirm').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                text: '<?php echo e(__('profile.password_confirm_error')); ?>'
            });

            error = true;
            return false;
        }
    
    // Tüm validasyonlar geçti, formu gönder
    var formData = new FormData();
    
    // Form alanlarını manuel olarak ekle
    var token = $('#password-form input[name="_token"]').val();
    var passwordOld = $('#password_old').val();
    var password = $('#password_new').val();
    var passwordConfirm = $('#password_confirm').val();
    
    formData.append('_token', token);
    formData.append('password_old', passwordOld);
    formData.append('password_new', password);
    formData.append('password_confirm', passwordConfirm);
    
    // Debug: FormData içeriğini kontrol et
    console.log('FormData içeriği:');
    for (var pair of formData.entries()) {
     //   console.log(pair[0] + ': ' + (pair[0] === 'password' || pair[0] === 'password_old' || pair[0] === 'password_confirm' ? '***' : pair[1]));
    }
    
    // save fonksiyonunu çağır (jQuery AJAX Promise döndürüyor)
    save(formData, '<?php echo e(route('password-post')); ?>', '', 'save-password-btn','<?php echo e(route('profile')); ?>').then(function(response) {
        console.log('Password update success:', response);
    }).catch(function(error) {
        console.error('Password update error:', error);
        if (typeof resetButtonState === 'function') {
            resetButtonState('save-password-btn');
        }
        Swal.fire({
            icon: 'error',
            title: 'Hata',
            text: 'Şifre güncellenirken bir hata oluştu. Lütfen tekrar deneyin.'
        });
    });
}

 
 

 

async function userFormSubmit(){

   
            var error = false;

            if ($('#name').val() == '') {

                $('#name').focus();
                Swal.fire({
                    icon: 'error',
                    text: '<?php echo e(__('profile.enter_name')); ?>'
                });

                error = true;
                return false;
            }


            if ($('#email').val() == '') {

                $('#email').focus();
                Swal.fire({
                    icon: 'error',
                    text: '<?php echo e(__('profile.enter_email')); ?>'
                });

                error = true;
                return false;
            } else {
                $.get('<?php echo e(route('check-email', '')); ?>/' + $('#email').val(), function(data, status) {
                    // alert("Data: " + data + "\nStatus: " + status);
                    error = true;
                    if (data != 'ok') {
                        $('#email').val('');
                        $('#email').focus();
                        Swal.fire({
                            icon: 'error',
                            text: data
                        });
                        return false;
                    } else {
                        error = false;
                    }
                });
            }

if ($('#phone').val() == '') {

$('#phone').focus();
Swal.fire({
    icon: 'error',
    text: '<?php echo e(__('profile.enter_phone')); ?>'
});

error = true;
return false;
} else {
$.get('<?php echo e(route('check-phone', '')); ?>/' + $('#phone').val(), function(data, status) {
    // alert("Data: " + data + "\nStatus: " + status);
    error = true;
    if (data != 'ok') {
        $('#phone').val('');
        $('#phone').focus();
        Swal.fire({
            icon: 'error',
            text: data
        });
        return false;
    } else {
        error = false;
    }
});
}


            if (error) {
                return false;
            }

            // Butonu disabled yap ve loading göster
            $('#save-profile-btn').prop('disabled', true);
            $('#save-profile-icon').hide();
            $('#save-profile-text').hide();
            $('#save-profile-loading').show();

            var formData = new FormData(document.getElementById('user-form'));
     
            save(formData, '<?php echo e(route('profile-post')); ?>', '', 'save-profile-btn','<?php echo e(route('profile')); ?>').then(function() {
                // Başarılı olduğunda butonu reset et
                resetProfileButton();
            }).catch(function() {
                // Hata durumunda butonu reset et
                resetProfileButton();
            });

}

function resetProfileButton() {
    $('#save-profile-btn').prop('disabled', false);
    $('#save-profile-icon').show();
    $('#save-profile-text').show();
    $('#save-profile-loading').hide();
}

 
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/profile.blade.php ENDPATH**/ ?>