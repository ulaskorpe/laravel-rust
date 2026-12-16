<div class="col col-md-3"><label for="<?php echo e($field); ?>" class="form-control-label"> <b>Youtube Video :</b></label></div>
<div class="col-12 col-md-9">

<input type="text" id="<?php echo e($field); ?>" name="<?php echo e($field); ?>"
    class="form-control">
</div>
<?php if(!empty($post->$field)): ?>

<div class="col col-md-3" ><label for="<?php echo e($field); ?>" class="form-control-label">  </label></div>
<div class="col-12 col-md-9">

    <iframe width="560" style="margin-top:50px" height="315" src="https://www.youtube.com/embed/<?php echo e($post->$field); ?>" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    <br>

    <a href="#" onclick="return emptyField('<?php echo e($post->id); ?>','<?php echo e($field); ?>')"
    class="btn btn-primary w-[200px]"  style="width: 300px"  ><?php echo e($field); ?> Sil</a>

</div>




<?php endif; ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/content/partials/youtube_video.blade.php ENDPATH**/ ?>