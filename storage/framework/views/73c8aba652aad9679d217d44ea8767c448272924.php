<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<div class="container-fluid dashboard-default-sec">
  <div class="card">
  <div class="card-body">
    <div class="row">
          <div class="col-lg-4"><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.general.covernotes')->html();
} elseif ($_instance->childHasBeenRendered('GAKz9L8')) {
    $componentId = $_instance->getRenderedChildComponentId('GAKz9L8');
    $componentTag = $_instance->getRenderedChildComponentTagName('GAKz9L8');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('GAKz9L8');
} else {
    $response = \Livewire\Livewire::mount('components.reports.general.covernotes');
    $html = $response->html();
    $_instance->logRenderedChild('GAKz9L8', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></div>
          <div class="col-lg-4"><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.general.payments')->html();
} elseif ($_instance->childHasBeenRendered('TKV935m')) {
    $componentId = $_instance->getRenderedChildComponentId('TKV935m');
    $componentTag = $_instance->getRenderedChildComponentTagName('TKV935m');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('TKV935m');
} else {
    $response = \Livewire\Livewire::mount('components.reports.general.payments');
    $html = $response->html();
    $_instance->logRenderedChild('TKV935m', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></div>
          <div class="col-lg-4"><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.general.claims')->html();
} elseif ($_instance->childHasBeenRendered('xSlbxbt')) {
    $componentId = $_instance->getRenderedChildComponentId('xSlbxbt');
    $componentTag = $_instance->getRenderedChildComponentTagName('xSlbxbt');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('xSlbxbt');
} else {
    $response = \Livewire\Livewire::mount('components.reports.general.claims');
    $html = $response->html();
    $_instance->logRenderedChild('xSlbxbt', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></div>
          
    </div>
  </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/dashboard/general_summary.blade.php ENDPATH**/ ?>