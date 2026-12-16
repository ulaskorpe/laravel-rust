
    <div class="col col-md-3"><label for="file-input" class=" form-control-label"><b>Görsel #1</b>
             </label></div>
    <div class="col-12 col-md-9"><input type="file" id="image" name="image"
            class="form-control-file" onchange="previewImageFile(this)">


            <div class="row" id="preview_pic" style="display: none">
                <div class="col col-md-3"></div>
                <div class="col-12 col-md-9">
                    <img id="previewImage" src="#" alt="Preview Image"
                        style="max-width: 200px">
                </div>
            </div>
            <?php
                $coverMediaId = $post->image ?? null;
            ?>
            <?php if($coverMediaId !== null && $coverMediaId !== ''): ?>
            <div class="row" id="preview_image" >
                <div class="col col-md-3"></div>
                <div class="col-12 col-md-9">
                    <?php if(is_numeric($coverMediaId)): ?>
                        <?php
                            // IMAGE_SERVER media id: token ile get-files (diğer görsellerle aynı)
                            $imageUrl = \App\Http\Controllers\MediaController::getImageServerFileUrl((int) $coverMediaId, false)
                                ?? route('media.show', ['id' => (int) $coverMediaId]);
                            $proxyUrl = route('media.show', ['id' => (int) $coverMediaId]);
                        ?>
                        <img id="" src="<?php echo e($imageUrl); ?>" alt=" "
                            style="max-width: 200px" onerror="this.onerror=null;this.src='<?php echo e($proxyUrl); ?>'">
                    <?php else: ?>
                        <img id="" src="<?php echo e(url('post_images/'.$coverMediaId)); ?>" alt=" "
                            style="max-width: 200px">
                    <?php endif; ?>

                        <br>
                        <a href="#" onclick="return emptyField('<?php echo e($post->id); ?>','<?php echo e($field); ?>')"
                            class="btn btn-primary w-[200px]"  style="width: 300px"  ><?php echo e($field); ?> Sil</a>
                </div>
            </div>
            <?php else: ?>
            <div class="row" id="preview_image" ></div>


             <?php endif; ?>
        </div>


<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/image.blade.php ENDPATH**/ ?>