<div class="row form-group">
    <div class="col col-md-3">
        <label for="website_id" class="form-control-label"><b><?php echo e(__('content.website')); ?> <span class="text-danger">*</span></b></label>
    </div>
    <div class="col-12 col-md-9">
        <select name="website_id" id="website_id" class="form-control" required <?php echo e((isset($isUpdate) && $isUpdate) ? 'disabled' : ''); ?> onchange="<?php echo e(isset($onchangeFunction) ? $onchangeFunction : 'loadTypes()'); ?>">
            <option value=""><?php echo e(__('content.select_website_option')); ?></option>
            <?php $__currentLoopData = $websites; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $website): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($website->id); ?>" <?php echo e(old('website_id', $selectedWebsiteId ?? null) == $website->id ? 'selected' : ''); ?>>
                    <?php echo e($website->domain); ?>

                </option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php if(isset($isUpdate) && $isUpdate && isset($selectedWebsiteId)): ?>
            <input type="hidden" name="website_id" value="<?php echo e($selectedWebsiteId); ?>">
        <?php endif; ?>
    </div>
</div>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/websites.blade.php ENDPATH**/ ?>