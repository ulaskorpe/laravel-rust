
<form class="form ml-2" id="website-status-form" action="{{ $isCreate ? route('websites.store') : route('websites.update-status', $website->id) }}" method="post" enctype="multipart/form-data" onsubmit="return false;">
    @csrf
    @if(!$isCreate)
        @method('POST')
    @endif
    @if($isCreate)
        <input type="hidden" name="customer_id" value="{{ $customerId ?? '' }}">
    @endif
    <input type="hidden" name="domain" value="{{ !$isCreate ? $website->domain : '' }}">
    <input type="hidden" name="template_id" value="{{ !$isCreate ? $website->template_id : '' }}">

    @php
        $suspendData = $website->suspend_data ?? config('app.suspend_data');
        $languageArray = config('app.language_array', ['TR', 'EN']);
        $underConstruction = $suspendData['under_construction'] ?? ['status' => false, 'banner' => null, 'text' => []];
        $suspend = $suspendData['suspend'] ?? ['status' => false, 'banner' => null, 'text' => []];
        $imageServerToken = env('IMAGE_SERVER_TOKEN');

        // Status kontrolleri - checkbox'ın başlangıç durumunu belirlemek için (görünürlük JavaScript ile kontrol edilecek)
        $underConstructionStatus = old('suspend_data.under_construction.status', $underConstruction['status'] ?? false);
        $underConstructionShow = ($underConstructionStatus === 1 || $underConstructionStatus === true || $underConstructionStatus === '1');

        $suspendStatus = old('suspend_data.suspend.status', $suspend['status'] ?? false);
        $suspendShow = ($suspendStatus === 1 || $suspendStatus === true || $suspendStatus === '1');

        // Exception My IP checkbox kontrolü - eğer exception_id dizisinde kullanıcı IP'si varsa checked olmalı
        $userIp = request()->ip();
        $exceptionIds = $suspendData['exception_id'] ?? [];
        $exceptionMyIpChecked = false;
        if (is_array($exceptionIds) && in_array($userIp, $exceptionIds)) {
            $exceptionMyIpChecked = true;
        }
    @endphp

    <div class="form-body ">
        <h4>{{ __('menu.under_construction') }}</h4>
        <div class="row">
            <div class="col-md-12 ml-5">
                <div class="form-group">
                    <div class="form-check form-switch">

                        <label class="form-check-label" for="under_construction_status">{{ __('menu.under_construction_active') }}</label>


                        <input class="form-check-input" style="margin-left: 100px;"
                         type="checkbox" name="suspend_data[under_construction][status]" id="under_construction_status" value="1" {{ $underConstructionShow ? 'checked' : '' }} >
                    </div>
                </div>
            </div>
        </div>


            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label for="under_construction_banner">{{ __('menu.banner_image') }}</label>
                        <input type="file" id="under_construction_banner" name="under_construction_banner" class="form-control" accept="image/*" onchange="previewImage(this, 'under_construction_preview')">
                        @if(isset($underConstruction['banner']) && $underConstruction['banner'])
                            <input type="hidden" id="under_construction_banner_id" value="{{ $underConstruction['banner'] }}">
                        @endif
                        @if(isset($underConstruction['banner']) && $underConstruction['banner'])
                            <div id="under_construction_current" style="margin-top: 10px;">
                                <div class="text-center" style="padding: 20px;">
                                    <i class="bi bi-hourglass-split" style="font-size: 24px;"></i>
                                    <p class="text-muted small mt-2">{{ __('menu.banner_loading') }}</p>
                                </div>
                            </div>
                        @endif
                        <div id="under_construction_preview" style="display: none; margin-top: 10px;">
                            <img id="under_construction_preview_img" src="" alt="{{ __('menu.preview') }}" style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; padding: 5px; cursor: pointer;" onclick="openPreviewImageModal('under_construction_preview_img')" title="{{ __('menu.click_to_enlarge') }}">
                            <p class="text-muted small">{{ __('menu.new_banner_preview') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            @foreach($languageArray as $lang)
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label for="under_construction_text_{{ $lang }}">{{ __('menu.text') }} ({{ $lang }})</label>
                        <textarea id="under_construction_text_{{ $lang }}" name="suspend_data[under_construction][text][{{ $lang }}]" class="form-control" rows="3">{{ old('suspend_data.under_construction.text.' . $lang, $underConstruction['text'][$lang] ?? '') }}</textarea>
                    </div>
                </div>
            </div>
            @endforeach


        <hr style="margin: 30px 0;">

        {{-- Suspend kısmı gizlendi - her zaman false olarak ayarlanacak --}}
        <div style="display: none;">
            <h4>{{ __('menu.suspend') }}</h4>
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <div class="form-check form-switch">
                            <label class="form-check-label" for="suspend_status">{{ __('menu.suspend_active') }}</label>
                            <input class="form-check-input" style="margin-left: 100px;" type="checkbox" name="suspend_data[suspend][status]" id="suspend_status" value="0">
                        </div>
                    </div>
                </div>
            </div>

            <div id="suspend_fields">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="suspend_banner">{{ __('menu.banner_image') }}</label>
                            <input type="file" id="suspend_banner" name="suspend_banner" class="form-control" accept="image/*" onchange="previewImage(this, 'suspend_preview')">
                            @if(isset($suspend['banner']) && $suspend['banner'])
                                <input type="hidden" id="suspend_banner_id" value="{{ $suspend['banner'] }}">
                            @endif
                            @if(isset($suspend['banner']) && $suspend['banner'])
                                <div id="suspend_current" style="margin-top: 10px;">
                                    <div class="text-center" style="padding: 20px;">
                                        <i class="bi bi-hourglass-split" style="font-size: 24px;"></i>
                                        <p class="text-muted small mt-2">{{ __('menu.banner_loading') }}</p>
                                    </div>
                                </div>
                            @endif
                            <div id="suspend_preview" style="display: none; margin-top: 10px;">
                                <img id="suspend_preview_img" src="" alt="{{ __('menu.preview') }}" style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; padding: 5px; cursor: pointer;" onclick="openPreviewImageModal('suspend_preview_img')" title="{{ __('menu.click_to_enlarge') }}">
                                <p class="text-muted small">{{ __('menu.new_banner_preview') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                @foreach($languageArray as $lang)
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="suspend_text_{{ $lang }}">{{ __('menu.text') }} ({{ $lang }})</label>
                            <textarea id="suspend_text_{{ $lang }}" name="suspend_data[suspend][text][{{ $lang }}]" class="form-control" rows="3">{{ old('suspend_data.suspend.text.' . $lang, $suspend['text'][$lang] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <hr style="margin: 30px 0;">

        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <div class="form-check form-switch">
                        <label class="form-check-label" for="exception_my_ip">{{ __('menu.exception_my_ip') }}</label>
                        <input class="form-check-input" style="margin-left: 100px;" type="checkbox" name="exception_my_ip" id="exception_my_ip" value="1" {{ $exceptionMyIpChecked ? 'checked' : '' }}>
                    </div>
                    <small class="form-text text-muted">{{ __('menu.exception_my_ip_help') }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" id="save-status-btn" class="btn btn-primary" onclick="saveWebsiteStatus()">
            <i class="icon-check2" id="save-status-icon"></i>
            <span id="save-status-text">{{ __('menu.save') }}</span>
            <span id="save-status-loading" style="display: none;">
                <i class="fa fa-spinner fa-spin"></i> {{ __('profile.saving') }}
            </span>
        </button>
    </div>
</form>
<script src="{{ url('assets/js/jquery3.7.1.js') }}" type="text/javascript"></script>
<script src="{{ url('assets/js/saveV3.js') }}" type="text/javascript"></script>
<script>
    function toggleStatusFields(field) {
        // Checkbox'ın durumunu kontrol et
        var checkbox = document.getElementById(field + '_status');
        var fieldsDiv = document.getElementById(field + '_fields');

        if (checkbox && fieldsDiv) {
            // Checkbox işaretliyse alanları göster, değilse gizle
            if (checkbox.checked) {
          //      fieldsDiv.style.display = 'block';
            } else {
            //    fieldsDiv.style.display = 'none';
            }
        }
    }
    // Banner resimlerini IMAGE_SERVER'dan AJAX ile yükle (global function)
    window.loadBannerImages = function() {
        var imageServer = '{{ config("app.image_server") ?: env("IMAGE_SERVER") }}';
        imageServer = imageServer.replace(/\/$/, ''); // Sonundaki slash'ı kaldır

        // Under Construction Banner
        var underConstructionBannerId = $('#under_construction_banner_id').val();
        if (underConstructionBannerId) {
            var thumbUrl = imageServer + '/get-files/' + underConstructionBannerId;
            var originalUrl = imageServer + '/get-files/' + underConstructionBannerId + '?original=1';

            var img = $('<img>')
                .attr('src', thumbUrl)
                .attr('alt', 'Mevcut Banner')
                .attr('data-image-id', underConstructionBannerId)
                .attr('data-thumb-url', thumbUrl)
                .attr('data-original-url', originalUrl)
                .attr('data-retry-count', '0')
                .css({
                    'max-width': '300px',
                    'max-height': '200px',
                    'border': '1px solid #ddd',
                    'padding': '5px',
                    'cursor': 'pointer'
                })
                .attr('onclick', 'openImageModal(' + underConstructionBannerId + ')')
                .attr('title', 'Resme tıklayarak büyütün')
                .on('error', function() {
                    handleBannerImageError(this);
                });

            var currentDiv = $('#under_construction_current');
            currentDiv.html(img);
            currentDiv.append('<p class="text-muted small">Mevcut Banner (Büyütmek için tıklayın)</p>');
        }

        // Suspend Banner
        var suspendBannerId = $('#suspend_banner_id').val();
        if (suspendBannerId) {
            var thumbUrl = imageServer + '/get-files/' + suspendBannerId;
            var originalUrl = imageServer + '/get-files/' + suspendBannerId + '?original=1';

            var img = $('<img>')
                .attr('src', thumbUrl)
                .attr('alt', 'Mevcut Banner')
                .attr('data-image-id', suspendBannerId)
                .attr('data-thumb-url', thumbUrl)
                .attr('data-original-url', originalUrl)
                .attr('data-retry-count', '0')
                .css({
                    'max-width': '300px',
                    'max-height': '200px',
                    'border': '1px solid #ddd',
                    'padding': '5px',
                    'cursor': 'pointer'
                })
                .attr('onclick', 'openImageModal(' + suspendBannerId + ')')
                .attr('title', 'Resme tıklayarak büyütün')
                .on('error', function() {
                    handleBannerImageError(this);
                });

            var currentDiv = $('#suspend_current');
            currentDiv.html(img);
            currentDiv.append('<p class="text-muted small">Mevcut Banner (Büyütmek için tıklayın)</p>');
        }
    }

    // Banner resim yükleme hatası handler - maksimum 2 kere dener
    function handleBannerImageError(img) {
        // Önce onerror'u kaldır ki sonsuz döngüye girmesin
        $(img).off('error');

        var retryCount = parseInt($(img).attr('data-retry-count') || '0');

        if (retryCount >= 2) {
            // 2 kere denendi, artık deneme
            console.log('Banner resmi yüklenemedi, maksimum deneme sayısına ulaşıldı:', $(img).attr('data-thumb-url'));
            $(img).attr('src', 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E');
            return;
        }

        // Retry count'u artır
        retryCount++;
        $(img).attr('data-retry-count', retryCount);

        // Orijinal URL'i dene
        var originalUrl = $(img).attr('data-original-url');
        if (originalUrl && retryCount === 1) {
            console.log('Thumbnail yüklenemedi, orijinal deneniyor:', originalUrl);
            // Yeni bir error handler ekle, ama sadece bir kere daha denesin
            $(img).on('error', function() {
                $(img).off('error');
                console.log('Orijinal resim de yüklenemedi');
                $(img).attr('src', 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E');
            });
            $(img).attr('src', originalUrl);
        } else {
            // İkinci denemede de başarısız olursa durdur
            console.log('Banner resmi yüklenemedi, deneme sayısı:', retryCount);
            $(img).attr('src', 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="200" height="200"%3E%3Crect fill="%23ddd" width="200" height="200"/%3E%3Ctext fill="%23999" font-family="sans-serif" font-size="14" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3EResim yüklenemedi%3C/text%3E%3C/svg%3E');
        }
    }

    // Sayfa yüklendiğinde banner resimlerini yükle ve status alanlarını kontrol et
    $(document).ready(function() {
        loadBannerImages();



    });

    // Preview image fonksiyonu - sadece preview gösterir, upload yapmaz
    function previewImage(input, previewId) {
        var preview = document.getElementById(previewId);
        var previewImg = document.getElementById(previewId + '_img');
        var currentId = previewId.replace('_preview', '_current');
        var current = document.getElementById(currentId);

        if (input.files && input.files[0]) {
            var reader = new FileReader();

            reader.onload = function(e) {
                if (previewImg) {
                    previewImg.src = e.target.result;
                }
                if (preview) {
                    preview.style.display = 'block';
                }
                // Eski resmi gizle
                if (current) {
                    current.style.display = 'none';
                }
            };

            reader.readAsDataURL(input.files[0]);
        } else {
            if (preview) {
                preview.style.display = 'none';
            }
            if (current) {
                current.style.display = 'block';
            }
        }
    }

    // Site durum formu kaydetme fonksiyonu - backend'de banner'lar yüklenecek
    window.saveWebsiteStatus = function() {
        // Butonu disabled yap ve loading göster
        $('#save-status-btn').prop('disabled', true);
        $('#save-status-icon').hide();
        $('#save-status-text').hide();
        $('#save-status-loading').show();

        var form = document.getElementById('website-status-form');
        if (!form) {
            console.error('website-status-form bulunamadı');
            resetStatusButton();
            return;
        }

        var formData = new FormData(form);

        // saveV3.js kullanarak gönder
        if (typeof save === 'undefined') {
            console.error('save fonksiyonu yüklenmemiş');
            resetStatusButton();
            return;
        }


        save(formData, '{{ route('websites.update-status', $website->id) }}', '', 'save-status-btn', '').then(function() {
            // Başarılı olduğunda butonu reset et ve banner'ları yeniden yükle
            resetStatusButton();
            if (typeof loadBannerImages === 'function') {
                loadBannerImages();
            }
            // Preview'ları gizle
            $('#under_construction_preview').hide();
            $('#suspend_preview').hide();
            // Input'ları temizle
            $('#under_construction_banner').val('');
            $('#suspend_banner').val('');
        }).catch(function() {
            // Hata durumunda butonu reset et
            resetStatusButton();
        });

    };

    function resetStatusButton() {
        $('#save-status-btn').prop('disabled', false);
        $('#save-status-icon').show();
        $('#save-status-text').show();
        $('#save-status-loading').hide();
    }
</script>
