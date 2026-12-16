<?php $__env->startSection("css"); ?>


<link rel="stylesheet" type="text/css" href="<?php echo e(url('/robust-assets/css/dataTables.bootstrap5.min.css')); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>

<div class="row match-height">
    <div class="col-md-12">


        <div class="card" style="min-height: 1068px;">


            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="row"  >
                    <div class="col-md-6" >
                      <h1> <?php echo e(__('menu.user_messages')); ?></h1>
                    </div>
                    <div class="col-md-5" >
                    </div>
                    <div class="col-1 col-md-1">


                    </div>
                    <div class="col-1 d-flex flex-row-reverse">



                    </div>

                </div>



            </div>
            <div class="card-body collapse in">
                <div class="card-block">
                    <table id="example" class="table table-striped table-bordered">
                        <thead>
                            <tr>

                                <th><?php echo e(__('menu.sender')); ?></th>

                              
                                <th><?php echo e(__('menu.read')); ?></th>
                                <th><?php echo e(__('menu.creation_date')); ?></th>
                                <th>#</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>

                                    <td><?php echo e($post['name_surname']); ?>

                                                <br>
                                                <?php echo e($post['email']); ?><br><?php echo e($post['phone']); ?>


                                    </td>

                                    
                                    <td>

                                        <?php if($post['is_read']): ?>
                                        <i class="bi bi-check-circle-fill"></i>
                                            <?php if($post['reply_text']): ?>
                                            <br>( <?php echo e(__('menu.replied')); ?> )
                                            <?php endif; ?>

                                        <?php else: ?>

                                        <i class="bi bi-x-circle-fill"></i>
                                        <?php endif; ?>

                                    </td>



                                    <td><?php echo e(\Carbon\Carbon::parse($post->created_at)->format('d.m.Y H:i')); ?>   </td>

                                    <td  >
                                        <button class="btn btn-sm btn-info" title="<?php echo e(__('menu.view')); ?>" onclick="viewMessage(<?php echo e($post->id); ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="jsgrid-button jsgrid-edit-button btn btn-sm btn-success" title="<?php echo e(__('menu.edit')); ?>" onclick="updateItem(<?php echo e($post->id); ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <button class="jsgrid-button jsgrid-delete-button btn btn-sm btn-danger" title="<?php echo e(__('menu.delete')); ?>" onclick="deleteContent(<?php echo e($post->id); ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>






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

<!-- Mesaj Görüntüleme Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-labelledby="messageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageModalLabel"><?php echo e(__('menu.message_detail')); ?></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered">
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.sender')); ?>:</strong></td>
                        <td id="modal_name_surname"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.email')); ?>:</strong></td>
                        <td id="modal_email"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.phone')); ?>:</strong></td>
                        <td id="modal_phone"></td>
                    </tr>
                    <tr id="modal_customer_row" style="display: none;">
                        <td style="width: 20%"><strong><?php echo e(__('menu.customer')); ?>:</strong></td>
                        <td id="modal_customer"></td>
                    </tr>
                    <tr id="modal_website_row" style="display: none;">
                        <td style="width: 20%"><strong><?php echo e(__('menu.websites')); ?>:</strong></td>
                        <td id="modal_website"></td>
                    </tr>
                    <tr id="modal_treatment_row" style="display: none;">
                        <td style="width: 20%"><strong><?php echo e(__('menu.treatment')); ?>:</strong></td>
                        <td id="modal_treatment"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.message')); ?> :</strong></td>
                        <td id="modal_message" style="white-space: pre-wrap;"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.used_form')); ?>:</strong></td>
                        <td id="modal_used_form"></td>
                    </tr>
                    <tr>
                        <td style="width: 20%"><strong><?php echo e(__('menu.creation_date')); ?>:</strong></td>
                        <td id="modal_created_at"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo e(__('menu.close')); ?></button>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script src="<?php echo e(url('/robust-assets/js/jquery.dataTables.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/dataTables.bootstrap5.min.js')); ?>" type="text/javascript"></script>

<script src="<?php echo e(url('/assets/js/saveV3.js')); ?>" type="text/javascript"></script>


    <!-- /build-->
<script>


    $(document).ready(function () {

        $('#example').DataTable();

    });



    // Mesaj verilerini saklamak için
    var messagesData = {
        <?php $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo e($post->id); ?>: {
            name_surname: <?php echo json_encode($post->name_surname ?? '', 15, 512) ?>,
            email: <?php echo json_encode($post->email ?? '', 15, 512) ?>,
            phone: <?php echo json_encode($post->phone ?? '', 15, 512) ?>,
            message: <?php echo json_encode($post->message ?? '', 15, 512) ?>,
            used_form: <?php echo json_encode($post->used_form ?? '', 15, 512) ?>,
            created_at: <?php echo json_encode(\Carbon\Carbon::parse($post->created_at)->format('d.m.Y H:i'), 15, 512) ?>,
            customer_name: <?php echo json_encode($post->customer ? $post->customer->name : null, 15, 512) ?>,
            website_domain: <?php echo json_encode($post->website ? $post->website->domain : null, 15, 512) ?>
        },
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    };

    function viewMessage(id){
        var message = messagesData[id];
        if(message){
            $('#modal_name_surname').text(message.name_surname || '-');
            $('#modal_email').text(message.email || '-');
            $('#modal_phone').text(message.phone || '-');
            $('#modal_message').text(message.message || '-');
            $('#modal_used_form').text(message.used_form || '-');
            $('#modal_created_at').text(message.created_at);
            
            if(message.customer_name){
                $('#modal_customer').text(message.customer_name);
                $('#modal_customer_row').show();
            } else {
                $('#modal_customer_row').hide();
            }
            
            if(message.website_domain){
                $('#modal_website').text(message.website_domain);
                $('#modal_website_row').show();
            } else {
                $('#modal_website_row').hide();
            }
            
            $('#modal_treatment_row').hide();
            
            // Contact kaydını okundu işaretle (customer_id backend'de session ile kontrol edilir)
            $.ajax({
                url: "<?php echo e(route('admin-messages-mark-read', '')); ?>/" + id,
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || $('#_token').val(),
                    'Accept': 'application/json'
                },
                success: function() {
                    // Tabloda bu satırın okundu ikonunu güncelle
                    $('#example').find('button[onclick*="viewMessage(' + id + ')"]').closest('tr').find('td:eq(1)').html('<i class="bi bi-check-circle-fill"></i>');
                }
            });
            
            setTimeout(function() {
                if (typeof $.fn.modal !== 'undefined') {
                    $('#messageModal').modal('show');
                } else {
                    showModal();
                }
            }, 100);
        }
    }
    
    // Modal'ı manuel olarak göster
    function showModal() {
        $('#messageModal').css('display', 'block');
        $('#messageModal').addClass('show');
        $('body').addClass('modal-open');
        $('.modal-backdrop').remove();
        $('body').append('<div class="modal-backdrop fade show"></div>');
    }
    
    // Modal'ı kapat
    function closeModal() {
        if (typeof $.fn.modal !== 'undefined') {
            $('#messageModal').modal('hide');
        } else {
            $('#messageModal').removeClass('show');
            $('#messageModal').css('display', 'none');
            $('body').removeClass('modal-open');
            $('.modal-backdrop').remove();
        }
    }
    
    // Modal kapatma işlevi
    $(document).on('click', '#messageModal .close, #messageModal [data-dismiss="modal"], .modal-backdrop', function() {
        closeModal();
    });

    function updateItem(id){
        window.open("<?php echo e(route('admin-messages-detail', '')); ?>/"+id,"_self");
    }


    function deleteContent(id){
            Swal.fire({
            title: '<?php echo e(__('menu.message_delete_confirm')); ?>',

            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: '<?php echo e(__('menu.yes')); ?>',
            cancelButtonText: '<?php echo e(__('menu.no')); ?>'
        }).then((result) => {
            // If confirmed
            if (result.isConfirmed) {
                window.open("<?php echo e(route('admin-messages-delete', '')); ?>/"+id,"_self");
            }
        });
        }
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/messages.blade.php ENDPATH**/ ?>