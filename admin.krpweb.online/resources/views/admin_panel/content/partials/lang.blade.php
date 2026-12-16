<div class="col col-md-3"><label for="{{ $field }}" class="form-control-label" ><b>DİL  :</b></label></div>
<div class="col-3 col-md-2">
@if(!empty($post))
  <input type="hidden" name="lang" id="lang" value="{{ $post->lang }}"> {{ $post->lang }}
@else
  <select name="lang" id="lang" class="form-control" onchange="getCount(this.value)">   
    @foreach($langs as $lang)
        <option value="{{ $lang }}"> {{ $lang }}</option>
    @endforeach
  </select>
@endif
</div>

