<?php if($type->single == 0): ?>

 
<div class="col col-md-3"><label for="count" class="form-control-label"> <b>Sıra   </b></label></div>
<div class="col-3 col-md-2">
    
    <?php if( empty($post) ): ?>
    
    <select name="count" id="count" class="form-control">
    <?php for($i=1;$i<=$count+1;$i++): ?>
    <option value="<?php echo e($i); ?>" <?php if($i==$count+1): ?> selected <?php endif; ?>><?php echo e($i); ?></option>
    <?php endfor; ?>
    </select>

    <?php else: ?>
    
    <select name="count" id="count" class="form-control">
    <?php for($i=1;$i<=$count;$i++): ?>
    <option value="<?php echo e($i); ?>" <?php if(isset($post['count']) && $post['count']==$i): ?> selected <?php endif; ?>><?php echo e($i); ?></option>
    <?php endfor; ?>
    </select>

    <?php endif; ?>

</div>
<?php else: ?>
    <input type="hidden" name="count" id="count" value="1">
<?php endif; ?>
 <?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/count.blade.php ENDPATH**/ ?>