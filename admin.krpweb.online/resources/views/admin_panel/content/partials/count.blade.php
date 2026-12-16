@if($type->single == 0)

 
<div class="col col-md-3"><label for="count" class="form-control-label"> <b>Sıra   </b></label></div>
<div class="col-3 col-md-2">
    
    @if( empty($post) )
    {{-- Ekleme modu: count+1'e kadar seçenekler (yeni eklenen için +1) --}}
    <select name="count" id="count" class="form-control">
    @for($i=1;$i<=$count+1;$i++)
    <option value="{{$i}}" @if($i==$count+1) selected @endif>{{$i}}</option>
    @endfor
    </select>

    @else
    {{-- Güncelleme modu: mevcut count'a kadar seçenekler (aynısı) --}}
    <select name="count" id="count" class="form-control">
    @for($i=1;$i<=$count;$i++)
    <option value="{{$i}}" @if(isset($post['count']) && $post['count']==$i) selected @endif>{{$i}}</option>
    @endfor
    </select>

    @endif

</div>
@else
    <input type="hidden" name="count" id="count" value="1">
@endif
 