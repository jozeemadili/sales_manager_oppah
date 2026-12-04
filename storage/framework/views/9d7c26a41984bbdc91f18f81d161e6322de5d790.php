<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startPush('css'); ?>
<style>
    .dashboard-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .dashboard-header h4 {
        font-weight: 600;
        color: #333;
    }

    .dashboard-section {
        margin-top: 25px;
    }

    .card {
        box-shadow: 0px 2px 8px rgba(0,0,0,0.05);
        border: none;
    }

    .income-card .card-body h5 {
        font-weight: 700;
        font-size: 1.5rem;
    }

    .income-card .card-body p {
        color: #777;
        font-size: 0.9rem;
    }

    .round-box {
        background: rgba(0, 0, 0, 0.05);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 65px;
        height: 65px;
        margin-bottom: 10px;
    }

    hr.section-divider {
        border-top: 2px solid #eee;
        margin: 35px 0 20px;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<div class="container-fluid dashboard-default-sec">

    <!-- 🧾 Summary Section -->
    <div class="dashboard-section">
        <div class="dashboard-header mb-3">
            <h4><i class="icofont icofont-chart-histogram"></i> Business Overview</h4>
        </div>
        <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.summary')->html();
} elseif ($_instance->childHasBeenRendered('lVKxjlw')) {
    $componentId = $_instance->getRenderedChildComponentId('lVKxjlw');
    $componentTag = $_instance->getRenderedChildComponentTagName('lVKxjlw');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('lVKxjlw');
} else {
    $response = \Livewire\Livewire::mount('components.reports.summary');
    $html = $response->html();
    $_instance->logRenderedChild('lVKxjlw', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
    </div>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/dashboard/home.blade.php ENDPATH**/ ?>