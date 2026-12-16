<div class="row form-group"> 
    <div class="col col-md-3"><label for="select" class=" form-control-label"><b>Kategori</b></label></div>
    @if(!empty($selected_category))
    <input type="hidden" name="selected_category_id" id="selected_category_id" value="{{$selected_category['id']}}">
    <div class="col-md-9 ">

         @foreach($up_categories as $category)
         <select name="cat_select" id="cat_select" class="form-control" onchange="select_cats(this.value,{{$show}},0,null)" style="margin-bottom:10px">
                <option value="0">seçiniz</option>
            @foreach($category[0] as $item)
            
                @php 
                 $selected  = ($item['id'] == $category['selected']) ? "selected":"";
                @endphp
               
                    <option value="{{$item['id']}}" {{$selected}}>{{$item['name']}}</option>
                    
            @endforeach
        </select>
         @endforeach
       


@if(count($sub_categories['categories'])>0)

    
   
<select name="cat_select" id="cat_select" class="form-control" onchange="select_cats(this.value,{{$show}},0,null)" style="margin-bottom:10px">
    <option value="0">seçiniz</option>
    @foreach($sub_categories['categories'] as $cat)
        <option value="{{$cat['id']}}">{{$cat['name']}} </option>
     @endforeach
</select>


@if($show) 
<div class="form-group" style="margin-top: 10px;">
    <label for="count" class="form-control-label"><b>{{ __('category.count') }}</b></label>
    <select name="count" id="count" class="form-control" >
        @php
            // Count select'i için: seçilen kategorinin alt kategorilerinin toplam sayısı (mevcut kategori dahil)
            $countCount = $rank_count ?? count($sub_categories['categories']);
            $currentCount = $current_rank ?? 0;
            // Update işlemi ise (current_rank > 0), count'a +1 ekleme, sadece mevcut count kadar
            // Create işlemi ise (current_rank == 0), count+1 ekle
            $maxCount = ($currentCount > 0) ? $countCount : ($countCount + 1);
        @endphp
        @for($i = $maxCount; $i > 0; $i--)
            <option value="{{$i}}" {{ ($currentCount > 0 && $i == $currentCount) ? 'selected' : '' }}>{{$i}}</option>
        @endfor
    </select>
    <small class="form-text text-muted">{{ __('category.count_help') }}</small>
</div>
@endif


@else
@if($show)
<div class="form-group" style="margin-top: 10px;">
    <label for="count" class="form-control-label"><b>{{ __('category.count') }}</b></label>
    <select name="count" id="count" class="form-control" >
        @php
            $currentCount = $current_rank ?? 0;
        @endphp
        <option value="1" {{ ($currentCount == 1) ? 'selected' : '' }}>1</option>
    </select>
    <small class="form-text text-muted">{{ __('category.count_help') }}</small>
</div>
 
@endif
@endif
    </div>


</div>
</div>


    @else
    <input type="hidden" name="selected_category_id" id="selected_category_id" value="0">
    
        <div class="col-12 col-md-9  ">
            <select name="cat_select" id="cat_select" class="form-control" onchange="select_cats(this.value,{{$show}},0,null)" style="margin-bottom:10px">
                <option value="0">seçiniz</option>
                @foreach($up_categories['categories'] as $cat)
                    <option value="{{$cat['id']}}">{{$cat['name']}}</option>
                 @endforeach
            </select>
       
    
   @if($show)
        <div class="form-group" style="margin-top: 10px;">
            <label for="count" class="form-control-label"><b>{{ __('category.count') }}</b></label>
            @php
                $currentCount = $current_rank ?? 0;
                // Update işlemi ise (current_rank > 0), count'a +1 ekleme, sadece mevcut count kadar
                // Create işlemi ise (current_rank == 0), count+1 ekle
                $maxCount = ($currentCount > 0) ? $count : ($count + 1);
            @endphp
            <select name="count" id="count" class="form-control"  >
               @for($i = $maxCount; $i > 0; $i--)
               <option value="{{$i}}" {{ ($currentCount > 0 && $i == $currentCount) ? 'selected' : '' }}>{{$i}}</option>
               @endfor
            </select>
            <small class="form-text text-muted">{{ __('category.count_help') }}</small>
        </div>
            @endif
        </div>
 
    @endif

