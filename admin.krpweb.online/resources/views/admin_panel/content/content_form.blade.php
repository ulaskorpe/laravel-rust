@extends("admin_panel.main_layout")

@section("css")
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.12.6/css/selectize.bootstrap3.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<style>
  .krp-content-form-card-block {
    padding-left: 50px;
    padding-right: 50px;
  }
  @media (max-width: 767.98px) {
    .krp-content-form-card-block,
    .krp-content-form-card-body {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    .krp-content-form-tab-content {
      padding-left: 0 !important;
      padding-right: 0 !important;
    }
    /* Submit: ~%50 küçük (300px -> 150px, orantılı font/padding) */
    #content-form .krp-content-form-submit {
      width: 150px !important;
      max-width: 50vw;
      font-size: 0.8rem !important;
      line-height: 1.2;
      padding: 0.35rem 0.6rem !important;
      min-height: 0;
    }
  }
</style>
@endsection

@section('content')
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 1068px;">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col" style="display: none">
                        <h3 class="mb-0">{{ isset($isUpdate) && $isUpdate ? __('content.update_content') : __('content.new_content') }}</h3>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-secondary" onclick="history.back()">{{ __('content.back') }}</button>
                    </div>
                </div>
               
            </div>
            <div class="card-body collapse in krp-content-form-card-body">
                <div class="card-block krp-content-form-card-block">
                    @if($submit)
                     
                        <form id="content-form" name="content-form"
                        action="{{route($route)}}" method="post" enctype="multipart/form-data">
                    @else
                  
                        <form id="content-form" name="content-form" onsubmit="return false"
                        action="#" method="post" enctype="multipart/form-data">
                    @endif
                        <input type="hidden" name="_token" id="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="type_id" id="form_type_id" value="{{ isset($isUpdate) && $isUpdate ? $type->id : (isset($selectedTypeId) ? $selectedTypeId : '') }}">
                        @if(isset($isUpdate) && $isUpdate && isset($post))
                            <input type="hidden" name="id" value="{{ $post->id }}">
                        @endif
                        
                        <!-- Customer session'da sabit; sadece website ve tip seçilir -->
                        @if(isset($isUpdate) && $isUpdate)
                            <!-- Update Mode: customer_id gizli (login olan kullanıcının customer_id) -->
                            <input type="hidden" name="customer_id" id="customer_id" value="{{ $selectedCustomerId }}">

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="website_id" class="form-control-label"><b>{{ __('content.website') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="website_id" id="website_id" class="form-control" disabled>
                                        @foreach($websites as $website)
                                            <option value="{{ $website->id }}" {{ $selectedWebsiteId == $website->id ? 'selected' : '' }}>
                                                {{ $website->domain }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="website_id" value="{{ $selectedWebsiteId }}">
                                </div>
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="after_process" class="form-control-label"><b>{{ __('content.after_process') }}</b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="after_process" id="after_process" class="form-control">
                                        <option value="stay">{{ __('content.stay_on_update_page') }}</option>
                                        <option value="list">{{ __('content.return_to_content_list') }}</option>
                                    </select>
                                </div>
                            </div>
                        
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="change_content_select" class="mb-0 mr-2 font-weight-bold">
                                        {{ __('content.change_content') }}:
                                    </label>
                                </div>
                                <div class="col-6 col-md-6 d-flex align-items-center">
                                    <select name="change_content_select" id="change_content_select" class="form-control" style="width: auto; min-width: 350px; max-width: 500px;">
                                        <option value="">{{ __('content.select') }}</option>
                                        @foreach($relatedPosts as $relatedPost)
                                            <option value="{{ $relatedPost->id }}">
                                                {{ $relatedPost->type->name }} - {{ $relatedPost->title }} - {{ $relatedPost->lang }}
                                            </option>
                                        @endforeach
                                    </select>
                                   
                                </div>
                                <div class="col col-md-3">
                                    <a href="{{ route('content-create') }}{{ isset($type) ? '?type_id=' . $type->id : '' }}" class="btn btn-primary ml-3">
                                        <i class="bi bi-plus-circle"></i> {{ __('content.add_new_content') }}
                                    </a>
                                </div>
                            </div>

                           
                            
                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="type_id" class="form-control-label"><b>{{ __('content.type') }} <span class="text-danger">*</span></b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <input type="text" class="form-control" value="{{ $type->name }}" disabled>
                                    <input type="hidden" name="type_id" value="{{ $type->id }}">
                                </div>
                            </div>
                        @else
                            <!-- Create Mode: customer_id her zaman session (gizli), sadece website ve tip seçilir -->
                            <input type="hidden" name="customer_id" id="customer_id" value="{{ $selectedCustomerId }}">

                            <div id="website_id_div">
                                @if($selectedCustomerId && count($websites) > 0)
                                    @include('admin_panel.content.partials.websites', ['websites' => $websites, 'selectedWebsiteId' => $selectedWebsiteId, 'isUpdate' => false, 'onchangeFunction' => 'loadTypesForCreate()'])
                                @endif
                            </div>

                            <div class="row form-group">
                                <div class="col col-md-3">
                                    <label for="after_process" class="form-control-label"><b>{{ __('content.after_process') }}</b></label>
                                </div>
                                <div class="col-12 col-md-9">
                                    <select name="after_process" id="after_process" class="form-control">
                                        <option value="stay">{{ __('content.stay_on_update_page') }}</option>
                                        <option value="list">{{ __('content.return_to_content_list') }}</option>
                                        <option value="new">{{ __('content.add_new_content') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div id="type_id_div">
                                @if(isset($types) && $selectedCustomerId && $selectedWebsiteId && count($types) > 0)
                                    <div class="row form-group">
                                        <div class="col col-md-3">
                                            <label for="type_id" class="form-control-label"><b>{{ __('content.type') }} <span class="text-danger">*</span></b></label>
                                        </div>
                                        <div class="col-12 col-md-9">
                                            <select name="type_id" id="type_id" class="form-control" onchange="loadInnerForm(this.value)">
                                                <option value="">{{ __('content.select') }}</option>
                                                @foreach($types as $typeOption)
                                                    @if($typeOption->single == 0)
                                                    <option value="{{ $typeOption->id }}" {{ (isset($selectedTypeId) && $selectedTypeId == $typeOption->id) ? 'selected' : '' }}>
                                                        {{ $typeOption->name }}
                                                    </option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if(isset($isUpdate) && $isUpdate)
                            <!-- Update Mode: Tabs -->
                            @if($type->has_images || $type->has_keywords)
                                <ul class="nav nav-tabs" role="tablist" style="margin-top: 20px;">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="form-tab" data-toggle="tab" href="#form-content" aria-controls="form-content" role="tab" aria-selected="true">
                                            {{ __('content.content') }}
                                        </a>
                                    </li>
                                    @if($type->has_images)
                                    <li class="nav-item">
                                        <a class="nav-link" id="images-tab" data-toggle="tab" href="#images-content" aria-controls="images-content" role="tab" aria-selected="false">
                                            {{ __('content.images') }}
                                        </a>
                                    </li>
                                    @endif
                                    @if($type->has_keywords)
                                    <li class="nav-item">
                                        <a class="nav-link" id="keywords-tab" data-toggle="tab" href="#keywords-content" aria-controls="keywords-content" role="tab" aria-selected="false">
                                            {{ __('content.keywords') }}
                                        </a>
                                    </li>
                                    @endif
                                </ul>
                                <div class="tab-content krp-content-form-tab-content" style="padding: 20px 10px;">
                                    <div class="tab-pane active" id="form-content" role="tabpanel" aria-labelledby="form-tab">
                                        @include('admin_panel.content.inner_form', ['type' => $type, 'fields' => $fields, 'post' => $post, 'count' => isset($count) ? $count : 0])
                                    </div>
                                    @if($type->has_images)
                                    <div class="tab-pane" id="images-content" role="tabpanel" aria-labelledby="images-tab">
                                        <div id="images-container">
                                            <p class="text-muted text-center">{{ __('content.loading') }}...</p>
                                        </div>
                                    </div>
                                    @endif
                                    @if($type->has_keywords)
                                    <div class="tab-pane" id="keywords-content" role="tabpanel" aria-labelledby="keywords-tab">
                                        <div id="keywords-container">
                                            <p class="text-muted text-center">{{ __('content.loading') }}...</p>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            @else
                                <!-- No tabs, just show form -->
                                @include('admin_panel.content.inner_form', ['type' => $type, 'fields' => $fields, 'post' => $post, 'count' => isset($count) ? $count : 0])
                            @endif
                        @else
                            <!-- Create Mode: Inner Form Container -->
                            <div id="inner_form_container"></div>
                        @endif

                        <!-- Submit Button -->
                        <div class="row form-group" id="submit_button_div" style="{{ isset($isUpdate) && $isUpdate ? '' : 'display: none;' }}">
                            <div class="col col-md-3"><label></label></div>
                            @if($submit==1)
                                <div class="col-12 col-md-9">
                                    <input type="submit" class="krp-content-form-submit" value="{{ isset($isUpdate) && $isUpdate ? __('content.update') : __('content.add') }}" onmouseover="fillblog()">
                                </div>
                            @else
                                <div class="col-12 col-md-9">
                                    <button onclick="formSubmit()" id="submit_button" class="btn btn-primary krp-content-form-submit" style="width: 300px" onmouseover="fillblog()">{{ isset($isUpdate) && $isUpdate ? __('content.update') : __('content.add') }}</button>
                                </div>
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
<script src="{{url('/assets/js/saveV3.js')}}" type="text/javascript"></script>
<script src="{{url('/robust-assets/js/core/libraries/jquery_ui/jquery-ui.min.js')}}" type="text/javascript"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/selectize.js/0.12.6/js/standalone/selectize.min.js"></script>

{{-- TinyMCE script'ini her zaman yükle - create modunda type seçildiğinde kullanılabilir olması için --}}
<script src="{{url('/robust-assets/js/plugins/editors/tinymce/tinymce.min.js')}}"></script>

<script>
// TinyMCE editör instance'ları
var tinyMCEContent = null;
var tinyMCEContent2 = null;

// Session'dan customer_id ve website_id'yi JavaScript'e aktar
var sessionCustomerId = {{ session()->get('customer_id') ?? 'null' }};
var sessionWebsiteId = {{ session()->get('website_id') ?? 'null' }};

function fillblog(){
    // TinyMCE editörlerinden içeriği al
    if (tinyMCEContent && tinymce.get('content_input')) {
        var contentHtml = tinymce.get('content_input').getContent();
        var contentInput = document.getElementById('content_input');
        if (contentInput) {
            contentInput.value = contentHtml;
        }
    }
    if (tinyMCEContent2 && tinymce.get('content_2_input')) {
        var content2Html = tinymce.get('content_2_input').getContent();
        var content2Input = document.getElementById('content_2_input');
        if (content2Input) {
            content2Input.value = content2Html;
        }
    }
}

// TinyMCE initialization fonksiyonu
function initTinyMCE(editorId) {
    if (typeof tinymce === 'undefined') {
        setTimeout(function() {
            initTinyMCE(editorId);
        }, 100);
        return;
    }
    
    // Eğer editör zaten başlatılmışsa önce kaldır
    if (tinymce.get(editorId)) {
        tinymce.get(editorId).remove();
    }
    
    // Textarea elementinin DOM'da olduğundan emin ol
    var textareaElement = document.getElementById(editorId);
    if (!textareaElement) {
        console.log('TinyMCE: Textarea bulunamadı:', editorId);
        setTimeout(function() {
            initTinyMCE(editorId);
        }, 200);
        return;
    }
    
    tinymce.init({
        selector: '#' + editorId,
        height: 400,
        menubar: false,
        base_url: '{{ url("/robust-assets/js/plugins/editors/tinymce") }}',
        suffix: '.min',
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste wordcount'
        ],
        toolbar: 'undo redo | formatselect | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code | fullscreen',
        content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
        setup: function(editor) {
            if (editorId === 'content_input') {
                tinyMCEContent = editor;
            } else if (editorId === 'content_2_input') {
                tinyMCEContent2 = editor;
            }
        }
    });
}

// Lang değiştiğinde count'u yeniden hesapla - Global fonksiyon
window.getCount = function(lang) {
    // type_id, customer_id, website_id ve lang değerlerini al
    var typeId = $('#form_type_id').val();
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer select'lerde değer yoksa session'dan al
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // Gerekli değerler yoksa işlem yapma
    if (!typeId || !customerId || !websiteId || !lang) {
        console.log('getCount: Gerekli parametreler eksik', {typeId, customerId, websiteId, lang});
        return;
    }
    
    // Count select'i kontrol et - eğer yoksa işlem yapma
    var countSelect = $('#count');
    if (countSelect.length === 0) {
        console.log('getCount: Count select bulunamadı');
        return;
    }
    
    // Backend'e istek gönder
    var url = '{{ route('get-count-for-lang') }}';
    $.get(url, {
        type_id: typeId,
        customer_id: customerId,
        website_id: websiteId,
        lang: lang
    }, function(response) {
        if (response.has_count) {
            // Count select'ini güncelle
            var currentCount = parseInt(countSelect.val()) || 1;
            var newCount = response.count;
            
            // Select'i temizle
            countSelect.empty();
            
            // Yeni seçenekleri ekle (count + 1'e kadar)
            for (var i = 1; i <= newCount + 1; i++) {
                var option = $('<option></option>')
                    .attr('value', i)
                    .text(i);
                
                // Eğer yeni eklenen için +1 ise seçili yap
                if (i === newCount + 1) {
                    option.attr('selected', 'selected');
                }
                
                countSelect.append(option);
            }
        }
    }).fail(function(xhr, status, error) {
        console.log('getCount: Count hesaplanırken hata oluştu', error, xhr.responseText);
    });
};

@if(!isset($isUpdate) || !$isUpdate)
// Liste sayfasından type_id ile gelindiyse create formda tip seçili ve inner form otomatik yüklensin
var createPageSelectedTypeId = {{ isset($selectedTypeId) && $selectedTypeId ? (int)$selectedTypeId : 'null' }};

function loadWebsitesForCreate(customerId) {
    // Öncelikle parametre olarak gelen customerId'yi kullan
    // Eğer customerId yoksa session'dan customer_id al, o da yoksa boş kabul et
    if (!customerId) {
        customerId = sessionCustomerId;
        if (!customerId) {
            $('#website_id_div').html('');
            $('#type_id_div').html('');
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
            return;
        }
    }
    
    // Route helper kullanarak doğru URL'i oluştur
    var url = '{{ route('get-websites', ['customerId' => 'CUSTOMER_ID']) }}';
    url = url.replace('CUSTOMER_ID', customerId);
    $.get(url, function(data) {
        $('#website_id_div').html(data);
        $('#type_id_div').html('');
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
        
        // Websites yüklendikten sonra onchange event'ini tekrar bağla
        $('#website_id').off('change').on('change', function() {
            loadTypesForCreate();
        });
        
        // Websites yüklendikten sonra, eğer bir website seçiliyse otomatik olarak types'ları yükle
        setTimeout(function() {
            var websiteId = $('#website_id').val();
            if (websiteId) {
                loadTypesForCreate();
            }
        }, 100);
    }).fail(function(xhr, status, error) {
        console.error('Websites yüklenirken hata oluştu:', error, xhr.responseText);
    });
}

function loadTypesForCreate() {
    // Öncelikle create sayfasındaki select'lerden değerleri al
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer create sayfasındaki select'lerde değer yoksa session'dan al
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // İkisi de null değilse types çek
    if (customerId && websiteId) {
        // Route'u dinamik olarak oluştur - base URL'i al ve customerId ile websiteId ile tamamla
        var routeBase = '{{ route('get-types', ['customerId' => 0, 'websiteId' => 0]) }}';
        var url = routeBase.replace('/0/0', '/' + customerId + '/' + websiteId);
        $.get(url, function(data) {
            $('#type_id_div').html(data);
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        }).fail(function(xhr, status, error) {
            console.error('Types yüklenirken hata oluştu:', error, 'Status:', xhr.status, 'Response:', xhr.responseText);
            $('#type_id_div').html('');
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        });
    } else {
        $('#type_id_div').html('');
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
    }
}

var currentFields = [];
var currentSubmit = {{ $submit ? 1 : 0 }};
var currentRoute = '{{ route('content-create-update-post') }}';

function loadInnerForm(typeId) {
    if (!typeId) {
        $('#inner_form_container').html('');
        $('#submit_button_div').hide();
        currentFields = [];
        return;
    }
    
    // Type ID'yi hidden input'a kaydet
    $('#form_type_id').val(typeId);
    
    // Lang değerini al
    var lang = $('#lang').val() || 'TR';
    
    // URL'i oluştur - lang parametresi ile
    // Route: /load-inner-form/{type_id}/{post_id?}/{lang?}
    var url = '{{route('content-load-inner-form', ['type_id' => 'TYPE_ID', 'post_id' => 0, 'lang' => 'LANG'])}}';
    url = url.replace('TYPE_ID', typeId).replace('LANG', lang);
    $.get(url, function(data) {
        $('#inner_form_container').html(data);
        $('#submit_button_div').show();
        
        // Fields'ları JavaScript'e aktar
        var fieldsScript = $('#inner_form_container').find('script[data-fields]');
        if (fieldsScript.length > 0) {
            currentFields = JSON.parse(fieldsScript.attr('data-fields'));
            currentSubmit = parseInt(fieldsScript.attr('data-submit')) || 0;
            currentRoute = fieldsScript.attr('data-route') || '{{ route('content-create-update-post') }}';
            
            // Type slug'ını sakla
            var typeSlug = fieldsScript.attr('data-type-slug') || '';
            if (typeSlug) {
                $('#form_type_slug').remove(); // Eğer varsa önceki hidden input'u kaldır
                $('<input>').attr({
                    type: 'hidden',
                    id: 'form_type_slug',
                    value: typeSlug
                }).appendTo('form');
            }
        }
        
        // Lang değiştiğinde getCount fonksiyonunu çağır
        setTimeout(function() {
            var lang = $('#lang').val();
            if (lang && currentFields && currentFields.indexOf('count') !== -1) {
                if (typeof window.getCount === 'function') {
                    window.getCount(lang);
                }
            }
        }, 200);
        
        // TinyMCE editörlerini başlat - inner form yüklendikten sonra
        function initTinyMCEForCreate() {
            // TinyMCE script'inin yüklendiğinden emin ol
            if (typeof tinymce === 'undefined') {
                setTimeout(initTinyMCEForCreate, 100);
                return;
            }
            
            // Önce mevcut TinyMCE editörlerini kaldır (eğer varsa)
            if (tinymce.get('content_input')) {
                tinymce.get('content_input').remove();
            }
            if (tinymce.get('content_2_input')) {
                tinymce.get('content_2_input').remove();
            }
            
            // Sonra yeni editörleri başlat
            if (currentFields && currentFields.indexOf('content') !== -1) {
                const contentTextarea = document.getElementById('content_input');
                if (contentTextarea) {
                    // Textarea'nın DOM'da olduğundan emin ol
                    setTimeout(function() {
                        initTinyMCE('content_input');
                    }, 100);
                }
            }
            
            if (currentFields && currentFields.indexOf('content_2') !== -1) {
                const content2Textarea = document.getElementById('content_2_input');
                if (content2Textarea) {
                    // Textarea'nın DOM'da olduğundan emin ol
                    setTimeout(function() {
                        initTinyMCE('content_2_input');
                    }, 100);
                }
            }
        }
        
        setTimeout(initTinyMCEForCreate, 500);
    }).fail(function(xhr) {
        var detail = '';
        if (xhr.responseJSON) {
            detail = xhr.responseJSON.error || xhr.responseJSON.message || '';
        }
        if (!detail && xhr.responseText) {
            var plain = xhr.responseText.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            detail = plain.substring(0, 800);
        }
        if (!detail) {
            detail = (xhr.status || '') + ' ' + (xhr.statusText || '');
        }
        Swal.fire({
            icon: 'error',
            title: '{{ __('content.form_load_error') }}',
            html: '<p style="text-align:left;font-size:13px;word-break:break-word;max-height:240px;overflow:auto">' +
                $('<div>').text(detail).html() + '</p>'
        });
    });
}

$(document).ready(function() {
    // Lang değiştiğinde hem inner form'u yeniden yükle hem de count'u güncelle
    // Not: getCount fonksiyonu global scope'ta tanımlı (window.getCount)
    $('#lang').on('change', function() {
        var lang = $(this).val();
        var typeId = $('#form_type_id').val();
        
        if (typeId) {
            // TinyMCE editörleri kaldır
            if (tinymce.get('content_input')) {
                tinymce.get('content_input').remove();
            }
            if (tinymce.get('content_2_input')) {
                tinymce.get('content_2_input').remove();
            }
            
            // Inner form'u yeniden yükle
            loadInnerForm(typeId);
            
            // Count'u güncelle - getCount global fonksiyon
            if (typeof window.getCount === 'function') {
                window.getCount(lang);
            }
        }
    });
    
    
    // Sayfa yüklendiğinde eğer customer_id ve website_id varsa otomatik types yükle
    // Öncelikle create sayfasındaki select'lerden kontrol et, yoksa session'dan al
    var customerId = $('#customer_id').val();
    var websiteId = $('#website_id').val();
    
    // Eğer create sayfasındaki select'lerde değer yoksa session'dan kontrol et
    if (!customerId && sessionCustomerId && sessionCustomerId !== 'null') {
        customerId = sessionCustomerId;
    }
    if (!websiteId && sessionWebsiteId && sessionWebsiteId !== 'null') {
        websiteId = sessionWebsiteId;
    }
    
    // İkisi de null değilse ve type_id_div boşsa types yükle
    // Liste sayfasından type_id ile gelindiyse type select zaten blade'de dolu, sadece inner form'u yükle
    if (createPageSelectedTypeId && $('#type_id').length && $('#type_id').val()) {
        loadInnerForm(createPageSelectedTypeId);
        return;
    }
    if (customerId && websiteId && customerId !== 'null' && websiteId !== 'null') {
        // Route'u dinamik olarak oluştur
        var routeBase = '{{ route('get-types', ['customerId' => 0, 'websiteId' => 0]) }}';
        var url = routeBase.replace('/0/0', '/' + customerId + '/' + websiteId);
        $.get(url, function(data) {
            $('#type_id_div').html(data);
            $('#inner_form_container').html('');
            $('#submit_button_div').hide();
        }).fail(function() {
            console.log('Types yüklenirken hata oluştu');
        });
    }
});
@endif

@if(isset($isUpdate) && $isUpdate)
// Update mode variables
var currentFields = @json(isset($fields) ? $fields : []);
var currentRoute = '{{ route('content-create-update-post') }}';

// Alanı (görsel / youtube vb.) sunucuda temizle — onay sonrası empty_field rotasına gider
function emptyField(id, field) {
    Swal.fire({
        title: field + ' silinecek eminmisiniz',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Evet!',
        cancelButtonText: 'Hayır'
    }).then(function (result) {
        if (result.isConfirmed) {
            var url = "{{ url('/content/empty_field') }}/" + encodeURIComponent(id) + "/" + encodeURIComponent(field);
            window.location.href = url;
        }
    });
    return false;
}

// Load images when images tab is clicked
function loadPostImages(postId) {
    var container = $('#images-container');
    var url = '{{route('post-images', ['post_id' => 'PLACEHOLDER'])}}';
    url = url.replace('PLACEHOLDER', postId);
    
    // Loading göster
    container.html('<p class="text-muted text-center">{{ __('content.loading') }}...</p>');
    
    $.get(url, function(data) {
        container.html(data);
        container.data('loaded', true);
    }).fail(function() {
        container.html('<p class="text-danger text-center">{{ __('content.load_error') }}</p>');
    });
}

// Load keywords when keywords tab is clicked
function loadPostKeywords(postId) {
    var container = $('#keywords-container');
    var url = '{{route('post-keywords', ['post_id' => 'PLACEHOLDER'])}}';
    url = url.replace('PLACEHOLDER', postId);
    
    // Loading göster
    container.html('<p class="text-muted text-center">{{ __('content.loading') }}...</p>');
    
    $.get(url, function(data) {
        container.html(data);
        container.data('loaded', true);
    }).fail(function() {
        container.html('<p class="text-danger text-center">{{ __('content.load_error') }}</p>');
    });
}

// Initialize TinyMCE editors for update mode
@if(isset($fields) && (in_array('content',$fields) || in_array('content_2',$fields)))
$(document).ready(function() {
    setTimeout(function() {
        @if(isset($fields) && in_array('content', $fields))
        const contentTextarea = document.getElementById('content_input');
        if (contentTextarea) {
            initTinyMCE('content_input');
        }
        @endif
        
        @if(isset($fields) && in_array('content_2', $fields))
        const content2Textarea = document.getElementById('content_2_input');
        if (content2Textarea) {
            initTinyMCE('content_2_input');
        }
        @endif
    }, 300);
});
@endif
@endif

// Tab functionality
$(document).ready(function() {
    $('a[data-toggle="tab"]').on('click', function (e) {
        e.preventDefault();
        var target = $(this).attr('href');
        $('.nav-tabs a').removeClass('active');
        $('.tab-pane').removeClass('active');
        $(this).addClass('active');
        $(target).addClass('active');
        
        // Submit button'u kontrol et
        if (target === '#form-content') {
            // Form tab'ı seçildiğinde submit button'u göster
            $('#submit_button_div').show();
        } else if (target === '#images-content') {
            // Images tab'ı seçildiğinde submit button'u gizle
            $('#submit_button_div').hide();
            
            // Images tab'a tıklandığında resimleri yükle
            if (typeof loadPostImages === 'function') {
                loadPostImages({{ isset($post) ? $post->id : 0 }});
            }
        } else if (target === '#keywords-content') {
            // Keywords tab'ı seçildiğinde submit button'u gizle
            $('#submit_button_div').hide();
            
            // Keywords tab'a tıklandığında keywords'leri yükle
            if (typeof loadPostKeywords === 'function') {
                loadPostKeywords({{ isset($post) ? $post->id : 0 }});
            }
        }
    });
    
    // İçerik değiştir select'i için onchange event
    $('#change_content_select').on('change', function() {
        var postId = $(this).val();
        if (postId) {
            var url = "{{ route('content-update', ':id') }}";
            url = url.replace(':id', postId);
            window.location.href = url;
        }
    });
});

@if($submit==1)
@else
async function formSubmit() {
    let error = false;
    
    // TinyMCE editörlerinden içeriği textarea'lara aktar
    fillblog();

    var $categorySelect = $('#category_id');
    if ($categorySelect.length && $categorySelect.is('select') && !$categorySelect.val()) {
        $categorySelect.focus();
        Swal.fire({
            icon: 'error',
            text: '{{ __('content.parent_post_required') }}'
        });
        return false;
    }
    
    @if(!isset($isUpdate) || !$isUpdate)
    // Validasyonlar - Create mode
    if (!$('#customer_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '{{ __('content.select_customer') }}'
        });
        return false;
    }
    
    if (!$('#website_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '{{ __('content.select_website') }}'
        });
        return false;
    }
    
    if (!$('#type_id').val()) {
        Swal.fire({
            icon: 'error',
            text: '{{ __('content.select_type') }}'
        });
        return false;
    }
    
    // Inner form'daki field'ları kontrol et
    var excludedFields = ['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill'];
    for (var i = 0; i < currentFields.length; i++) {
        var field = currentFields[i];
        if (excludedFields.indexOf(field) === -1) {
            if ($('#' + field).val() == '') {
                $('#' + field).focus();
                Swal.fire({
                    icon: 'error',
                    text: field + ' giriniz'
                });
                error = true;
                return false;
            }
        }
    }
    @else
    // Update mode: Fields validation
    var excludedFields = ['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill'];
    @if(isset($fields))
    @foreach($fields as $field)
        @if(  !in_array($field,['image','second_image','third_image','forth_image','fifth_image','tags','youtube_video','video','link','view_untill']))
        if ($('#{{$field}}').val() == '') {
            $('#{{$field}}').focus();
            Swal.fire({
                icon: 'error',
                text: '{{$field}} giriniz'
            });
            error = true;
            return false;
        }
        @endif
    @endforeach
    @endif
    @endif
    
    var formData = new FormData(document.getElementById('content-form'));
    $('#submit_button').prop('disabled', true);
    
    // save fonksiyonunun promise'ini bekleyerek response'u al
    save(formData, currentRoute, '', '').then(function(response) {
        var afterProcess = $('#after_process').val() || 'stay';
        
        @if(isset($isUpdate) && $isUpdate && isset($post))
        // Update modunda
        if (afterProcess === 'list') {
            // İçerik listesine geri dön - lang + type ile
            var typeSlug = '{{ isset($type) ? $type->slug : "" }}';
            var lang = $('#lang').val() || 'all';
            
            // Eğer type slug yoksa type_id kullan
            if (!typeSlug) {
                typeSlug = $('#form_type_id').val() || '';
            }
            
            // URL'i oluştur - type slug ve lang ile
            var url = "{{route('content-list', ['type' => 'TYPE_SLUG', 'lang' => 'LANG'])}}";
            url = url.replace('TYPE_SLUG', typeSlug).replace('LANG', lang);
            
            window.open(url, "_self");
        } else {
            // Güncelleme sonrası yenilemeden önce 3 sn bekle
            setTimeout(function () {
                location.reload();
            }, 3000);
        }
        @else
        // Create modunda
        if (afterProcess === 'list') {
            // İçerik listesine geri dön - lang + type ile
            var lang = $('#lang').val() || 'all';
            
            // Type slug'ını kullan - önce hidden input'tan kontrol et
            var typeSlug = $('#form_type_slug').val() || '';
            // Eğer type slug yoksa type_id kullan
            if (!typeSlug) {
                typeSlug = $('#form_type_id').val() || '';
            }
            
            // URL'i oluştur - type slug ve lang ile
            var url = "{{route('content-list', ['type' => 'TYPE_SLUG', 'lang' => 'LANG'])}}";
            url = url.replace('TYPE_SLUG', typeSlug).replace('LANG', lang);
            
            window.open(url, "_self");
        } else if (afterProcess === 'new') {
            // Yeni içerik ekle sayfasına dön
            var url = "{{ route('content-create') }}";
            window.location.href = url;
        } else {
            // stay_on_update_page seçiliyse oluşturulan post'un update sayfasına yönlendir
            // Swal kapandıktan sonra yönlendirme yap
            Swal.fire({
                title: 'Tebrikler',
                text: response.message || 'İçerik başarıyla oluşturuldu',
                icon: 'success',
                confirmButtonText: 'Tamamdır'
            }).then(() => {
                if (response && response.data && response.data.post_id) {
                    var updateUrl = "{{ route('content-update', ':id') }}";
                    updateUrl = updateUrl.replace(':id', response.data.post_id);
                    window.location.href = updateUrl;
                } else {
                    // Post ID yoksa sayfayı yenile
                    location.reload();
                }
            });
        }
        @endif
    }).catch(function(error) {
        // Hata durumunda butonu tekrar aktif et
        $('#submit_button').prop('disabled', false);
        console.error('Form submit hatası:', error);
    });
}
@endif
</script>
@endsection
