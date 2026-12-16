@extends('admin_panel.main_layout')

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">
                    {{ $isEdit ? 'Yönetici Güncelle' : 'Yeni Yönetici Oluştur' }}
                </h3>
                <a href="{{ route('sudo.admin-list') }}" class="btn btn-secondary">Geri Dön</a>
            </div>
            <div class="card-body collapse in">
                <div class="card-block" style="padding-left: 50px;padding-right: 50px;">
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
                            <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" aria-controls="info" role="tab" aria-selected="true">
                                <i class="icon-head"></i> {{ __('admins.personal_info') }}
                            </a>
                        </li>
                        @if(isset($isEdit) && $isEdit && isset($admin) && $admin->id)
                        <li class="nav-item">
                            <a class="nav-link" id="password-tab-btn" data-toggle="tab" href="#password-tab" aria-controls="password-tab" role="tab" aria-selected="false">
                                <i class="icon-lock2"></i> {{ __('admins.update_password') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="ban-tab" data-toggle="tab" href="#ban" aria-controls="ban" role="tab" aria-selected="false">
                                <i class="icon-ban"></i> {{ __('admins.ban_status') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="message-tab" data-toggle="tab" href="#message" aria-controls="message" role="tab" aria-selected="false">
                                <i class="icon-envelop"></i> {{ __('admins.send_message') }}
                            </a>
                        </li>
                        @endif
                    </ul>
                    <div class="tab-content" style="padding: 20px 10px;">
                        <div class="tab-pane active" id="info" role="tabpanel" aria-labelledby="info-tab">
                            @include('admin_panel.admins.tabs.info')
                        </div>
                        @if(isset($isEdit) && $isEdit && isset($admin) && $admin->id)
                        <div class="tab-pane" id="password-tab" role="tabpanel" aria-labelledby="password-tab">
                            @include('admin_panel.admins.tabs.password')
                        </div>
                        <div class="tab-pane" id="ban" role="tabpanel" aria-labelledby="ban-tab">
                            @include('admin_panel.admins.tabs.ban')
                        </div>
                        <div class="tab-pane" id="message" role="tabpanel" aria-labelledby="message-tab">
                            @include('admin_panel.admins.tabs.message')
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
    // Bootstrap tab functionality - jQuery ve Bootstrap zaten main_layout'da yükleniyor
    $(document).ready(function() {
        // Bootstrap tab fonksiyonunun yüklendiğini kontrol et
        if (typeof $.fn.tab !== 'undefined') {
            // Tab click handler - Bootstrap 3/4 için
            $('a[data-toggle="tab"]').on('click', function (e) {
                e.preventDefault();
                var target = $(this).attr('href');
                // Tab'ı göster
                $('.nav-tabs a[href="' + target + '"]').tab('show');
            });
        } else {
            // Fallback: Manuel tab değiştirme
            $('a[data-toggle="tab"]').on('click', function (e) {
                e.preventDefault();
                var target = $(this).attr('href');
                
                // Tüm tab'ları gizle
                $('.tab-pane').removeClass('active');
                $('.nav-tabs a').removeClass('active');
                
                // Seçili tab'ı göster
                $(target).addClass('active');
                $(this).addClass('active');
            });
        }
    });
</script>
@endsection