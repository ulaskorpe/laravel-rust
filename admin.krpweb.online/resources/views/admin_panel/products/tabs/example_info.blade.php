<form id="info-form" action="#" method="POST" enctype="multipart/form-data" onsubmit="return false;">
    @csrf
    @method('PUT')
    <input type="hidden" name="id" value="{{ $product->id }}">

<!-- Ekleyen Kullanıcı Bilgisi -->
@if($product->user)
<div class="row form-group mb-4" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px;">
    <div class="col-12">
        <h6 class="mb-3"><b>Ekleyen Kullanıcı</b></h6>
        <div class="row">
            <div class="col-md-3">
                @if($product->user->avatar)
                    <img src="{{ asset('files/users/'.$product->user->id.'/200h'.$product->user->avatar) }}" alt="Kullanıcı Avatar" class="img-thumbnail" style="max-width: 100px; max-height: 100px;">
                @else
                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 100px; height: 100px; border-radius: 5px;">
                        <i class="fa fa-user fa-3x"></i>
                    </div>
                @endif
            </div>
            <div class="col-md-9">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td style="width: 150px;"><b>Ad Soyad:</b></td>
                        <td>{{ $product->user->name ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><b>Kullanıcı Adı:</b></td>
                        <td>{{ $product->user->username ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><b>E-posta:</b></td>
                        <td>{{ $product->user->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><b>Telefon:</b></td>
                        <td>{{ $product->user->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td><b>Eklenme Tarihi:</b></td>
                        <td>{{ $product->created_at ? $product->created_at->format('d.m.Y H:i') : '-' }}</td>
                    </tr>
                    @if($product->user && $product->user->id)
                    <tr>
                        <td><b>İşlemler:</b></td>
                        <td>
                            <a href="{{ route('Users.edit', $product->user->id) }}" class="btn btn-sm btn-primary" target="_blank">
                                <i class="fa fa-user"></i> Kullanıcıyı Görüntüle
                            </a>
                        </td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row form-group">
    <div class="col col-md-3">
        <label for="title" class="form-control-label"><b>Başlık</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $product->title) }}" required>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="slug" class="form-control-label"><b>Slug</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="hidden" name="slug" id="slug" class="form-control" value="{{ old('slug', $product->slug) }}" required>
        {{ $product->slug }}
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="selected_category_id" class="form-control-label"><b>Kategori</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="hidden" name="selected_category_id" id="selected_category_id" value="{{ old('selected_category_id', $product->category_id ?? 0) }}">
        <div id="cats_div"></div>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="prologue" class="form-control-label"><b>Ön Yazı</b></label>
    </div>
    <div class="col-12 col-md-9">
        <textarea name="prologue" id="prologue" rows="3" class="form-control" placeholder="Kısa açıklama">{{ old('prologue', $product->prologue) }}</textarea>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="product" class="form-control-label"><b>Açıklama</b></label>
    </div>
    <div class="col-12 col-md-9">
        <textarea name="product" id="product" class="form-control richtext" style="height: 300px">{{ old('product', $product_txt) }}</textarea>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="start_price" class="form-control-label"><b>Başlangıç Fiyatı</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="number" name="start_price" id="start_price" class="form-control" step="0.01" value="{{ old('start_price', $product->start_price) }}" required>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="buy_now_price" class="form-control-label"><b>Satın Al Fiyatı</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="number" name="buy_now_price" id="buy_now_price" class="form-control" step="0.01" value="{{ old('buy_now_price', $product->buy_now_price) }}" placeholder="Opsiyonel">
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="bid_price" class="form-control-label"><b>Teklif Fiyatı</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="number" name="bid_price" id="bid_price" class="form-control" step="0.01" value="{{ old('bid_price', $product->bid_price) }}" placeholder="Opsiyonel">
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="youtube_link" class="form-control-label"><b>YouTube Link</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="text" name="youtube_link" id="youtube_link" class="form-control" value="{{ old('youtube_link', $product->youtube_link) }}" placeholder="https://www.youtube.com/watch?v=..." onchange="updateYouTubeThumbnail()">
        @if(!empty($product->youtube_link))
            @php
                $youtubeId = \App\Http\Controllers\Helpers\GeneralHelper::makeYouTube($product->youtube_link);
            @endphp
            @if($youtubeId)
                <div class="mt-2" id="youtube-thumbnail-container">
                    <span class="d-block mb-1">YouTube Video Thumbnail:</span>
                    <img src="https://img.youtube.com/vi/{{ $youtubeId }}/hqdefault.jpg" alt="YouTube Thumbnail" class="img-thumbnail" style="max-width: 320px; max-height: 180px; cursor: pointer;" onclick="window.open('{{ $product->youtube_link }}', '_blank')">
                </div>
            @endif
        @endif
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label for="icon" class="form-control-label"><b>Ürün Resmi</b></label>
    </div>
    <div class="col-12 col-md-9">
        <input type="file" name="icon" id="icon" class="form-control" accept="image/png,image/jpeg,image/jpg">
        <small class="form-text text-muted">jpg, jpeg veya png formatında bir görsel yükleyebilirsiniz. Boş bırakırsanız mevcut resim korunur.</small>
        @if($product->icon)
            <div class="mt-2" id="current-image">
                <span class="d-block mb-1">Mevcut Resim:</span>
                <img src="{{ asset('files/products/'.$product->slug.'/100h'.$product->icon) }}" alt="Ürün Resmi" class="img-thumbnail" style="max-height: 200px;">
            </div>
        @endif
        <div class="mt-2" id="preview_pic" style="display: none;">
            <span class="d-block mb-1">Yeni Resim Önizleme:</span>
            <img id="previewImage" src="#" alt="Preview Image" class="img-thumbnail" style="max-height: 200px;">
        </div>
    </div>
</div>

<div class="row form-group">
    <div class="col col-md-3">
        <label class="form-control-label"><b>Doğrulama</b></label>
    </div>
    <div class="col-12 col-md-9">
        <label class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" name="verified" value="1" {{ old('verified', $product->verified) ? 'checked' : '' }}>
            <span class="custom-control-indicator"></span>
            <span class="custom-control-description">Ürünü doğrula</span>
        </label>
    </div>
</div>

<div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
    <button type="button" class="btn btn-primary" onclick="infoFormSubmit()" id="submit_button_info">
        <span id="submit_text_info">Kaydet</span>
        <span id="submit_loading_info" style="display: none;">
            <i class="icon-spinner icon-spin"></i> Kaydediliyor...
        </span>
    </button>
</div>
</form>

<script src="{{url('/richtexteditor/rte.js')}}" type="text/javascript"></script>
<script src="{{url('/richtexteditor/plugins/all_plugins.js')}}" type="text/javascript"></script>
<script src="{{url('/assets/js/categories2.js')}}" type="text/javascript"></script>
<script>
var editorProductInstance = null;

document.addEventListener('DOMContentLoaded', function () {
    const productTextarea = document.getElementById('product');
    if (productTextarea) {
        editorProductInstance = new RichTextEditor(productTextarea);
    }
    
    // Kategori seçimini başlat
    @if($product->category_id)
        select_cats({{ $product->category_id }}, 'product', 0);
    @else
        select_cats(0, 'product', 0);
    @endif
    
    // Ürün resmi önizleme
    const iconInput = document.getElementById('icon');
    const previewPic = document.getElementById('preview_pic');
    const previewImage = document.getElementById('previewImage');
    const currentImage = document.getElementById('current-image');
    
    if (iconInput) {
        iconInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            
            if (!file) {
                if (previewPic) previewPic.style.display = 'none';
                if (currentImage) currentImage.style.display = 'block';
                return;
            }
            
            // Dosya tipini kontrol et
            if (!file.type.match('image.*')) {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: 'Lütfen bir resim dosyası seçin.'
                });
                iconInput.value = '';
                return;
            }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                if (previewImage) {
                    previewImage.src = e.target.result;
                }
                if (previewPic) {
                    previewPic.style.display = 'block';
                }
                if (currentImage) {
                    currentImage.style.display = 'none';
                }
            };
            reader.onerror = function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Hata!',
                    text: 'Dosya okunurken bir hata oluştu.'
                });
            };
            reader.readAsDataURL(file);
        });
    }
});

