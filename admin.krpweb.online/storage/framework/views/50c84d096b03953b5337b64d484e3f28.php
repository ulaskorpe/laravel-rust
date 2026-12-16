<?php
    $show_graphs= false;
?>

<?php $__env->startSection('content'); ?>

<!-- Filtreleme Formu -->
<div class="card mb-4">
    <div class="card-header">
        <h4 class="card-title"><?php echo e(__('content.filter')); ?></h4>
    </div>
    <div class="card-body">
        <form id="dashboard-filter-form" method="GET" action="<?php echo e(route('dashboard')); ?>">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group pl-2">
                        <label for="country"><?php echo e(__('content.country')); ?></label>
                        <select name="country" id="country" class="form-control">
                            <option value=""><?php echo e(__('content.all_countries')); ?></option>
                            <?php $__currentLoopData = $countries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($country); ?>" <?php echo e($selectedCountry == $country ? 'selected' : ''); ?>>
                                    <?php echo e($country); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="start"><?php echo e(__('content.start_date')); ?></label>
                        <input type="date" name="start" id="start" class="form-control" value="<?php echo e($selectedStart); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="end"><?php echo e(__('content.end_date')); ?></label>
                        <input type="date" name="end" id="end" class="form-control" value="<?php echo e($selectedEnd); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group pr-2">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-block" id="dashboard-filter-btn">
                            <?php echo e(__('content.filter_button')); ?>

                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="dashboard-graphs-container" class="mb-4">
    <div class="text-center py-5 text-muted">Yükleniyor...</div>
</div>

<?php if($show_graphs): ?>
    <?php echo $__env->make("admin_panel.partials.dashboard_graphs", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>




<?php $__env->startSection('scripts'); ?>
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/chart.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-2.0.3.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-world-mill.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/moment.min.js')); ?>" type="text/javascript"></script>

<script>
(function() {
    var graphsUrl = <?php echo json_encode(route('get-graphs'), JSON_HEX_AMP); ?>;
    var $container = $('#dashboard-graphs-container');

    function loadGraphs(params) {
        $container.html('<div class="text-center py-5 text-muted">Yükleniyor...</div>');
        return $.get(graphsUrl, params || {})
            .done(function(html) {
                $container.html(html);
                var scripts = $container.find('script');
                scripts.each(function() {
                    var code = this.textContent || this.innerText;
                    if (code) $.globalEval(code);
                });
                scripts.remove();
            })
            .fail(function() {
                $container.html('<div class="alert alert-danger">Grafikler yüklenemedi.</div>');
            });
    }

    function setFilterButtonLoading(loading) {
        var $btn = $('#dashboard-filter-btn');
        var label = '<?php echo e(__("content.filter_button")); ?>';
        if (loading) {
            $btn.data('original-html', label).prop('disabled', true)
                .html(label + ' <span class="spinner-border spinner-border-sm ml-1" role="status" aria-hidden="true"></span>');
        } else {
            $btn.prop('disabled', false).html($btn.data('original-html') || label);
        }
    }

    $(document).ready(function() {
        var formData = $('#dashboard-filter-form').serialize();
        loadGraphs(formData);
    });

    $('#dashboard-filter-form').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        setFilterButtonLoading(true);
        loadGraphs(formData).always(function() {
            setFilterButtonLoading(false);
        });
        return false;
    });
})();
</script>

<?php if($show_graphs): ?>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/jquery.knob.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/raphael-min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/morris.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/chartist.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/chartist-plugin-tooltip.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/chart.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jquery.sparkline.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-2.0.3.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-world-mill.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/moment.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/underscore-min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/clndr.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/unslider-min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/components/pages/dashboard-project.js')); ?>" type="text/javascript"></script>
<?php endif; ?>
<?php $__env->stopSection(); ?>


<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/index.blade.php ENDPATH**/ ?>