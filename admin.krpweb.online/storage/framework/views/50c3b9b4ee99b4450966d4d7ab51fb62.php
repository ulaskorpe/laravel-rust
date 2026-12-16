
<?php
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<div class="dashboard-graphs-wrapper">
    <canvas id="dailyChart"></canvas>
    <div id="regions_div" style="width: 100%; height: 500px;"></div>
</div>
<script type="text/javascript">
(function() {
    var dailyData = <?php echo json_encode($dailyData, $jsonFlags); ?>;
    var countryData = <?php echo json_encode($countryData, $jsonFlags); ?>;
    var labels = dailyData.map(function(d) { return d.date; });
    var uniqueIps = dailyData.map(function(d) { return d.unique_ips; });
    var totalVisits = dailyData.map(function(d) { return d.total_visits; });
    var countryLabel = <?php echo json_encode(__('content.country'), $jsonFlags); ?>;
    var totalVisitsLabel = <?php echo json_encode(__('content.total_visits'), $jsonFlags); ?>;
    var uniqueIpsLabel = <?php echo json_encode(__('content.unique_ips'), $jsonFlags); ?>;

    var canvas = document.getElementById('dailyChart');
    if (canvas && typeof Chart !== 'undefined') {
        var ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: uniqueIpsLabel,
                        data: uniqueIps,
                        backgroundColor: 'rgba(54, 162, 235, 0.7)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    },
                    {
                        label: totalVisitsLabel,
                        data: totalVisits,
                        backgroundColor: 'rgba(255, 99, 132, 0.7)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    if (typeof google !== 'undefined' && google.charts) {
        google.charts.load('current', { packages: ['geochart'] });
        google.charts.setOnLoadCallback(function() {
            var arr = [[countryLabel, totalVisitsLabel]];
            countryData.forEach(function(c) {
                arr.push([c.country || '', Number(c.total_visits)]);
            });
            var data = google.visualization.arrayToDataTable(arr);
            var el = document.getElementById('regions_div');
            if (el) {
                var chart = new google.visualization.GeoChart(el);
                chart.draw(data, {});
            }
        });
    }
})();
</script>
<?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/dashboard_graphs.blade.php ENDPATH**/ ?>