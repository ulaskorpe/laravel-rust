<form id="info-form" action="#" method="POST" enctype="multipart/form-data" onsubmit="return false;">
    @csrf
    @if($isEdit)
    @method('PUT')
    @endif
    <input type="hidden" name="role_id" value="4">

@if(!$isEdit)
{{-- Create Mode: customer_id her zaman session (gizli), sadece website seçilir --}}
<input type="hidden" name="customer_id" id="hidden_customer_id" value="{{ $selectedCustomerId ?? '' }}">

<div id="website_id_div">
    @if(isset($selectedCustomerId) && $selectedCustomerId && count($websites ?? []) > 0)
    <div class="row form-group">
        <div class="col col-md-3">
            <label for="user_website_id" class="form-control-label"><b>{{ __('users.label_website') }} <span class="text-danger">*</span></b></label>
        </div>
        <div class="col-12 col-md-9">
            <select name="user_website_id" id="user_website_id" class="form-control" required>
                <option value="">{{ __('users.select_website') }}</option>
                @foreach($websites ?? [] as $website)
                    <option value="{{ $website->id }}" {{ old('website_id', $selectedWebsiteId ?? null) == $website->id ? 'selected' : '' }}>
                        {{ $website->domain }}
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="website_id" id="hidden_website_id" value="">
        </div>
    </div>
    @endif
</div>
@else
{{-- Update Mode: customer_id değişmez (gizli), sadece website görünür --}}
<input type="hidden" name="customer_id" value="{{ $selectedCustomerId }}">

<div class="row form-group">
    <div class="col col-md-3">
        <label for="user_website_id" class="form-control-label"><b>{{ __('users.label_website') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <select name="user_website_id" id="user_website_id" class="form-control" disabled>
            @foreach($websites ?? [] as $website)
                <option value="{{ $website->id }}" {{ $selectedWebsiteId == $website->id ? 'selected' : '' }}>
                    {{ $website->domain }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="website_id" value="{{ $selectedWebsiteId }}">
    </div>
</div>
@endif

<div class="row form-group">
    <div class="col col-md-3">
        <label for="name" class="form-control-label"><b>{{ __('users.label_name') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $user->name) }}" required>
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="email" class="form-control-label"><b>{{ __('users.label_email') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user->email) }}" required>
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="username" class="form-control-label"><b>{{ __('users.label_username') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="username" id="username" class="form-control" value="{{ old('username', $user->username) }}" placeholder="{{ __('users.placeholder_username') }}">
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="phone_number" class="form-control-label"><b>{{ __('users.label_phone_number') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="phone_number" id="phone_number" class="form-control" value="{{ old('phone_number', $user->phone_number) }}" placeholder="{{ __('users.placeholder_phone') }}">
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="about" class="form-control-label"><b>{{ __('users.label_about') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <textarea name="about" id="about" rows="3" class="form-control" placeholder="{{ __('users.placeholder_about') }}">{{ old('about', $user->about) }}</textarea>
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="password" class="form-control-label"><b>{{ __('users.label_password') }} @if(!$isEdit)<span class="text-danger">*</span>@endif</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="password" name="password" id="password" class="form-control" @if(!$isEdit) required minlength="6" @else placeholder="{{ __('users.placeholder_password') }}" @endif>
        @if(!$isEdit)<small class="form-text text-muted">{{ __('users.password_min_help') ?? 'En az 6 karakter' }}</small>@endif
    </div>
</div>
<div class="row form-group">
    <div class="col col-md-3">
        <label for="avatar" class="form-control-label"><b>{{ __('users.label_avatar') }}</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="file" name="avatar" id="avatar" class="form-control" accept="image/png,image/jpeg">
        <small class="form-text text-muted">{{ __('users.avatar_help') }}</small>
        <div class="mt-2" id="avatar-preview" style="display: none;">
            <span class="d-block mb-1">{{ __('users.avatar_preview_new') }}</span>
            <img src="#" alt="Avatar Önizleme" class="img-thumbnail" style="max-height: 200px;">
        </div>
        @if ($user->avatar)
            <div class="mt-2" id="current-avatar">
                <span class="d-block mb-1">{{ __('users.avatar_preview_current') }}</span>
                @php
                    // IMAGE_SERVER - env'den al
                    $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                    $imageServer = rtrim($imageServer, '/');
                    // Avatar Media ID ise image server'dan çek
                    $imageUrl = $imageServer . '/get-files/' . $user->avatar;
                @endphp
                <img src="{{ $imageUrl }}" alt="Mevcut Avatar" class="img-thumbnail" style="max-height: 200px;" onerror="this.onerror=null; this.src='{{ url('files/users/' . $user->id . '/200' . $user->avatar) }}';">
            </div>
        @endif
    </div>
</div>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-primary" onclick="infoFormSubmit()" id="submit_button_info">
        <span id="submit_text_info">{{ __('users.button_save') }}</span>
        <span id="submit_loading_info" style="display: none;">
            <i class="icon-spinner icon-spin"></i> {{ __('users.button_saving') }}
        </span>
    </button>
</div>
</form>

<script>
function infoFormSubmit() {
    // Hata sınıflarını temizle
    $('#user_website_id').removeClass('border-danger');
    $('#name').removeClass('border-danger');
    $('#email').removeClass('border-danger');
    $('#password').removeClass('border-danger');
    
    @if(!$isEdit)
    // Create modunda customer_id session'dan (hidden), sadece website_id kontrolü
    var websiteId = $('#user_website_id').length ? $('#user_website_id').val() : ($('#hidden_website_id').length ? $('#hidden_website_id').val() : '');
    if (!websiteId || websiteId === '' || websiteId === null) {
        var $websiteSelect = $('#user_website_id');
        if ($websiteSelect.length) $websiteSelect.focus().addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('users.addresses_error_title') }}',
            text: '{{ __('users.error_website_required') }}'
        });
        return false;
    }
    if ($('#hidden_website_id').length) $('#hidden_website_id').val(websiteId);
    
    // Create: şifre zorunlu, en az 6 karakter
    const password = $('#password').val();
    if (!password || password.length < 6) {
        $('#password').focus().addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('users.addresses_error_title') }}',
            text: '{{ __('users.error_password_required') }}'
        });
        return false;
    }
    @endif
    
    const name = $('#name').val().trim();
    const email = $('#email').val().trim();
    
    // Name kontrolü
    if (name === '') {
        $('#name').focus();
        $('#name').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('users.addresses_error_title') }}',
            text: '{{ __('users.error_name_required') }}'
        });
        return false;
    }
    
    // Email kontrolü
    if (email === '') {
        $('#email').focus();
        $('#email').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: '{{ __('users.addresses_error_title') }}',
            text: '{{ __('users.error_email_required') }}'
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
            title: '{{ __('users.addresses_error_title') }}',
            text: '{{ __('users.error_email_invalid') }}'
        });
        return false;
    }
    
    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('info-form'));
    @if($isEdit)
    const route = '{{ route('Users.update', $user->id) }}';
    const afterSave = 'reload';
    @else
    const route = '{{ route('Users.store') }}';
    const afterSave = '{{ route('Users.index') }}';
    @endif
    save(formData, route, 'info-form', 'submit_button_info', afterSave);
    return false;
}

