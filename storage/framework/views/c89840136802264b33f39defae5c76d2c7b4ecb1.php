<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/date-picker.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3><?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?></h3>
    <?php $__env->endSlot(); ?>

    <?php $__env->slot('breadcrumb_action_buttons'); ?>
    <?php $__env->endSlot(); ?>
    
    <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
    <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
  <?php echo $__env->renderComponent(); ?>
  
  <div class="container-fluid">
    <div class="row">
      <div class="col-sm-12">
          <div class="card">
              <div class="card-body">
                  <p>
                    <div class="table-responsive">
                      <?php if(count($claims)>0): ?>
                      <table class="table table-xs">
                          <thead>
                              <tr>
                                  <th scope="col">#</th>
                                  <th scope="col">Reference #</th>
                                  <th scope="col">Customer</th>
                                  <th scope="col">Product</th>
                                  <th scope="col">Loss Date</th>
                                  <th scope="col">Report Date</th>
                                  <th scope="col">Premium</th>
                                  <th scope="col">Status</th>
                              </tr>
                          </thead>
                          <tbody>
                              <?php $__currentLoopData = $claims; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                              <tr>
                                  <th scope="row"><?php echo e($loop->index + 1); ?>.</th>
                                  <td><a href='<?php echo e(route('claim-profile', ['id' => $claim->id])); ?>'><?php echo e($claim->reference_number); ?></a></td>
                                  <td><?php echo e(strtoupper($claim->policy->quotation->customer->first_name)); ?> <?php echo e(strtoupper($claim->policy->quotation->customer->last_name)); ?></td>
                                  <td><?php echo e(strtoupper($claim->policy->quotation->risk->product->name)); ?></td>
                                  <td><?php echo e($claim->loss_date->format('d/m/Y')); ?></td>
                                  <td><?php echo e($claim->report_date->format('d/m/Y')); ?></td>
                                  <td><?php echo e(number_format($claim->policy->quotation->total_premium_including_tax, 2, '.',',')); ?></td>
                                  <td><?php echo e($claim->status); ?></td>
                              </tr>
                              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                          </tbody>
                      </table>
                      <br />
                  
                      <?php else: ?> 
                      <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                          <i class="icon-info-alt txt-danger"></i>
                              No Claim Records created by you Found yet
                          <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                         </div>
                      <?php endif; ?>
                  </div>
                    <br />
                    <?php echo e($claims->links()); ?>

                </div>
                  </p>
              </div>
          </div>
      </div>
  </div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/claims/registration.blade.php ENDPATH**/ ?>