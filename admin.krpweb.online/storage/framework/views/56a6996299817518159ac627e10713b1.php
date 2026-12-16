<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label"> <b><?php echo e(__('content.prologue')); ?></b></label></div>
<div class="col-12 col-md-9">

    <textarea  id="<?php echo e($field); ?>" name="<?php echo e($field); ?>"  class="form-control" > <?php echo e(($post) ? $post->prologue : ''); ?></textarea>

</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/prologue.blade.php ENDPATH**/ ?>