function infoFormSubmit() {
    // Hata sınıflarını temizle
    $('#title').removeClass('border-danger');
    $('#slug').removeClass('border-danger');
    $('#selected_category_id').removeClass('border-danger');
    $('#start_price').removeClass('border-danger');
    
    const title = $('#title').val().trim();
    const slug = $('#slug').val().trim();
    const categoryId = $('#selected_category_id').val();
    const startPrice = $('#start_price').val();
    
    // Validasyon kontrolleri
    if (title === '') {
        $('#title').focus();
        $('#title').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Başlık alanı zorunludur.'
        });
        return false;
    }
    
    if (slug === '') {
        $('#slug').focus();
        $('#slug').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Slug alanı zorunludur.'
        });
        return false;
    }
    
    if (categoryId === '') {
        $('#selected_category_id').focus();
        $('#selected_category_id').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Kategori seçimi zorunludur.'
        });
        return false;
    }
    
    if (startPrice === '' || parseFloat(startPrice) <= 0) {
        $('#start_price').focus();
        $('#start_price').addClass('border-danger');
        Swal.fire({
            icon: 'error',
            title: 'Hata!',
            text: 'Geçerli bir başlangıç fiyatı giriniz.'
        });
        return false;
    }
    
    // Editor içeriğini senkronize et
    if (editorProductInstance) {
        editorProductInstance.syncToTextarea();
    }
    
    // Form verilerini hazırla ve gönder
    const formData = new FormData(document.getElementById('info-form'));
    const route = '{{ route('Products.update', $product->id) }}';
    save(formData, route, 'info-form', 'submit_button_info', 'reload');
    return false;
}

function updateYouTubeThumbnail() {
    const youtubeLink = $('#youtube_link').val().trim();
    const container = $('#youtube-thumbnail-container');
    
    if (youtubeLink === '') {
        container.hide();
        return;
    }
    
    // YouTube video ID'sini çıkar
    let videoId = '';
    const urlPatterns = [
        /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([^&\n?#]+)/,
        /youtube\.com\/watch\?.*v=([^&\n?#]+)/
    ];
    
    for (let pattern of urlPatterns) {
        const match = youtubeLink.match(pattern);
        if (match && match[1]) {
            videoId = match[1];
            break;
        }
    }
    
    if (videoId) {
        const thumbnailUrl = 'https://img.youtube.com/vi/' + videoId + '/hqdefault.jpg';
        const thumbnailHtml = '<span class="d-block mb-1">YouTube Video Thumbnail:</span>' +
            '<img src="' + thumbnailUrl + '" alt="YouTube Thumbnail" class="img-thumbnail" style="max-width: 320px; max-height: 180px; cursor: pointer;" onclick="window.open(\'' + youtubeLink + '\', \'_blank\')">';
        
        if (container.length) {
            container.html(thumbnailHtml).show();
        } else {
            $('#youtube_link').after('<div class="mt-2" id="youtube-thumbnail-container">' + thumbnailHtml + '</div>');
        }
    } else {
        container.hide();
    }
}
</script>

