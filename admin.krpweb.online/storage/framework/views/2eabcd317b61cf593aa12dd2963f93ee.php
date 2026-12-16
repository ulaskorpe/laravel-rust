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
                        <button type="submit" class="btn btn-primary btn-block">
                            <?php echo e(__('content.filter_button')); ?>

                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<canvas id="dailyChart"></canvas>
<div id="regions_div" style="width: 100%; height: 500px;"></div>

<?php if($show_graphs): ?>
    <?php echo $__env->make("admin_panel.partials.dashboard_graphs", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>




<?php $__env->startSection('scripts'); ?>
<script type="text/javascript" src="https://www.gstatic.com/charts/loader.js"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/chart.min.js')); ?>" type="text/javascript"></script>

<!-- jVectorMap: world map için -->
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-2.0.3.min.js')); ?>" type="text/javascript"></script>
<script src="<?php echo e(url('/robust-assets/js/plugins/charts/jvector/jquery-jvectormap-world-mill.js')); ?>" type="text/javascript"></script>

<!-- (Opsiyonel) moment.js: Chart.js tooltip için tarih formatlama kullanırsan -->
<script src="<?php echo e(url('/robust-assets/js/plugins/extensions/moment.min.js')); ?>" type="text/javascript"></script>


<script>
    var dailyCtx = document.getElementById('dailyChart').getContext('2d');

   var dailyChart = new Chart(dailyCtx, {
       type: 'bar',
       data: {
           labels: <?php echo json_encode($dailyData->pluck('date')); ?>,
           datasets: [
               {
                   label: '<?php echo e(__('content.unique_ips')); ?>',
                   data: <?php echo json_encode($dailyData->pluck('unique_ips')); ?>,
                   backgroundColor: 'rgba(54, 162, 235, 0.7)',
                   borderColor: 'rgba(54, 162, 235, 1)',
                   borderWidth: 1
               },
               {
                   label: '<?php echo e(__('content.total_visits')); ?>',
                   data: <?php echo json_encode($dailyData->pluck('total_visits')); ?>,
                   backgroundColor: 'rgba(255, 99, 132, 0.7)',
                   borderColor: 'rgba(255, 99, 132, 1)',
                   borderWidth: 1
               }
           ]
       },
       options: {
           responsive: true,
           scales: {
               y: {
                   beginAtZero: true
               }
           }
       }
   });


       google.charts.load('current', {
           'packages':['geochart'],
       });

       google.charts.setOnLoadCallback(drawRegionsMap);

       function drawRegionsMap() {

           var data = google.visualization.arrayToDataTable([
               ['<?php echo e(__('content.country')); ?>', '<?php echo e(__('content.total_visits')); ?>'],
               <?php $__currentLoopData = $countryData; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $country): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                   ['<?php echo e($country->country); ?>', <?php echo e($country->total_visits); ?>],
               <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
           ]);

           var options = {};

           var chart = new google.visualization.GeoChart(document.getElementById('regions_div'));

           chart.draw(data, options);
       }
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


<?php echo $__env->make("admin_panel.main_layout", \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/vagrant/code/krpweb-admin/resources/views/admin_panel/index.blade.php ENDPATH**/ ?>