@if(!$isEdit)
// Create modunda website select değiştiğinde hidden'ı güncelle
$(document).ready(function() {
    @if(isset($selectedWebsiteId) && $selectedWebsiteId)
    $('#hidden_website_id').val('{{ $selectedWebsiteId }}');
    @endif
    $('#user_website_id').on('change', function() {
        $('#hidden_website_id').val($(this).val());
    });
    var currentWebsiteId = $('#user_website_id').val();
    if (currentWebsiteId) $('#hidden_website_id').val(currentWebsiteId);
});
@endif
</script>
<script> 
    const avatarInput = document.getElementById('avatar');
    const avatarPreviewContainer = document.getElementById('avatar-preview');
    const avatarPreviewImage = avatarPreviewContainer ? avatarPreviewContainer.querySelector('img') : null;
    const currentAvatar = document.getElementById('current-avatar');

    if (avatarInput) {
        avatarInput.addEventListener('change', function (event) {
            if (!avatarPreviewContainer || !avatarPreviewImage) {
                return;
            }

            const file = event.target.files[0];

            if (!file) {
                avatarPreviewContainer.style.display = 'none';
                if (currentAvatar) {
                    currentAvatar.style.display = 'block';
                }
                return;
            }

            // Dosya tipini kontrol et
            if (!file.type.match('image.*')) {
                Swal.fire({
                    icon: 'error',
                    text: '{{ __('users.avatar_error_image') }}'
                });
                avatarInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                avatarPreviewImage.src = e.target.result;
                avatarPreviewContainer.style.display = 'block';

                if (currentAvatar) {
                    currentAvatar.style.display = 'none';
                }
            };
            reader.onerror = function() {
                Swal.fire({
                    icon: 'error',
                    text: '{{ __('users.avatar_error_read') }}'
                });
            };
            reader.readAsDataURL(file);
        });
    }
</script>

