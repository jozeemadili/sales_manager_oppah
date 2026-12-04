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
                                                <i class="icofont icofont-shield"></i> <?php echo e(strtoupper($insurer->insurer->name)); ?><p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; - For Float Top Up kindly contact insurer through : <?php echo e($insurer->insurer->email_address); ?></p>
                                            </button>
                                        </h5>
                                    </div>
                                    <div class="collapse <?php echo e($loop->index == 0 ? 'show' : ''); ?>" id="collapseicon<?php echo e($loop->index); ?>" aria-labelledby="collapseicon" data-bs-parent="#accordionoc" style="">
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <?php if(count($insurer->insurer_intermediaries_floats)>0): ?>
                                                <table class="table table-xs">
                                                    <thead>
                                                    <tr>
                                                          <th scope="col">#</th>
                                                          <th scope="col">Prev. Balance</th>
                                                          <th scope="col">New Balance</th>
                                                          <th scope="col">Prev. Amount</th>
                                                          <th scope="col">New Amount</th>
                                                          <th scope="col">Added At</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                          <?php $__currentLoopData = $insurer->insurer_intermediaries_floats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $float): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                            <tr>
                                                                <th scope="row"><?php echo e($loop->index + 1); ?>.</th>
                                                                <td><?php echo e(number_format($float->previous_balance, 2, '.', ',')); ?></td>
                                                                <td><?php echo e(number_format($float->current_balance, 2, '.', ',')); ?></td>
                                                                <td><?php echo e(number_format($float->previous_amount, 2, '.', ',')); ?></td>
                                                                <td><?php echo e(number_format($float->current_amount, 2, '.', ',')); ?></td>
                                                                <td><?php echo e($float->created_at->format('d M Y, H:i')); ?></td>
                                                            </tr>
                                                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                    </tbody>
                                                  </table>
                                                    <?php else: ?> 
                                                    <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                                                        <i class="icon-info-alt txt-danger"></i>
                                                          No Float or Balance Added to you yet, contact them to do so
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
<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/companies/floats.blade.php ENDPATH**/ ?>