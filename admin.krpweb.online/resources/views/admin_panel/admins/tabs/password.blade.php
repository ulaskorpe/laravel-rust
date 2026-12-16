<form class="form" id="password-form-admin" name="password-form-admin" action="{{ route('sudo.admin-password-update', $admin->id) }}" method="post" enctype="multipart/form-data" onsubmit="return false">
    <input type="hidden" name="_token" id="_token" value="{{ csrf_token() }}">

    <div class="form-body">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="password">{{ __('admins.new_password') }}</label>
                    <input type="password" id="password" name="password" placeholder="{{ __('admins.password_placeholder') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="password_confirm">{{ __('admins.password_confirm') }}</label>
                    <input type="password" id="password_confirm" class="form-control" name="password_confirm" placeholder="{{ __('admins.password_confirm_placeholder') }}">
                </div>
            </div>
        </div> 
    </div>

    <div class="form-actions right">
        <button type="button" id="save-password-btn" class="btn btn-primary" onclick="passwordFormSubmitAdmin()">
            <i class="icon-check2" id="save-password-icon"></i> 
            <span id="save-password-text"> {{ __('admins.save') }}</span>
            <span id="save-password-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i>  {{ __('admins.saving') }}
            </span>
        </button>
    </div>
</form>

<script>
function passwordFormSubmitAdmin() {
    // Hata sınıflarını temizle
    $('#password').removeClass('border-danger');
    $('#password_confirm').removeClass('border-danger');
    
    const password = $('#password').val();
    const passwordConfirm = $('#password_confirm').val();
    
    // Şifre kontrolü
    if (password === '') {
        $('#password').focus();
        $('#password').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.enter_password') }}'
        });
        return false;
    }
    
    // Şifre uzunluk kontrolü
    if (password.length < 6) {
        $('#password').focus();
        $('#password').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.password_min_length') }}'
        });
        return false;
    }
    
    // Şifre eşleşme kontrolü
    if (password !== passwordConfirm) {
        $('#password_confirm').focus();
        $('#password_confirm').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.password_confirm_error') }}'
        });
        return false;
    }
    
    // Loading state
    $('#save-password-btn').prop('disabled', true);
    $('#save-password-icon').hide();
    $('#save-password-text').hide();
    $('#save-password-loading').show();
    
    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('password-form-admin'));
    const route = '{{ route('sudo.admin-password-update', $admin->id) }}';
    
    fetch(route, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async response => {
        let data;
        try {
            data = await response.json();
        } catch (e) {
            throw new Error('{{ __('admins.error_occurred') }}');
        }

        // Reset loading state
        $('#save-password-btn').prop('disabled', false);
        $('#save-password-icon').show();
        $('#save-password-text').show();
        $('#save-password-loading').hide();
        
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '{{ __('admins.success') }}',
                text: data.message || '{{ __('admins.password_updated') }}'
            }).then(() => {
                $('#password').val('');
                $('#password_confirm').val('');
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: '{{ __('admins.error') }}',
                text: data.message || '{{ __('admins.error_occurred') }}'
            });
        }
    })
    .catch(() => {
        // Reset loading state
        $('#save-password-btn').prop('disabled', false);
        $('#save-password-icon').show();
        $('#save-password-text').show();
        $('#save-password-loading').hide();
        
        Swal.fire({
            icon: 'error',
            title: '{{ __('admins.error') }}',
            text: '{{ __('admins.error_occurred') }}'
        });
    });
    
    return false;
}
</script>
