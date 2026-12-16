<form class="form ml-2" id="website-components-form" action="<?php echo e($isCreate ? route('websites.store') : route('websites.update', $website->id)); ?>" method="post" onsubmit="return false;">
    <?php echo csrf_field(); ?>
    <?php if(!$isCreate): ?>
        <?php echo method_field('POST'); ?>
    <?php endif; ?>
    <?php if($isCreate): ?>
        <input type="hidden" name="customer_id" value="<?php echo e($customerId ?? ''); ?>">
    <?php endif; ?>
    <input type="hidden" name="domain" value="<?php echo e(!$isCreate ? $website->domain : ''); ?>">
    <input type="hidden" name="template_id" value="<?php echo e(!$isCreate ? $website->template_id : ''); ?>">
    
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label><strong><?php echo e(__('menu.website_components')); ?></strong></label>
                    <div class="mt-2">
                        <button type="button" class="btn btn-sm btn-success" onclick="selectAllComponents()"><?php echo e(__('menu.select_all')); ?></button>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="deselectAllComponents()"><?php echo e(__('menu.deselect_all')); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <?php
                    $selectedComponents = !$isCreate && $website->component_list ? $website->component_list : [];
                ?>
                <?php if(count($components) > 0): ?>
                    <div class="row">
                        <?php $__currentLoopData = $components; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $component): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-md-4 mb-3">
                                <div class="form-check ml-3">&nbsp; 
                                    <input class="form-check-input" type="checkbox" 
                                           name="component_list[]" 
                                           value="<?php echo e($component->id); ?>" 
                                           id="component_<?php echo e($component->id); ?>"
                                           <?php echo e(in_array($component->slug, $selectedComponents) ? 'checked' : ''); ?>>
                                    <label class="form-check-label" for="component_<?php echo e($component->id); ?>">
                                        <strong><?php echo e($component->name); ?></strong>
                                        <?php if($component->description): ?>
                                            <br><small class="text-muted"><?php echo e(\Illuminate\Support\Str::limit($component->description, 80)); ?></small>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <?php echo e(__('menu.no_components')); ?>

                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="saveWebsiteComponents()">
            <i class="icon-check2"></i> <?php echo e(__('menu.save')); ?>

        </button>
    </div>
</form>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/websites/tabs/components.blade.php ENDPATH**/ ?>