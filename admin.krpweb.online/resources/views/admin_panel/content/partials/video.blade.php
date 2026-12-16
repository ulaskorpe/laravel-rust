
<div class="col col-md-3"><label for="video" class="form-control-label"><b>Video</b></label></div>
<div class="col-12 col-md-9">
    <input type="text" name="video" id="video" class="form-control" value="{{ old('video', isset($post) ? ($post->video ?? '') : '') }}" autocomplete="off">
</div>
