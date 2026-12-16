@php
    $parentType = $parentType ?? null;
    $parentPosts = $parentPosts ?? collect();
@endphp
@if($parentType)
    <div class="row form-group">
        @include('admin_panel.content.partials.parent_post_select', ['parentType' => $parentType, 'parentPosts' => $parentPosts, 'post' => $post ?? null])
    </div>
@endif

@foreach($fields as $field)
    <div class="row form-group">
  
            @include("admin_panel.content.partials.".$field, ['field' => $field, 'post' => $post, 'type' => $type, 'count' => isset($count) ? $count : 0])
       
    </div>
@endforeach


<script data-fields="{{ json_encode($fields) }}" data-submit="{{ $submit ? 1 : 0 }}" data-route="{{ route($route) }}" data-type-slug="{{ isset($type) ? $type->slug : '' }}"></script>

<script>
// Resim önizleme fonksiyonları
@if(in_array('image',$fields))
function previewImageFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic').show();
                $('#preview_image').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
@endif

@if(in_array('second_image',$fields))
function previewImageFile2(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage2');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic2').show();
                $('#preview_second_image').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
@endif

@if(in_array('third_image',$fields))
function previewImageFile3(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage3');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic3').show();
                $('#preview_third_image').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
@endif

@if(in_array('forth_image',$fields))
function previewImageFile4(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage4');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic4').show();
                $('#preview_forth_image').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
@endif

@if(in_array('fifth_image',$fields))
function previewImageFile5(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('previewImage5');
            if (previewImg) {
                previewImg.src = e.target.result;
                $('#preview_pic5').show();
                $('#preview_fifth_image').hide();
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
@endif
</script>


