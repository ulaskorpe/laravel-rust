<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label"> <b>Keywords:</b></label></div>
<div class="col-12 col-md-9">

<input type="text" id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" max="255" value="<?php echo e(($post) ? $post->keywords : ''); ?>"
    class="form-control"> ( virgül ile ayırınız )
</div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/keywords.blade.php ENDPATH**/ ?>