@extends('admin_panel.main_layout')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="mb-0">Yeni Müşteri Ekle</h3>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($submit)
                        <form class="form" id="customer-form" action="{{ route('customers.store') }}" method="post">
                    @else
                        <form class="form" id="customer-form" action="#" method="post" onsubmit="return false">
                    @endif
                        @csrf
                        <div class="form-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="name">{{ __('menu.full_name') }} <span class="text-danger">*</span></label>
                                        <input type="text" id="name" name="name" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="company_name">{{ __('menu.company_name') }}</label>
                                        <input type="text" id="company_name" name="company_name" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="email">{{ __('menu.email') }} <span class="text-danger">*</span></label>
                                        <input type="email" id="email" name="email" class="form-control">
                                        <small class="form-text text-muted">{{ __('menu.email_help') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="phone_number">{{ __('menu.phone_number') }} <span class="text-danger">*</span></label>
                                        <input type="text" id="phone_number" name="phone_number" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="password">{{ __('menu.password') }} <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" id="password" name="password" class="form-control">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-secondary" id="generate-password-btn" title="Rastgele şifre oluştur">
                                                    <i class="icon-refresh"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">{{ __('menu.password_help') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>{{ __('menu.generated_password') }}</label>
                                        <input type="text" id="password-display" class="form-control" readonly style="background-color: #f8f9fa; font-weight: bold; font-size: 14px;">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" style="position: relative;">
                                        <label for="nationality">{{ __('menu.nationality') }}</label>
                                        <input type="hidden" id="nationality" name="nationality" value="">
                                        <input type="text" id="nationality_input" class="form-control" placeholder="{{ __('menu.search_country') }}" autocomplete="off">
                                        <div id="nationality_suggestions" class="list-group position-absolute" style="display: none; z-index: 1000; max-height: 200px; overflow-y: auto; width: 100%;"></div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="banned_until">{{ __('menu.banned_until') }}</label>
                                        <input type="date" id="banned_until" name="banned_until" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>{{ __('menu.services') }}</label>
                                        <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; border-radius: 4px; padding-left:50px">
                                            @foreach($services as $service)
                                                <div class="form-check mb-2 d-flex align-items-center">
                                                    <input class="form-check-input" type="checkbox" name="services[]" value="{{ $service->id }}" id="service_{{ $service->id }}"
                                                    style="margin-left: 0px;"
                                                    >
                                                    <label class="form-check-label ml-2 mb-0" for="service_{{ $service->id }}">
                                                        {{ $service->name }}
                                                    </label>
                                                </div>
                                            @endforeach
                                            @if($services->isEmpty())
                                                <p class="text-muted">Henüz servis eklenmemiş. <a href="{{ route('services.create') }}">Servis eklemek için tıklayın</a></p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-actions right">
                            <a href="{{ route('customers.index') }}" class="btn btn-warning">
                                <i class="icon-cross2"></i> {{ __('menu.cancel') }}
                            </a>
                            @if($submit==1)
                                <button type="submit" class="btn btn-primary">
                                    <i class="icon-check2"></i> {{ __('menu.save') }}
                                </button>
                            @else
                                <button type="button" onclick="formSubmit()" id="submit_button" class="btn btn-primary">
                                    <i class="icon-check2"></i> {{ __('menu.save') }}
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
@if($submit==1)
@else
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>
@endif
<script>
    // Country autocomplete
    (function() {
        var autocompleteTimeout = null;
        var selectedCountryId = null;
        var selectedCountryName = null;

        $('#nationality_input').on('input', function() {
            var query = $(this).val();

            clearTimeout(autocompleteTimeout);

            if (query.length < 2) {
                $('#nationality_suggestions').hide().empty();
                return;
            }

            autocompleteTimeout = setTimeout(function() {
                $.ajax({
                    url: '{{ route("customers.country-autocomplete") }}',
                    type: 'GET',
                    data: { q: query },
                    success: function(response) {
                        var suggestions = $('#nationality_suggestions');
                        suggestions.empty();

                        if (response.results && response.results.length > 0) {
                            response.results.forEach(function(country) {
                                var item = $('<a href="#" class="list-group-item list-group-item-action country-suggestion" data-id="' + country.id + '" data-name="' + country.name + '">' + country.text + '</a>');
                                suggestions.append(item);
                            });
                            suggestions.show();
                        } else {
                            suggestions.hide();
                        }
                    },
                    error: function() {
                        $('#nationality_suggestions').hide().empty();
                    }
                });
            }, 300);
        });

        // Suggestion'a tıklandığında
        $(document).on('click', '.country-suggestion', function(e) {
            e.preventDefault();
            selectedCountryId = $(this).data('id');
            selectedCountryName = $(this).data('name');
            $('#nationality').val(selectedCountryId);
            $('#nationality_input').val(selectedCountryName);
            $('#nationality_suggestions').hide().empty();
        });

        // Dışarı tıklandığında suggestions'ı kapat
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#nationality_input, #nationality_suggestions').length) {
                $('#nationality_suggestions').hide();
            }
        });
    })();

    // Şifre oluşturucu
    function generatePassword(length = 8) {
        const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        let password = '';
        for (let i = 0; i < length; i++) {
            password += charset.charAt(Math.floor(Math.random() * charset.length));
        }
        return password;
    }

    // Şifreyi görüntüleme fonksiyonu
    function updatePasswordDisplay() {
        const passwordValue = $('#password').val();
        $('#password-display').val(passwordValue);
    }

    // Şifre oluştur butonuna tıklandığında
    $('#generate-password-btn').on('click', function() {
        const newPassword = generatePassword(8);
        $('#password').val(newPassword);
        $('#password-display').val(newPassword);
    });

    // Şifre input'una yazıldığında görüntüleme alanını güncelle
    $('#password').on('input', function() {
        updatePasswordDisplay();
    });

 
    async function formSubmit() {
        let error = false;
        
        var name = document.getElementById('name').value.trim();
        var email = document.getElementById('email').value.trim();
        var phone = document.getElementById('phone_number').value.trim();

        if (!name) {
            $('#name').focus();
            Swal.fire({
                icon: 'error',
                text: 'Adı Soyadı alanı zorunludur'
            });
            error = true;
            return false;
        }

        if (!email) {
            $('#email').focus();
            Swal.fire({
                icon: 'error',
                text: 'E-posta alanı zorunludur'
            });
            error = true;
            return false;
        }

        if (!phone) {
            $('#phone_number').focus();
            Swal.fire({
                icon: 'error',
                text: 'Telefon numarası alanı zorunludur'
            });
            error = true;
            return false;
        }

        var password = document.getElementById('password').value.trim();
        if (!password) {
            $('#password').focus();
            Swal.fire({
                icon: 'error',
                text: 'Şifre alanı zorunludur'
            });
            error = true;
            return false;
        }

        if (password.length < 6) {
            $('#password').focus();
            Swal.fire({
                icon: 'error',
                text: 'Şifre en az 6 karakter olmalıdır'
            });
            error = true;
            return false;
        }
        
        var formData = new FormData(document.getElementById('customer-form'));
        $('#submit_button').prop('disabled', true);
        save(formData, '{{ route('customers.store') }}', '', '');
        
        setTimeout(() => {
            window.open("{{route('customers.index')}}", "_self");
        }, 2000);
    }
    
</script>
@endsection

