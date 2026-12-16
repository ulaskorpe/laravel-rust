<div class="col col-md-3"><label for="file-input" class=" form-control-label"><b>Görsel #5</b>
</label></div>
<div class="col-12 col-md-9"><input type="file" id="fifth_image" name="fifth_image"
class="form-control-file" onchange="previewImageFile5(this)">


<div class="row" id="preview_pic5" style="display: none">
   <div class="col col-md-3"></div>
   <div class="col-12 col-md-9">
       <img id="previewImage5" src="#" alt="Preview Image-5"
           style="max-width: 200px">
   </div>
</div>
@php
    $fifthMediaId = $post->fifth_image ?? null;
@endphp
@if($fifthMediaId !== null && $fifthMediaId !== '')
<div class="row" id="preview_fifth_image" >
    <div class="col col-md-3"></div>
    <div class="col-12 col-md-9">
        @if(is_numeric($fifthMediaId))
            @php
                $imageUrl = \App\Http\Controllers\MediaController::getImageServerFileUrl((int) $fifthMediaId, false)
                    ?? route('media.show', ['id' => (int) $fifthMediaId]);
                $proxyUrl = route('media.show', ['id' => (int) $fifthMediaId]);
            @endphp
            <img id="" src="{{ $imageUrl }}" alt=" "
                style="max-width: 200px" onerror="this.onerror=null;this.src='{{ $proxyUrl }}'">
        @else
            <img id="" src="{{ url('post_images/'.$fifthMediaId) }}" alt=" "
                style="max-width: 200px">
        @endif
            <br>
            <a href="#" onclick="return emptyField('{{$post->id}}','{{$field}}')"
                class="btn btn-primary w-[200px]"  style="width: 300px"  >{{$field}} Sil</a>
    </div>
</div>
@else
<div class="row" id="preview_fifth_image" ></div>


 @endif
</div>
