<div class="row">
@foreach($images as $img)
<div class="col-md-3 mt-3">
    <div class="card">
        <a href="#" data-toggle="modal" data-target="#mediumModal" onclick="show_image('image',{{$img->id}})">
            <img src="{{url('/files/categories/'.$img->category()->first()->slug.'/200'.$img->image)}}" class="card-img-top" style="height: 200px; object-fit: cover;"/>
        </a>
        <div class="card-body p-2">
            <select name="" id="" class="form-control form-control-sm" onchange="bring_images({{$img->id}},this.value)">
                @for($i=$count;$i>0;$i--)
                 <option value="{{$i}}" @if($i==$img->rank) selected @endif>{{$i}}</option>
                @endfor
            </select>
            <button type="button" class="btn btn-sm btn-danger btn-block mt-2" onclick="deleteImage({{$img->id}})">
                <i class="bi bi-trash"></i> Sil
            </button>
        </div>
    </div>
</div>
@endforeach
</div>

