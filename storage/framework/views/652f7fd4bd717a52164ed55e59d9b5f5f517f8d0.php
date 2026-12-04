<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3><?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?></h3>
    <?php $__env->endSlot(); ?>

    <?php $__env->slot('breadcrumb_action_buttons'); ?>
    <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">Motor Quotation <i class="icofont icofont-plus-circle"></i></button></li>
    <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">Non Motor Quotation <i class="icofont icofont-plus-circle"></i></button></li>
    <?php $__env->endSlot(); ?>
    
    <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
    <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
  <?php echo $__env->renderComponent(); ?>
  
  <div class="container-fluid">
      <div class="row">
          <div class="col-sm-12">
              <div class="card">
                  <div class="card-body">
                    <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                        <li class="nav-item"><a class="nav-link active" id="customers-tab" data-bs-toggle="tab" href="#customers" role="tab" aria-controls="customers" aria-selected="true"><i class="icofont icofont-user"></i>Customer Details</a></li>
                        <li class="nav-item"><a class="nav-link" id="vehicles-tab" data-bs-toggle="tab" href="#vehicles" role="tab" aria-controls="vehicles" aria-selected="true"><i class="icofont icofont-bus-alt-3"></i>Vehicles</a></li>
                        <li class="nav-item"><a class="nav-link" id="profile-top-tab" data-bs-toggle="tab" href="#quotations" role="tab" aria-controls="quotations" aria-selected="false"><i class="icofont icofont-paper"></i>Quotations</a></li>
                        <li class="nav-item"><a class="nav-link" id="contact-top-tab" data-bs-toggle="tab" href="#policies" role="tab" aria-controls="policies" aria-selected="false"><i class="icofont icofont-shield"></i>Policies</a></li>
                        <li class="nav-item"><a class="nav-link" id="claims-top-tab" data-bs-toggle="tab" href="#claimstab" role="tab" aria-controls="claims" aria-selected="false"><i class="icofont icofont-whisle"></i>Claims</a></li>
                    </ul>
      
                      <div class="tab-content" id="top-tabContent">

                        <div class="tab-pane fade active show" id="customers" role="tabpanel" aria-labelledby="customers-tab">
                          <p><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.customer.detail', ['customer' => $customer])->html();
} elseif ($_instance->childHasBeenRendered('WKbYs6e')) {
    $componentId = $_instance->getRenderedChildComponentId('WKbYs6e');
    $componentTag = $_instance->getRenderedChildComponentTagName('WKbYs6e');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('WKbYs6e');
} else {
    $response = \Livewire\Livewire::mount('components.customer.detail', ['customer' => $customer]);
    $html = $response->html();
    $_instance->logRenderedChild('WKbYs6e', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></p>
                        </div>

                        <div class="tab-pane fade" id="quotations" role="tabpanel" aria-labelledby="profile-top-tab">
                          <p><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.vehicle.quotations', ['customer' => $customer])->html();
} elseif ($_instance->childHasBeenRendered('x8NizDT')) {
    $componentId = $_instance->getRenderedChildComponentId('x8NizDT');
    $componentTag = $_instance->getRenderedChildComponentTagName('x8NizDT');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('x8NizDT');
} else {
    $response = \Livewire\Livewire::mount('components.vehicle.quotations', ['customer' => $customer]);
    $html = $response->html();
    $_instance->logRenderedChild('x8NizDT', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></p>
                        </div>

                        <div class="tab-pane fade" id="policies" role="tabpanel" aria-labelledby="contact-top-tab">
                          <p><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.vehicle.policies', ['customer' => $customer])->html();
} elseif ($_instance->childHasBeenRendered('ZEvwL6U')) {
    $componentId = $_instance->getRenderedChildComponentId('ZEvwL6U');
    $componentTag = $_instance->getRenderedChildComponentTagName('ZEvwL6U');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('ZEvwL6U');
} else {
    $response = \Livewire\Livewire::mount('components.vehicle.policies', ['customer' => $customer]);
    $html = $response->html();
    $_instance->logRenderedChild('ZEvwL6U', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></p>
                        </div>

                        <div class="tab-pane fade" id="claimstab" role="tabpanel" aria-labelledby="claims-top-tab">
                            <p><?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.vehicle.claims', ['customer' => $customer])->html();
} elseif ($_instance->childHasBeenRendered('DoxbwZf')) {
    $componentId = $_instance->getRenderedChildComponentId('DoxbwZf');
    $componentTag = $_instance->getRenderedChildComponentTagName('DoxbwZf');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('DoxbwZf');
} else {
    $response = \Livewire\Livewire::mount('components.vehicle.claims', ['customer' => $customer]);
    $html = $response->html();
    $_instance->logRenderedChild('DoxbwZf', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?></p>
                        </div> 

                        <div class="tab-pane fade" id="vehicles" role="tabpanel" aria-labelledby="vehicles-top-tab">
                          <p>
                            <div class="table-responsive">
                              <?php if(count($customer->quotations)>0): ?>
                              <table class="table table-xs">
                                <thead>
                                <tr>
                                      <th scope="col">#</th>
                                      <th scope="col">Owner</th>
                                      <th scope="col">Reg #</th>
                                      <th scope="col">Chasis #</th>
                                      <th scope="col">Make</th>
                                      <th scope="col">Model</th>
                                      <th scope="col">Body</th>
                                      <th scope="col">Capacity</th>
                                      <th scope="col">Fuel</th>
                                      <th scope="col">YOM</th>
                                      <th scope="col">Usage</th>
                                </tr>
                                </thead>
                                <tbody>
                                      <?php $__currentLoopData = $customer->quotations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $quotation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                      <?php if($quotation->vehicle != null): ?>
                                        <tr>
                                            <th scope="row"><?php echo e($loop->index + 1); ?>.</th>
                                            <td><a href='<?php echo e(route('vehicle-profile', ['id' => $quotation->vehicle->id])); ?>'><small><?php echo e(strtoupper(explode(' ',$quotation->vehicle->owner_name)[0] .' '. (explode(' ',$quotation->vehicle->owner_name)[count(explode(' ',$quotation->vehicle->owner_name))-1]))); ?></small></a></td>
                                            <td><a href='<?php echo e(route('vehicle-profile', ['id' => $quotation->vehicle->id])); ?>'><?php echo e($quotation->vehicle->registration_number); ?></a></td>
                                            <td><a href='<?php echo e(route('vehicle-profile', ['id' => $quotation->vehicle->id])); ?>'><?php echo e($quotation->vehicle->chassis_number); ?></a></td>
                                            <td><?php echo e($quotation->vehicle->make); ?></td>
                                            <td><?php echo e($quotation->vehicle->model); ?></td>
                                            <td><?php echo e($quotation->vehicle->body_type); ?></td>
                                            <td><?php echo e(number_format($quotation->vehicle->engine_capacity, 0, '.',',')); ?></td>
                                            <td><?php echo e($quotation->vehicle->fuel_used); ?></td>
                                            <td><?php echo e($quotation->vehicle->year_of_manufacture); ?></td>
                                            <td><?php echo e(($quotation->vehicle->motor_usage == 1 ? "Private" : "Commercial")); ?></td>
                                        </tr>
                                      <?php endif; ?>
                                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </tbody>
                              </table>
                                  <?php else: ?> 
                                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                                      <i class="icon-info-alt txt-danger"></i>
                                        No Records Found yet
                                      <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                                  </div>
                                  <?php endif; ?>
                            </div>
                          </p>
                      </div> 

                      </div>

                  </div>
              </div>
          </div>
      </div>
  </div>

 <!-- NEW QUOTATION MODAL START -->
 <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-fullscreen" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">New Quotation Form</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <div style="padding-right: 2em;padding-left: 2em;">
                    
                    <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.quotations.motor', ['customer' => $customer, 'vehicle' => null, 'company' =>  Auth::user()->company ])->html();
} elseif ($_instance->childHasBeenRendered('dAOgLMZ')) {
    $componentId = $_instance->getRenderedChildComponentId('dAOgLMZ');
    $componentTag = $_instance->getRenderedChildComponentTagName('dAOgLMZ');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('dAOgLMZ');
} else {
    $response = \Livewire\Livewire::mount('components.quotations.motor', ['customer' => $customer, 'vehicle' => null, 'company' =>  Auth::user()->company ]);
    $html = $response->html();
    $_instance->logRenderedChild('dAOgLMZ', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>   
                </div>
            </div>
        </div>
    </div>
    </div>
 <!-- NEW QUOTATION MODAL END -->


  <?php $__env->startPush('scripts'); ?>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/customers/customer-profile.blade.php ENDPATH**/ ?>