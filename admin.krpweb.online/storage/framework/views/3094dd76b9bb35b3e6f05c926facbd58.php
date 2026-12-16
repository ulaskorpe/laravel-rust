<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label" ><b>DİL  :</b></label></div>
<div class="col-3 col-md-2">
<?php if(!empty($post)): ?>
  <input type="hidden" name="lang" id="lang" value="<?php echo e($post->lang); ?>"> <?php echo e($post->lang); ?>

<?php else: ?>
  <select name="lang" id="lang" class="form-control" onchange="getCount(this.value)">   
    <?php $__currentLoopData = $langs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($lang); ?>"> <?php echo e($lang); ?></option>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </select>
<?php endif; ?>
</div>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/lang.blade.php ENDPATH**/ ?>