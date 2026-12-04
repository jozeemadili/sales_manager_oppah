<?php $__env->startSection('title', 'Overview'); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid dashboard-default-sec">
    <div class="dashboard-section">
        <div class="dashboard-header mb-3">
            <h4><i class="icofont icofont-dashboard-web"></i> Overview &mdash; All Modules</h4>
        </div>
        <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.overview-dashboard')->html();
} elseif ($_instance->childHasBeenRendered('1yTIXmP')) {
    $componentId = $_instance->getRenderedChildComponentId('1yTIXmP');
    $componentTag = $_instance->getRenderedChildComponentTagName('1yTIXmP');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('1yTIXmP');
} else {
    $response = \Livewire\Livewire::mount('components.reports.overview-dashboard');
    $html = $response->html();
    $_instance->logRenderedChild('1yTIXmP', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/dashboard/overview.blade.php ENDPATH**/ ?>