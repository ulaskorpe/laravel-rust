@if($isEdit)
<form class="form" id="info-form-admin" name="info-form-admin" action="{{ route('sudo.admin-info-update', $admin->id) }}" method="post" enctype="multipart/form-data" onsubmit="return false;">
    <input type="hidden" name="_token" id="_token" value="{{ csrf_token() }}">
    <input type="hidden" name="role_id" value="2">

    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="admin_code">{{ __('admins.admin_code') }}</label>
                    <input type="text" id="admin_code" name="admin_code" disabled
                    value="{{ $admin->admin_code }}" class="form-control">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="name">{{ __('admins.name') }}</label>
                    <input type="text" id="name" value="{{ $admin->name }}" class="form-control" placeholder="{{ __('admins.name') }}" name="name">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="email">{{ __('admins.email') }}</label>
                    <input type="text" id="email" value="{{ $admin->email }}" class="form-control" placeholder="{{ __('admins.email') }}" name="email">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="phone_number">{{ __('admins.phone_number') }}</label>
                    <input type="text" id="phone_number" class="form-control" placeholder="{{ __('admins.phone_number') }}" value="{{ $admin->phone_number }}" name="phone_number">
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>{{ __('admins.select_file') }}</label>
            <label id="projectinput7" class="file center-block">
                <input type="file" id="avatar" name="avatar">
                <span class="file-custom"></span>
            </label>
        </div>
        @if(!empty($admin->avatar))
        @php
            // IMAGE_SERVER - env'den al
            $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
            $imageServer = rtrim($imageServer, '/'); // Sonundaki slash'ı kaldır
            $thumbUrl = $imageServer . '/get-files/' . $admin->avatar;
        @endphp
        <div class="form-group" id="avatar_pic">
            <div class="input-group"> 
               <img src="{{ $thumbUrl }}" alt="Avatar" style="max-height: 200px;" onerror="this.onerror=null; this.src='{{ route('media.show', $admin->avatar) }}';">
            </div>
        </div>
        @endif
        <div class="form-group" id="preview_pic" style="display: none;">
            <div class="input-group">
                <img id="previewImage"  style="max-height:200px"  src="#" alt="Preview Image">
            </div>
        </div>
    </div>
    <div class="form-actions right">
        <button type="button" id="save-info-btn" class="btn btn-primary" onclick="infoFormSubmitAdmin()" >
            <i class="icon-check2" id="save-info-icon"></i> 
            <span id="save-info-text">{{ __('admins.save') }}</span>
            <span id="save-info-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i> {{ __('admins.saving') }}
            </span>
        </button>
    </div>
</form>

<script>
async function infoFormSubmitAdmin() {
    // Hata sınıflarını temizle
    $('#name').removeClass('border-danger');
    $('#email').removeClass('border-danger');
    
    const name = $('#name').val().trim();
    const email = $('#email').val().trim();
    
    // Name kontrolü
    if (name === '') {
        $('#name').focus();
        $('#name').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.enter_name') }}'
        });
        return false;
    }
    
    // Email kontrolü
    if (email === '') {
        $('#email').focus();
        $('#email').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.enter_email') }}'
        });
        return false;
    }
    
    // Email format kontrolü
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        $('#email').focus();
        $('#email').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.invalid_email') }}'
        });
        return false;
    }
    
    // Email kontrolü (email değiştiyse)
    const originalEmail = '{{ $admin->email }}';
    
    if (email !== originalEmail) {
        try {
            const response = await fetch('{{route('check-email', ['', ''])}}'.replace('/0/', '/' + encodeURIComponent(email) + '/').replace('/0', '/{{ $admin->id }}'));
            const data = await response.json();

            if (data !== 'ok') {
                $('#email').focus();
                $('#email').addClass('border-danger');
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('admins.error') }}',
                    text: data
                });
                return false;
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: '{{ __('admins.error') }}',
                text: '{{ __('admins.error_occurred') }}'
            });
            return false;
        }
    }
    
    // Loading state
    $('#save-info-btn').prop('disabled', true);
    $('#save-info-icon').hide();
    $('#save-info-text').hide();
    $('#save-info-loading').show();
    
    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('info-form-admin'));
    const route = '{{ route('sudo.admin-info-update', $admin->id) }}';
    
    // Debug: FormData içeriğini kontrol et
    console.log('FormData içeriği:');
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + (pair[1] instanceof File ? pair[1].name + ' (' + pair[1].size + ' bytes)' : pair[1]));
    }
    
    // Avatar dosyası kontrolü
    const avatarFile = document.getElementById('avatar').files[0];
    if (avatarFile) {
        console.log('Avatar dosyası bulundu:', avatarFile.name, avatarFile.size, 'bytes');
    } else {
        console.log('Avatar dosyası bulunamadı');
    }
    
    fetch(route, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async response => {
        // Reset loading state
        $('#save-info-btn').prop('disabled', false);
        $('#save-info-icon').show();
        $('#save-info-text').show();
        $('#save-info-loading').hide();
        
        let data;
        try {
            data = await response.json();
        } catch (e) {
            // JSON parse hatası - response text'i al
            const text = await response.text();
            console.error('Response parse hatası:', text);
            Swal.fire({
                icon: 'error',
                title: '{{ __('admins.error') }}',
                text: 'Sunucu hatası: ' + (text || '{{ __('admins.error_occurred') }}')
            });
            return;
        }
        
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '{{ __('admins.success') }}',
                text: data.message || '{{ __('admins.admin_updated') }}'
            }).then(() => {
                // Sayfayı yenile
                window.location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: '{{ __('admins.error') }}',
                text: data.message || '{{ __('admins.error_occurred') }}'
            });
        }
    })
    .catch(error => {
        // Reset loading state
        $('#save-info-btn').prop('disabled', false);
        $('#save-info-icon').show();
        $('#save-info-text').show();
        $('#save-info-loading').hide();
        
        console.error('Fetch hatası:', error);
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: error.message || '{{ __('admins.error_occurred') }}'
        });
    });
    
    return false;
}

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
</script>
@else
<form id="info-form-admin-create" action="#" method="POST" enctype="multipart/form-data" onsubmit="return false;">
    @csrf
    <input type="hidden" name="role_id" value="2">

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="name_create" class="form-control-label"><b>Adı</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="text" name="name" id="name_create" class="form-control" value="{{ old('name') }}" required>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="email_create" class="form-control-label"><b>E-posta</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="email" name="email" id="email_create" class="form-control" value="{{ old('email') }}" required>
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="phone_number_create" class="form-control-label"><b>Telefon</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="text" name="phone_number" id="phone_number_create" class="form-control" value="{{ old('phone_number') }}" placeholder="Opsiyonel">
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="password_create" class="form-control-label"><b>Şifre <span class="text-danger">*</span></b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="password" name="password" id="password_create" class="form-control" required minlength="6">
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="password_confirm_create" class="form-control-label"><b>Şifre Tekrar <span class="text-danger">*</span></b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="password" id="password_confirm_create" class="form-control" required minlength="6">
        </div>
    </div>

    <div class="row form-group">
        <div class="col col-md-3">
            <label for="avatar_create" class="form-control-label"><b>Avatar</b></label>
        </div>
        <div class="col-12 col-md-9">
            <input type="file" name="avatar" id="avatar_create" class="form-control" accept="image/png,image/jpeg">
            <small class="form-text text-muted">jpg, jpeg veya png formatında bir görsel yükleyebilirsiniz.</small>
            <div class="mt-2" id="avatar_create_preview" style="display: none;">
                <span class="d-block mb-1">Yeni Avatar Önizleme:</span>
                <img src="#" alt="Avatar Önizleme" class="img-thumbnail" style="max-height: 200px;">
            </div>
        </div>
    </div>

    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="infoFormSubmitAdminCreate()" id="submit_button_info_admin_create">
            <span id="submit_text_info_admin_create">Kaydet</span>
            <span id="submit_loading_info_admin_create" style="display: none;">
                <i class="icon-spinner icon-spin"></i> Kaydediliyor...
            </span>
        </button>
    </div>
