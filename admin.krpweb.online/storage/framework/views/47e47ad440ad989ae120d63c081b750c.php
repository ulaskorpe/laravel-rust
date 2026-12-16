<?php $__env->startSection('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0"><?php echo e(__('admins.title')); ?></h3>
                <a href="<?php echo e(route('sudo.admin-create')); ?>" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> <?php echo e(__('admins.create')); ?>

                </a>
            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    <?php if(session('success')): ?>
                        <div class="alert alert-success" role="alert">
                            <?php echo e(session('success')); ?>

                        </div>
                    <?php endif; ?>

                    <?php if(session('error')): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo e(session('error')); ?>

                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table id="admins-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                 
                                    <th><?php echo e(__('admins.name')); ?></th>
                                  
                                    <th><?php echo e(__('admins.admin_code')); ?></th>
                                    <th><?php echo e(__('admins.created_at')); ?></th>
                                    <th><?php echo e(__('admins.actions')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $admins; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $admin): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                       
                                        <td><?php echo e($admin->name); ?> / <?php echo e($admin->email); ?> <br> <?php echo e($admin->phone_number ?? '-'); ?></td>
                                        
                                        <td><?php echo e($admin->admin_code); ?></td>
                                        <td><?php echo e($admin->created_at?->format('d.m.Y H:i')); ?></td>
                                        <td class="text-nowrap">
                                            <a href="<?php echo e(route('sudo.admin-edit', $admin)); ?>" class="btn btn-sm btn-success" title="<?php echo e(__('admins.edit_admin')); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?php echo e(route('sudo.admin-delete', $admin)); ?>" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="btn btn-sm btn-danger" title="<?php echo e(__('admins.delete_admin')); ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('assets/js/jquery3.7.1.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('assets/js/sweetalert2@11.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>
<script>
    function confirmDelete(event, form) {
        event.preventDefault();
        Swal.fire({
            title: '<?php echo e(__('admins.delete_confirm')); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('admins.delete_confirm_yes')); ?>',
            cancelButtonText: '<?php echo e(__('admins.delete_confirm_no')); ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#admins-table').DataTable();
    });
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/admins/admin_list.blade.php ENDPATH**/ ?>