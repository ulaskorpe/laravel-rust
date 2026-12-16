<?php
    $isAdmin = isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings;
    $updateRoute = $isAdmin ? route('customer-settings-post') : route('customers.update', $customer->id);
?>


<form class="form ml-2" id="customer-info-form" action="<?php echo e($updateRoute); ?>" method="post" onsubmit="return false;">
    <?php echo csrf_field(); ?>
    <div class="form-body">
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="customer_code"><?php echo e(__('menu.customer_code')); ?></label>
                    <input type="text" id="customer_code" value="<?php echo e($customer->customer_code); ?>" class="form-control" disabled>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="name"><?php echo e(__('menu.full_name')); ?> <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" value="<?php echo e($customer->name); ?>" class="form-control" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="company_name"><?php echo e(__('menu.company_name')); ?></label>
                    <input type="text" id="company_name" name="company_name" value="<?php echo e($customer->company_name); ?>" class="form-control">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="email"><?php echo e(__('menu.email')); ?> <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo e($customer->email); ?>" class="form-control" required>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="phone_number"><?php echo e(__('menu.phone_number')); ?> <span class="text-danger">*</span></label>
                    <input type="text" id="phone_number" name="phone_number" value="<?php echo e($customer->phone_number); ?>" class="form-control" required>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="<?php echo e((isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings) ? 'col-md-12' : 'col-md-6'); ?>">
                <div class="form-group">
                    <label for="nationality"><?php echo e(__('menu.nationality')); ?></label>
                    <select name="nationality" id="nationality" class="form-control">
                        <option value=""><?php echo e(__('menu.search_country')); ?></option>
                        <?php $__currentLoopData = $countries ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($country->id); ?>" <?php echo e((isset($customer->nationality) && $customer->nationality == $country->id) ? 'selected' : ''); ?>><?php echo e($country->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>
            
        </div>
        <?php if(false): ?>
        <div class="row">
            <div class="col-md-12">
                <div class="form-group">
                    <label><?php echo e(__('menu.services')); ?></label>
                    <?php
                        $selectedServices = $customer->services ?? [];
                    ?>
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 15px; border-radius: 4px; padding-left:50px">
                        <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="form-check mb-2 d-flex align-items-center">
                                <input class="form-check-input" type="checkbox" name="services[]" value="<?php echo e($service->id); ?>" id="service_<?php echo e($service->id); ?>" <?php echo e(in_array($service->id, $selectedServices) ? 'checked' : ''); ?>

                                style="margin-left: 0px;"
                                >
                                <label class="form-check-label ml-2 mb-0" for="service_<?php echo e($service->id); ?>">
                                    <?php echo e($service->name); ?>

                                </label>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php if($services->isEmpty()): ?>
                            <p class="text-muted">Henüz servis eklenmemiş. <a href="<?php echo e(route('services.create')); ?>">Servis eklemek için tıklayın</a></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="form-actions right" style="padding-top: 20px; margin-top: 20px; border-top: 1px solid #e0e0e0;">
        <button type="button" class="btn btn-primary" onclick="saveCustomerInfo()">
            <i class="icon-check2"></i> <?php echo e(__('menu.save')); ?>

        </button>
    </div>
</form>

<script>
    function saveCustomerInfo() {
        var formData = new FormData(document.getElementById('customer-info-form'));
        <?php if(isset($showOnlyInfoAndSettings) && $showOnlyInfoAndSettings): ?>
        save(formData, '<?php echo e(route('customer-settings-post')); ?>', '', '', '<?php echo e(route('customer-settings')); ?>');
        <?php else: ?>
        save(formData, '<?php echo e($updateRoute); ?>', '', '', '<?php echo e(route('customers.edit', $customer->id)); ?>');
        <?php endif; ?>
    }
</script>

<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/customers/tabs/info.blade.php ENDPATH**/ ?>