<?php
    // 图表数据由 PresenceService::activityStats() 提供（快照由 presence:aggregate 每小时写入）
    $hourlyLabels  = array_column($stats['hourly'], 'label');
    $hourlyTotal   = array_column($stats['hourly'], 'total');
    $hourlyWeb     = array_column($stats['hourly'], 'web');
    $hourlyAndroid = array_column($stats['hourly'], 'android');
    $hourlyIos     = array_column($stats['hourly'], 'ios');

    $dailyLabels = array_column($stats['daily'], 'label');
    $dailyTotal  = array_column($stats['daily'], 'total');
    $dailyPeak   = array_column($stats['daily'], 'peak');
?>


<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [
        ['label' => __('admin/presence.analytics.dau'),     'value' => $stats['dau']],
        ['label' => __('admin/presence.analytics.wau'),     'value' => $stats['wau']],
        ['label' => __('admin/presence.analytics.mau'),     'value' => $stats['mau']],
        ['label' => __('admin/presence.analytics.today_peak'), 'value' => $stats['todayPeak']],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kpi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <div class="bg-bg-pr rounded-2xl p-6 border border-bord-sc">
            <span class="text-par-s block text-lab-sc"><?php echo e($kpi['label']); ?></span>
            <span class="text-title-3 block text-lab-pr2 font-bold font-outfit tracking-tight mt-1"><?php echo e($kpi['value']); ?></span>
        </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(empty($stats['hourly'])): ?>
    <div class="bg-bg-pr rounded-2xl p-10 border border-bord-sc text-center">
        <p class="text-par-m text-lab-sc"><?php echo e(__('admin/presence.analytics.empty_hint')); ?></p>
    </div>
<?php else: ?>
    
    <div class="bg-bg-pr rounded-2xl p-6 border border-bord-sc mb-4">
        <p class="text-par-m font-bold text-lab-pr"><?php echo e(__('admin/presence.analytics.hourly_trend')); ?></p>
        <p class="text-par-s text-lab-sc mb-4"><?php echo e(__('admin/presence.analytics.hourly_hint')); ?></p>
        <div id="presence-hourly-chart" class="w-full"></div>
    </div>

    
    <div class="bg-bg-pr rounded-2xl p-6 border border-bord-sc">
        <p class="text-par-m font-bold text-lab-pr"><?php echo e(__('admin/presence.analytics.daily_trend')); ?></p>
        <p class="text-par-s text-lab-sc mb-4"><?php echo e(__('admin/presence.analytics.daily_hint')); ?></p>
        <div id="presence-daily-chart" class="w-full"></div>
    </div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<script>
    window.addEventListener('load', () => {
        const hourlyEl = document.querySelector('#presence-hourly-chart');
        if (hourlyEl) {
            new ApexCharts(hourlyEl, {
                chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [
                    { name: <?php echo json_encode(__('admin/presence.analytics.series_total'), 15, 512) ?>, data: <?php echo json_encode($hourlyTotal, 15, 512) ?> },
                    { name: 'Web', data: <?php echo json_encode($hourlyWeb, 15, 512) ?> },
                    { name: 'Android', data: <?php echo json_encode($hourlyAndroid, 15, 512) ?> },
                    { name: 'iOS', data: <?php echo json_encode($hourlyIos, 15, 512) ?> },
                ],
                colors: ['#40E378', '#3B82F6', '#8B5CF6', '#F59E0B'],
                stroke: { width: 2, curve: 'smooth' },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.18, opacityTo: 0.02, stops: [0, 90] } },
                dataLabels: { enabled: false },
                xaxis: { categories: <?php echo json_encode($hourlyLabels, 15, 512) ?>, labels: { rotate: -45 } },
                legend: { position: 'top', horizontalAlign: 'right' },
                grid: { borderColor: 'var(--border)', strokeDashArray: 3 },
                tooltip: { shared: true, intersect: false },
            }).render();
        }

        const dailyEl = document.querySelector('#presence-daily-chart');
        if (dailyEl) {
            new ApexCharts(dailyEl, {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit' },
                series: [
                    { name: <?php echo json_encode(__('admin/presence.analytics.series_daily_total'), 15, 512) ?>, data: <?php echo json_encode($dailyTotal, 15, 512) ?> },
                    { name: <?php echo json_encode(__('admin/presence.analytics.series_daily_peak'), 15, 512) ?>, data: <?php echo json_encode($dailyPeak, 15, 512) ?> },
                ],
                colors: ['#40E378', '#3B82F6'],
                plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                dataLabels: { enabled: false },
                xaxis: { categories: <?php echo json_encode($dailyLabels, 15, 512) ?> },
                legend: { position: 'top', horizontalAlign: 'right' },
                grid: { borderColor: 'rgba(163,163,163,0.28)', strokeDashArray: 3 },
            }).render();
        }
    });
</script>

<?php $__env->startPush('scripts'); ?>
    <?php echo app('Illuminate\Foundation\Vite')('resources/js/mpa/apexcharts.js'); ?>
<?php $__env->stopPush(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/admin/presence/index/parts/analytics.blade.php ENDPATH**/ ?>