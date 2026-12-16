<?php
    $parentType = $parentType ?? null;
    $parentPosts = $parentPosts ?? collect();
?>
<?php if($parentType): ?>
    <div class="row form-group">
        <?php echo $__env->make('admin_panel.content.partials.parent_post_select', ['parentType' => $parentType, 'parentPosts' => $parentPosts, 'post' => $post ?? null], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>
<?php endif; ?>

<?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="row form-group">
  
            <?php echo $__env->make("admin_panel.content.partials.".$field, ['field' => $field, 'post' => $post, 'type' => $type, 'count' => isset($count) ? $count : 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
       
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>


<script data-fields="<?php echo e(json_encode($fields)); ?>" data-submit="<?php echo e($submit ? 1 : 0); ?>" data-route="<?php echo e(route($route)); ?>" data-type-slug="<?php echo e(isset($type) ? $type->slug : ''); ?>"></script>

<script>
// Resim önizleme fonksiyonları
<?php if(in_array('image',$fields)): ?>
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
<?php endif; ?>

<?php if(in_array('second_image',$fields)): ?>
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
<?php endif; ?>

<?php if(in_array('third_image',$fields)): ?>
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
<?php endif; ?>

<?php if(in_array('forth_image',$fields)): ?>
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
<?php endif; ?>

<?php if(in_array('fifth_image',$fields)): ?>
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
<?php endif; ?>
</script>


<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/inner_form.blade.php ENDPATH**/ ?>