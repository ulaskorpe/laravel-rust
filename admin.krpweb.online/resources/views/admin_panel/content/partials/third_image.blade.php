<div class="col col-md-3"><label for="file-input" class=" form-control-label"><b>Görsel #3</b>
</label></div>
<div class="col-12 col-md-9"><input type="file" id="third_image" name="third_image"
class="form-control-file" onchange="previewImageFile3(this)">


<div class="row" id="preview_pic3" style="display: none">
   <div class="col col-md-3"></div>
   <div class="col-12 col-md-9">
       <img id="previewImage3" src="#" alt="Preview Image-3"
           style="max-width: 200px">
   </div>
</div>
@php
    $thirdMediaId = $post->third_image ?? null;
@endphp
@if($thirdMediaId !== null && $thirdMediaId !== '')
<div class="row" id="preview_third_image" >
    <div class="col col-md-3"></div>
    <div class="col-12 col-md-9">
        @if(is_numeric($thirdMediaId))
            @php
                $imageUrl = \App\Http\Controllers\MediaController::getImageServerFileUrl((int) $thirdMediaId, false)
                    ?? route('media.show', ['id' => (int) $thirdMediaId]);
                $proxyUrl = route('media.show', ['id' => (int) $thirdMediaId]);
            @endphp
            <img id="" src="{{ $imageUrl }}" alt=" "
                style="max-width: 200px" onerror="this.onerror=null;this.src='{{ $proxyUrl }}'"><br>
        @else
            <img id="" src="{{ url('post_images/'.$thirdMediaId) }}" alt=" "
                style="max-width: 200px"><br>
        @endif
            <a href="#" onclick="return emptyField('{{$post->id}}','{{$field}}')"
                class="btn btn-primary w-[200px]"  style="width: 300px"  >{{$field}} Sil</a>
    </div>
</div>
@else
<div class="row" id="preview_third_image" ></div>


 @endif
</div>
