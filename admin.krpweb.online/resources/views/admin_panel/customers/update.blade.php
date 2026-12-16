@extends('admin_panel.main_layout')

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            @if(!isset($showOnlyInfoAndSettings) || !$showOnlyInfoAndSettings)
            <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="mb-0">Müşteri Düzenle</h3>
                    <a href="{{ (isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings) ? route('dashboard') : route('customers.index') }}" class="btn btn-secondary">Geri Dön</a>
                </div>
            @endif
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">
                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" aria-controls="info" role="tab" aria-selected="true">{{ __('menu.customer_info') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="settings-tab" data-toggle="tab" href="#settings" aria-controls="settings" role="tab" aria-selected="false">{{ __('menu.customer_settings') }}</a>
                        </li>
                        @if(!isset($showOnlyInfoAndSettings) || !$showOnlyInfoAndSettings)
                        <li class="nav-item">
                            <a class="nav-link" id="websites-tab" data-toggle="tab" href="#websites" aria-controls="websites" role="tab" aria-selected="false">{{ __('menu.customer_websites') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="users-tab" data-toggle="tab" href="#users" aria-controls="users" role="tab" aria-selected="false">{{ __('menu.customer_users') }}</a>
                        </li>
                        @endif
                    </ul>
                    <div class="tab-content" style="padding: 20px 10px;">
                        <div class="tab-pane active" id="info" role="tabpanel" aria-labelledby="info-tab">
                            @include('admin_panel.customers.tabs.info')
                        </div>
                        <div class="tab-pane" id="settings" role="tabpanel" aria-labelledby="settings-tab">
                            @include('admin_panel.customers.tabs.settings'  )
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/jquery.dataTables.min.js') }}" type="text/javascript"></script>
<script src="{{ url('/robust-assets/js/dataTables.bootstrap5.min.js') }}" type="text/javascript"></script>
<script>
    // Şifre oluşturucu fonksiyonu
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
        const passwordValue = $('#user_password').val();
        $('#user_password_display').val(passwordValue);
    }

    function confirmDeleteWebsite(event, form) {
        event.preventDefault();
        Swal.fire({
            title: 'Web sitesi silinecek, emin misiniz?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet!',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        @if($customer->users && $customer->users->count() > 0)
        if (typeof $.fn.DataTable !== 'undefined') {
            $('#users-table').DataTable({
                "language": {
                    "url": "{{url('/files/Turkish.json')}}"
                },
                "order": [[0, "desc"]]
            });
        }
        @endif

        @if($customer->websites && $customer->websites->count() > 0)
        if (typeof $.fn.DataTable !== 'undefined') {
            $('#websites-table').DataTable({
                "language": {
                    "url": "{{url('/files/Turkish.json')}}"
                },
                "order": [[0, "desc"]]
            });
        }
        @endif

        // Şifre oluştur butonuna tıklandığında (delegation kullanarak)
        $(document).on('click', '#generate-password-btn', function(e) {
            e.preventDefault();
            const newPassword = generatePassword(8);
            $('#user_password').val(newPassword);
            $('#user_password_display').val(newPassword);
        });

        // Şifre input'una yazıldığında görüntüleme alanını güncelle (delegation kullanarak)
        $(document).on('input', '#user_password', function() {
            updatePasswordDisplay();
        });

        // User form submit handler
        function submitUserForm() {
            var userId = $('#user_id').val();
            var formData = {
                name: $('#user_name').val(),
                email: $('#user_email').val(),
                phone_number: $('#user_phone').val(),
                role_id: $('#user_role_id').val(),
                _token: '{{ csrf_token() }}'
            };

            if ($('#user_password').val()) {
                formData.password = $('#user_password').val();
            }

            var url = userId
                ? '{{ route("customers.users.update", [$customer->id, ":userId"]) }}'.replace(':userId', userId)
                : '{{ route("customers.users.store", $customer->id) }}';
            var method = userId ? 'POST' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: formData,
                success: function(response) {
                    if (response.status === 'successfull') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Başarılı',
                            text: response.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Hata',
                            text: response.message || 'Bir hata oluştu.'
                        });
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Bir hata oluştu.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Hata',
                        text: errorMessage
                    });
                }
            });
        }

        // User form submit - hem form submit hem de button click için
        $('#userForm').on('submit', function(e) {
            e.preventDefault();
            submitUserForm();
        });

        // Submit butonuna click event'i ekle (delegation kullanarak)
        $(document).on('click', '#userForm button[type="submit"]', function(e) {
            e.preventDefault();
            submitUserForm();
        });

        // Modal kapandığında formu temizle
        $('#userModal').on('hidden.bs.modal', function () {
            $('#userForm')[0].reset();
            $('#user_id').val('');
            $('#user_password_display').val('');
        });
    });

    function openUserModal(userId = null) {
        $('#userForm')[0].reset();
        $('#user_id').val('');
        $('#user_password_display').val('');
        $('#user_admin_code').val('');
        $('#password_required').show();
        $('#password_help').text('Yeni kullanıcı için şifre gerekli.');
        $('#user_password').prop('required', true);

        if (userId) {
            // Update mode
            $('#userModalLabel').text('Kullanıcı Düzenle');
            $('#password_required').hide();
            $('#password_help').text('Şifre değiştirmek istemiyorsanız boş bırakın.');
            $('#user_password').prop('required', false);

            // Kullanıcı bilgilerini yükle
            var user = @json($customer->users->keyBy('id'));
            if (user[userId]) {
                var u = user[userId];
                $('#user_id').val(u.id);
                $('#user_name').val(u.name);
                $('#user_email').val(u.email);
                $('#user_phone').val(u.phone_number || '');
                $('#user_role_id').val(u.role_id);
                $('#user_admin_code').val(u.admin_code || '');
            }
        } else {
            // Create mode
            $('#userModalLabel').text('Yeni Kullanıcı Ekle');
            $('#user_admin_code').val('');
        }

        $('#userModal').modal('show');
    }

    function deleteUser(userId) {
        Swal.fire({
            title: 'Kullanıcı silinecek, emin misiniz?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Evet!',
            cancelButtonText: 'Hayır'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("customers.users.destroy", [$customer->id, ":userId"]) }}'.replace(':userId', userId),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Başarılı',
                                text: response.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'Bir hata oluştu.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Hata',
                            text: errorMessage
                        });
                    }
                });
            }
        });
    }
</script>
