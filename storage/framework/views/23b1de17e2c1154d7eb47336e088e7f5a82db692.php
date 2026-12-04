<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>
    <?php $__env->startSection('content'); ?>
      <!-- Container-fluid starts-->
      <div class="container-fluid dashboard-default-sec">

      <div class="row">
      <div class="col-lg-12">
            <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.summary-hotel')->html();
} elseif ($_instance->childHasBeenRendered('ZrVFkqa')) {
    $componentId = $_instance->getRenderedChildComponentId('ZrVFkqa');
    $componentTag = $_instance->getRenderedChildComponentTagName('ZrVFkqa');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('ZrVFkqa');
} else {
    $response = \Livewire\Livewire::mount('components.reports.summary-hotel');
    $html = $response->html();
    $_instance->logRenderedChild('ZrVFkqa', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
        </div>
      </div>

      <div class="row">
      <div class="col-lg-12">
          <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.reports.salescharts-hotel')->html();
} elseif ($_instance->childHasBeenRendered('WOljucT')) {
    $componentId = $_instance->getRenderedChildComponentId('WOljucT');
    $componentTag = $_instance->getRenderedChildComponentTagName('WOljucT');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('WOljucT');
} else {
    $response = \Livewire\Livewire::mount('components.reports.salescharts-hotel');
    $html = $response->html();
    $_instance->logRenderedChild('WOljucT', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>
        </div>
       
      </div>
      

      </div>
      <!-- Container-fluid Ends-->
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/dashboard/home-hotel.blade.php ENDPATH**/ ?>