</form>

<script>
async function infoFormSubmitAdminCreate() {
    // Hata sınıflarını temizle
    $('#name_create').removeClass('border-danger');
    $('#email_create').removeClass('border-danger');
    $('#password_create').removeClass('border-danger');
    $('#password_confirm_create').removeClass('border-danger');
    
    const name = $('#name_create').val().trim();
    const email = $('#email_create').val().trim();
    const password = $('#password_create').val();
    const passwordConfirm = $('#password_confirm_create').val();
    
    // Name kontrolü
    if (name === '') {
        $('#name_create').focus();
        $('#name_create').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Adı alanı zorunludur.'
        });
        return false;
    }
    
    // Email kontrolü
    if (email === '') {
        $('#email_create').focus();
        $('#email_create').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'E-posta alanı zorunludur.'
        });
        return false;
    }
    
    // Email format kontrolü
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        $('#email_create').focus();
        $('#email_create').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Geçerli bir e-posta adresi giriniz.'
        });
        return false;
    }

    // Şifre kontrolleri
    if (!password || password.length < 6) {
        $('#password_create').focus().addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Şifre zorunludur ve en az 6 karakter olmalıdır.'
        });
        return false;
    }

    if (passwordConfirm !== password) {
        $('#password_confirm_create').focus().addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Şifre tekrarı uyuşmuyor.'
        });
        return false;
    }
    
    // Email kontrolü (yeni admin için)
    try {
        const response = await fetch('{{route('check-email', '')}}/' + encodeURIComponent(email));
        const data = await response.json();

        if (data !== 'ok') {
            $('#email_create').focus();
            $('#email_create').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                title: 'Hata!',
                text: data
            });
            return false;
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'E-posta doğrulaması yapılırken bir hata oluştu.'
        });
        return false;
    }
    
    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('info-form-admin-create'));
    formData.append('id', '0');
    const route = '{{ route('sudo.admin-post') }}';
    // Kayıt başarılı olursa yönetici listesine dön
    save(formData, route, 'info-form-admin-create', 'submit_button_info_admin_create', '{{ route('sudo.admin-list') }}');
    return false;
}

// Yeni admin oluşturma formunda avatar seçildiğinde önizleme göster
document.addEventListener('DOMContentLoaded', function () {
    const avatarInputCreate = document.getElementById('avatar_create');
    const previewContainer = document.getElementById('avatar_create_preview');
    const previewImage = previewContainer ? previewContainer.querySelector('img') : null;

    if (avatarInputCreate && previewContainer && previewImage) {
        avatarInputCreate.addEventListener('change', function (event) {
            const file = event.target.files[0];

            if (!file) {
                previewContainer.style.display = 'none';
                return;
            }

            // Sadece resim dosyalarına izin ver
            if (!file.type.match('image.*')) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        text: 'Lütfen bir resim dosyası seçin.'
                    });
                }
                avatarInputCreate.value = '';
                previewContainer.style.display = 'none';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                previewImage.src = e.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endif
