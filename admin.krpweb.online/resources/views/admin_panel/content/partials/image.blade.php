
    <div class="col col-md-3"><label for="file-input" class=" form-control-label"><b>Görsel #1</b>
             </label></div>
    <div class="col-12 col-md-9"><input type="file" id="image" name="image"
            class="form-control-file" onchange="previewImageFile(this)">


            <div class="row" id="preview_pic" style="display: none">
                <div class="col col-md-3"></div>
                <div class="col-12 col-md-9">
                    <img id="previewImage" src="#" alt="Preview Image"
                        style="max-width: 200px">
                </div>
            </div>
            @php
                $coverMediaId = $post->image ?? null;
            @endphp
            @if($coverMediaId !== null && $coverMediaId !== '')
            <div class="row" id="preview_image" >
                <div class="col col-md-3"></div>
                <div class="col-12 col-md-9">
                    @if(is_numeric($coverMediaId))
                        @php
                            // IMAGE_SERVER media id: token ile get-files (diğer görsellerle aynı)
                            $imageUrl = \App\Http\Controllers\MediaController::getImageServerFileUrl((int) $coverMediaId, false)
                                ?? route('media.show', ['id' => (int) $coverMediaId]);
                            $proxyUrl = route('media.show', ['id' => (int) $coverMediaId]);
                        @endphp
                        <img id="" src="{{ $imageUrl }}" alt=" "
                            style="max-width: 200px" onerror="this.onerror=null;this.src='{{ $proxyUrl }}'">
                    @else
                        <img id="" src="{{ url('post_images/'.$coverMediaId) }}" alt=" "
                            style="max-width: 200px">
                    @endif

                        <br>
                        <a href="#" onclick="return emptyField('{{$post->id}}','{{$field}}')"
                            class="btn btn-primary w-[200px]"  style="width: 300px"  >{{$field}} Sil</a>
                </div>
            </div>
            @else
            <div class="row" id="preview_image" ></div>


             @endif
        </div>


