<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label"> <b><?php echo e(__('content.second_title')); ?></b></label></div>
<div class="col-12 col-md-9">

<input type="text" id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" value="<?php echo e(($post) ? $post->$field : ''); ?>"
    class="form-control">
</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/second_title.blade.php ENDPATH**/ ?>