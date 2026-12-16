@extends('admin_panel.main_layout')

@section('css')
<style>
  .krp-website-edit-card-block {
    padding-left: 30px;
    padding-right: 30px;
  }
  @media (max-width: 767.98px) {
    .krp-website-edit-card-block,
    .krp-website-edit-card-body {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    .krp-website-edit-tab-content {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
  }
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0">{{ __('menu.edit_website') }}</h3>

            </div>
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
                            <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" aria-controls="info" role="tab" aria-selected="true">{{ __('menu.info') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="contact-tab" data-toggle="tab" href="#contact" aria-controls="contact" role="tab" aria-selected="false">{{ __('menu.contact_info') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="social-tab" data-toggle="tab" href="#social" aria-controls="social" role="tab" aria-selected="false">{{ __('menu.social_media') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="seo-tab" data-toggle="tab" href="#seo" aria-controls="seo" role="tab" aria-selected="false">{{ __('menu.seo_info') }}</a>
                        </li>
                        <li class="nav-item" style="display:none">
                            <a class="nav-link" id="components-tab" data-toggle="tab" href="#components" aria-controls="components" role="tab" aria-selected="false">{{ __('menu.components') }}</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="status-tab" data-toggle="tab" href="#status" aria-controls="status" role="tab" aria-selected="false">{{ __('menu.site_status') }}</a>
                        </li>
                    </ul>
                    <div class="tab-content krp-website-edit-tab-content" style="padding: 20px 10px;">
                        <div class="tab-pane active" id="info" role="tabpanel" aria-labelledby="info-tab">
                            @include('admin_panel.websites.tabs.info', ['website' => $website, 'submit' => $submit ?? false])
                        </div>
                        <div class="tab-pane" id="contact" role="tabpanel" aria-labelledby="contact-tab">
                            @include('admin_panel.websites.tabs.contact', ['isCreate' => false, 'website' => $website, 'submit' => $submit ?? false])
                        </div>
                        <div class="tab-pane" id="social" role="tabpanel" aria-labelledby="social-tab">
                            @include('admin_panel.websites.tabs.social', ['isCreate' => false, 'website' => $website, 'submit' => $submit ?? false])
                        </div>
                        <div class="tab-pane" id="seo" role="tabpanel" aria-labelledby="seo-tab">
                            @include('admin_panel.websites.tabs.seo', ['isCreate' => false, 'website' => $website, 'submit' => $submit ?? false])
                        </div>
                        <div class="tab-pane" id="components" role="tabpanel" aria-labelledby="components-tab">
                            @include('admin_panel.websites.tabs.components', ['isCreate' => false, 'website' => $website, 'components' => $components ?? []])
                        </div>
                        <div class="tab-pane" id="status" role="tabpanel" aria-labelledby="status-tab">
                            @include('admin_panel.websites.tabs.status', ['isCreate' => false, 'website' => $website])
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
<script src="{{ url('assets/js/jquery-ui.min.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/sweetalert2@11.js') }}" type="text/javascript"></script>
@if($submit ?? false && ($submit == 1))
@else
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
@endif
<script>
    // Tüm tab fonksiyonlarını burada tanımla - jQuery yüklendikten sonra
    $(document).ready(function() {
        // saveV3.js yüklendiğinden emin ol
        if (typeof save === 'undefined') {
            console.warn('save fonksiyonu henüz yüklenmedi, tekrar denenecek...');
        }
    });

    window.saveWebsiteComponents = function() {
        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            return;
        }
        var formData = new FormData(document.getElementById('website-components-form'));
        @if(isset($website))
        save(formData, '{{ route('websites.update', $website->id) }}', '', '', '{{ route('websites.edit', $website->id) }}');
        @else
        save(formData, '{{ route('websites.store') }}', '', '', '{{ route('dashboard') }}');
        @endif
    };

    window.selectAllComponents = function() {
        $('input[name="component_list[]"]').prop('checked', true);
    };

    window.deselectAllComponents = function() {
        $('input[name="component_list[]"]').prop('checked', false);
    };


    function resetWebsiteInfoButton() {
        $('#save-website-info-btn').prop('disabled', false);
        $('#save-website-info-icon').show();
        $('#save-website-info-text').show();
        $('#save-website-info-loading').hide();
    }


    // Status tab fonksiyonları - status.blade.php içinde tanımlı
    // saveWebsiteStatus fonksiyonu status.blade.php içinde tanımlı ve override edilmemeli

    function openPreviewImageModal(imgId) {
        const img = document.getElementById(imgId);
        if (img && img.src) {
            openImageModal(img.src);
        }
    }
</script>
@endsection
