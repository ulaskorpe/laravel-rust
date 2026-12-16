{{-- view_untill: yayın/görüntülenme bitiş zamanı (posts.view_untill) --}}
<div class="col col-md-3"><label for="{{ $field }}" class="form-control-label"><b>Görüntülenme bitiş tarihi</b></label></div>
<div class="col-12 col-md-9">
    <input type="datetime-local"
           id="{{ $field }}"
           name="{{ $field }}"
           class="form-control"
           value="{{ ($post && $post->view_untill) ? $post->view_untill->format('Y-m-d\TH:i') : '' }}">
    <small class="form-text text-muted">Boş bırakılırsa süre sınırı uygulanmaz.</small>
</div>
