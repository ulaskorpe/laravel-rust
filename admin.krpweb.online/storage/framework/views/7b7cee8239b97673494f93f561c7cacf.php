<?php $__env->startSection('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row match-height">
    <div class="col-md-12">
        <div class="card" style="min-height: 600px;">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="mb-0"><?php echo e(__('users.title')); ?></h3>
                <a href="<?php echo e(route('Users.create')); ?>" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> <?php echo e(__('users.create')); ?>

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
                        <table id="users-table" class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th> </th>
                                    <th><?php echo e(__('users.name')); ?></th>
                                    <th><?php echo e(__('users.email')); ?></th>
                                    <th><?php echo e(__('users.created_at')); ?></th>
                                    <th><?php echo e(__('users.actions')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td>
<?php if($user->avatar && $user->avatar > 0): ?>
                                             
<img src="<?php echo e(config('app.image_server')); ?>/get-file/<?php echo e($user->avatar); ?>"
                                                     alt="<?php echo e($user->name); ?>"
                                                     class="rounded-circle"
                                                     style="width: 40px; height: 40px; object-fit: cover;"
                                                     onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'%3E%3Crect width=\'40\' height=\'40\' fill=\'%23ddd\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23999\'%3E<?php echo e(substr($user->name, 0, 1)); ?>%3C/text%3E%3C/svg%3E';">
                                            <?php else: ?>
                                            <i class="bi bi-person" style="font-size: 20px;"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo e($user->name); ?><br><?php echo e($user->username ?? '-'); ?></td>

                                        <td><?php echo e($user->email); ?><br><?php echo e($user->phone_number ?? '-'); ?></td>

                                        <td><?php echo e($user->created_at?->format('d.m.Y')); ?></td>
                                        <td class="text-nowrap">
                                            <a href="<?php echo e(route('Users.edit', $user)); ?>" class="btn btn-sm btn-success" title="<?php echo e(__('users.edit_user')); ?>">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="<?php echo e(route('Users.destroy', $user)); ?>" method="POST" class="d-inline" onsubmit="return confirmDelete(event, this);">
                                                <?php echo csrf_field(); ?>
                                                <?php echo method_field('DELETE'); ?>
                                                <button type="submit" class="btn btn-sm btn-danger" title="<?php echo e(__('users.delete_user')); ?>">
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
            title: '<?php echo e(__('users.delete_confirm')); ?>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('users.delete_confirm_yes')); ?>',
            cancelButtonText: '<?php echo e(__('users.delete_confirm_no')); ?>'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    }

    $(document).ready(function () {
        $('#users-table').DataTable();
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/users/user_list.blade.php ENDPATH**/ ?>