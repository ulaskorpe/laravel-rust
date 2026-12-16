<div class="col col-md-3"><label for="file-input" class=" form-control-label"><b>Görsel #4</b>
</label></div>
<div class="col-12 col-md-9"><input type="file" id="forth_image" name="forth_image"
class="form-control-file" onchange="previewImageFile4(this)">


<div class="row" id="preview_pic4" style="display: none">
   <div class="col col-md-3"></div>
   <div class="col-12 col-md-9">
       <img id="previewImage4" src="#" alt="Preview Image-3"
           style="max-width: 200px">
   </div>
</div>
@php
    $forthMediaId = $post->forth_image ?? null;
@endphp
@if($forthMediaId !== null && $forthMediaId !== '')
<div class="row" id="preview_forth_image" >
    <div class="col col-md-3"></div>
    <div class="col-12 col-md-9">
        @if(is_numeric($forthMediaId))
            @php
                $imageUrl = \App\Http\Controllers\MediaController::getImageServerFileUrl((int) $forthMediaId, false)
                    ?? route('media.show', ['id' => (int) $forthMediaId]);
                $proxyUrl = route('media.show', ['id' => (int) $forthMediaId]);
            @endphp
            <img id="" src="{{ $imageUrl }}" alt=""
                style="max-width: 200px" onerror="this.onerror=null;this.src='{{ $proxyUrl }}'">
        @else
            <img id="" src="{{ url('post_images/'.$forthMediaId) }}" alt=""
                style="max-width: 200px">
        @endif
            <br>
            <a href="#" onclick="return emptyField('{{$post->id}}','{{$field}}')"
                class="btn btn-primary w-[200px]"  style="width: 300px"  >{{$field}} Sil</a>
    </div>
</div>
@else
<div class="row" id="preview_forth_image" ></div>


 @endif
</div>
