<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>

 

  <div class="container-fluid">
              <div class="card">
                  <div class="card-body">
                      <p>
                        <?php if(count($insurers) > 0): ?>
                        <?php $__currentLoopData = $insurers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $insurer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="default-according style-1" id="accordionoc">
                                <div class="card">
                                    <div class="card-header bg-primary">
                                        <h5 class="mb-0">
                                            <button class="btn btn-link text-white" data-bs-toggle="collapse" data-bs-target="#collapseicon<?php echo e($loop->index); ?>" aria-expanded="true" >
                                                <i class="icofont icofont-shield"></i> <?php echo e(strtoupper($insurer->insurer->name)); ?><p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; - For missed product(s) kindly contact insurer through : <?php echo e($insurer->insurer->email_address); ?></p>
                                            </button>
                                        </h5>
                                    </div>
                                    <div class="collapse <?php echo e($loop->index == 0 ? 'show' : ''); ?>" id="collapseicon<?php echo e($loop->index); ?>" aria-labelledby="collapseicon" data-bs-parent="#accordionoc" style="">
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <?php if(count($insurer->insurer_intermediaries_risks)>0): ?>
                                                <table class="table table-xs table-striped">
                                                  <thead>
                                                  <tr>
                                                        <th scope="col">#</th>
                                                        <th scope="col">PRODUCT</th>
                                                        <th scope="col">Code</th>
                                                        <th scope="col">Name</th>
                                                        <th scope="col">Rate</th>
                                                  </tr>
                                                  </thead>
                                                  <tbody>
                                                        <?php $__currentLoopData = $insurer->insurer_intermediaries_risks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $risk): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                          <tr>
                                                              <th scope="row"><?php echo e($loop->index + 1); ?>.</th>
                                                              <td><?php echo e(strtoupper($risk->risk->product->name)); ?></td>
                                                              <td><?php echo e($risk->risk->code); ?></td>
                                                              <td><?php echo e($risk->risk->name); ?></td>
                                                              <td><?php echo e(($risk->risk->premium_rate * 100)); ?>%</td>
                                                          </tr>
                                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                  </tbody>
                                                </table>
                                                    <?php else: ?> 
                                                    <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                                                        <i class="icon-info-alt txt-danger"></i>
                                                          No Risks Assigned to you yet, contact them to do so
                                                        <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                                                    </div>
                                                    <?php endif; ?>
                                              </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <?php else: ?> 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
                              No Insurer Added you to their list of Intermediaries, Kindly Contact them to do so.
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                        </div>
                        <?php endif; ?>
                      </p>
                  </div>
              </div>
  </div>

  <?php $__env->startPush('scripts'); ?>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/companies/intermediaries.blade.php ENDPATH**/ ?>