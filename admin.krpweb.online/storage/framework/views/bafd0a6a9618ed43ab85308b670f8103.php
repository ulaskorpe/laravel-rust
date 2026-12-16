<?php if($type['single']==0): ?>
<div class="row form-group">
<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label"> <b>Anasayfada göster :</b></label></div>
<div class="col-12 col-md-1">
    <?php if(!empty($post)): ?>
    <input type="checkbox" id="show_home" name="show_home" class="form-control" value="13" <?php echo e(($post->show_home) ? 'checked' : ''); ?>>
    <?php else: ?>
    <input type="checkbox" id="show_home" name="show_home" class="form-control" value="13"  checked>
    <?php endif; ?>

</div>
</div>
<?php else: ?>
    <input type="hidden"  id="show_home" name="show_home" value="13">

<?php endif; ?>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/show_home.blade.php ENDPATH**/ ?>