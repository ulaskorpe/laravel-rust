
<?php if(count($newsletters) > 0): ?>
<div class="row" id="recipients-grid">
    <div class="col-12 mb-2">
         
    </div>
    <?php $__currentLoopData = $newsletters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $newsletter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="col-6 col-md-3 mb-3">
        <div class="border rounded p-2 bg-light recipient-box h-100">
            <label class="form-check mb-0 d-block cursor-pointer" for="cb_<?php echo e($newsletter->id); ?>">
                <input type="checkbox" name="sent_ids[]" value="<?php echo e($newsletter->id); ?>" checked class="form-check-input recipient-cb" id="cb_<?php echo e($newsletter->id); ?>">
                <span class="form-check-label d-block small text-break pt-1">
                    <?php echo e($newsletter->name ?: '-'); ?><br>
                    <span class="text-muted"><?php echo e($newsletter->email); ?></span>
                </span>
            </label>
        </div>
    </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php else: ?>
<div data-recipients-empty="1"></div>
<?php endif; ?>
<?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/newsletter/partials/recipients_list.blade.php ENDPATH**/ ?>