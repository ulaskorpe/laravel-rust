@extends('admin_panel.main_layout')

@section('css')
<style>
    /* Tab-pane'lerin başlangıç durumu */
    .tab-content .tab-pane {
        display: none;
    }
    .tab-content .tab-pane.active {
        display: block !important;
    }
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 650px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ $isEdit ? __('users.user_update') : __('users.user_create') }}</h3>

            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 30px;padding-right: 30px;">

                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" aria-controls="info" role="tab" aria-selected="true">{{ __('users.tab_info') }}</a>
                            </li>
                            @if($isEdit)
                            <li class="nav-item">
                                <a class="nav-link" id="settings-tab" data-toggle="tab" href="#settings" aria-controls="settings" role="tab" aria-selected="false">{{ __('users.tab_settings') }}</a>
                            </li>

                            <li class="nav-item">
                                <a class="nav-link" id="addresses-tab" data-toggle="tab" href="#addresses" aria-controls="addresses" role="tab" aria-selected="false">{{ __('users.tab_addresses') }}</a>
                            </li>
                           
                            <li class="nav-item">
                                <a class="nav-link" id="ban-tab" data-toggle="tab" href="#ban" aria-controls="ban" role="tab" aria-selected="false">{{ __('users.tab_ban') }}</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="message-tab" data-toggle="tab" href="#message" aria-controls="message" role="tab" aria-selected="false">{{ __('users.tab_message') }}</a>
                            </li>
                            @endif
                        </ul>
                        <div class="tab-content" style="padding: 20px 10px;">
                            <div class="tab-pane active" id="info" role="tabpanel" aria-labelledby="info-tab">
                                @include('admin_panel.users.tabs.info')
                            </div>
                            <div class="tab-pane" id="settings" role="tabpanel" aria-labelledby="settings-tab">
                                @include('admin_panel.users.tabs.settings')
                            </div>
                            <div class="tab-pane" id="addresses" role="tabpanel" aria-labelledby="addresses-tab">
                                @include('admin_panel.users.tabs.addresses')
                            </div>
                           
                            @if($isEdit)
                            <div class="tab-pane" id="ban" role="tabpanel" aria-labelledby="ban-tab">
                                @include('admin_panel.users.tabs.ban')
                            </div>
                            <div class="tab-pane" id="message" role="tabpanel" aria-labelledby="message-tab">
                                @include('admin_panel.users.tabs.message')
                            </div>
                            @endif
                        </div>
                        <script>
                            // İlk yüklemede aktif tab'ı göster - hemen çalışsın
                            (function() {
                                var infoTab = document.getElementById('info');
                                if (infoTab) {
                                    infoTab.style.display = 'block';
                                    infoTab.classList.add('active', 'show');
                                }
                                // Diğer tab'ları gizle
                                var allTabs = document.querySelectorAll('.tab-pane');
                                allTabs.forEach(function(tab) {
                                    if (tab.id !== 'info') {
                                        tab.style.display = 'none';
                                        tab.classList.remove('active', 'show');
                                    }
                                });
                            })();
                        </script>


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
<script>
    // Bootstrap tab'ların düzgün çalışması için
    $(document).ready(function() {
        // İlk yüklemede aktif tab'ı göster
        $('#info').addClass('active show').show();
        $('.tab-pane').not('#info').removeClass('active show').hide();

        // Tab değiştiğinde
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            var target = $(e.target).attr("href");
            $('.tab-pane').not(target).removeClass('active show').hide();
            $(target).addClass('active show').show();
        });

        // Tab'a tıklandığında (Bootstrap 3 için)
        $('a[data-toggle="tab"]').on('click', function (e) {
            var target = $(this).attr("href");
            $('.tab-pane').not(target).removeClass('active show').hide();
            $(target).addClass('active show').show();
        });
    });

    @if($isEdit)
    function messageFormSubmitUser(event) {
        event.preventDefault();

        // Hata sınıflarını temizle
        $('#message_subject_user').removeClass('border-danger');
        $('#message_content_user').removeClass('border-danger');

        const subject = $('#message_subject_user').val().trim();
        const message = $('#message_content_user').val().trim();

        // Validasyon kontrolleri
        if (subject === '') {
            $('#message_subject_user').focus();
            $('#message_subject_user').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                title: '{{ __('users.addresses_error_title') }}',
                text: '{{ __('users.message_error_subject') }}'
            });
            return false;
        }

        if (message === '') {
            $('#message_content_user').focus();
            $('#message_content_user').addClass('border-danger');
            Swal.fire({
                icon: 'error',
                title: '{{ __('users.addresses_error_title') }}',
                text: '{{ __('users.message_error_content') }}'
            });
            return false;
        }

        // Form verilerini hazırla
        const formData = new FormData(document.getElementById('message_form_user'));

        // saveV3.js ile kaydet
        save(formData, '{{ route('Users.sendMessage', $user->id) }}', 'message_form_user', 'submit_button_message_user', '');

        return false;
    }
    @endif
</script>
@endsection
