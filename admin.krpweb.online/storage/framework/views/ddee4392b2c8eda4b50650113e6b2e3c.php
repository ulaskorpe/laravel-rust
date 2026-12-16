<div class="row form-group">

    <div class="col col-md-12">
        <label for="content" class=" form-control-label"><b><?php echo e(__('content.content_field')); ?></b></label>
    </div>



    <div class="col col-md-12  pl-2 pr-2">
        <textarea name="content" id="content_input" class="tinymce-content" rows="10">
           <?php
               echo ($post) ? $post->content : ''
           ?>
        </textarea>
    </div>
        </div>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/content.blade.php ENDPATH**/ ?>