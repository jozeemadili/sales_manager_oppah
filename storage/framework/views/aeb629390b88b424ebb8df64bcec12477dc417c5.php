<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('css'); ?>
<link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/date-picker.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-fluid">
	    <div class="edit-profile">
	        <div class="row">
                <div class="col-xl-12">
                    <div class="card">
                  <div class="card-body">

                    <div class="row mb-2">
                        <div class="profile-title">
                            <div class="media">
                                <img class="img-90 img-thumbnail" alt="" src="<?php echo e('/assets/images/logo/'.strtolower($company->short_form).'.png'); ?>">
                                <div class="media-body">
                                    <h3 class="mb-1 f-20" style="color:<?php echo e($company->color); ?>;"><?php echo e(strtoupper($company->name)); ?></h3>
                                    <p class="f-12"><?php echo e(strtoupper($company->category)); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                  
	               <div class="table-responsive">
                    <form method="post" action="<?php echo e(Route('companies-profile-update', ['id' => $company->id])); ?>">
                    <?php echo csrf_field(); ?>
                    <table class="table table-sm">
                      <tr>
                        <th>Company Name</th>
                        <td><?php echo e(strtoupper($company->name)); ?></td>
                      </tr>
                      <tr>
                        <th>Short Form</th>
                        <td><input type="text" class="border-0" name="short_form" minlength="3" maxlength="5" value="<?php echo e(strtoupper($company->short_form)); ?>" /></td>
                      </tr>
                      <tr>
                        <th>Category</th>
                        <td><?php echo e(strtoupper($company->category)); ?></td>
                      </tr>
                      <tr>
                        <th>Registration No.</th>
                        <td><?php echo e(($company->registration_number)); ?></td>
                      </tr>
                      <tr>
                        <th>Licence No.</th>
                        <td><?php echo e(($company->license_number)); ?></td>
                      </tr>
                      <tr>
                        <th>Company TIN</th>
                        <td><?php echo e(($company->tin)); ?></td>
                      </tr>
                      <tr>
                        <th>Company Code</th>
                        <td><?php echo e(($company->code)); ?></td>
                      </tr>
                      <tr>
                        <th>Sales Point Code</th>
                        <td><?php echo e(strtoupper($company->sale_point_code)); ?></td>
                      </tr>
                      <tr>
                        <th>Company Color</th>
                        <td><input type='color' name="color" value='<?php echo e(strtoupper($company->color)); ?>' /></td>
                      </tr>
                      <tr>
                        <th>Contact Person</th>
                        <td><input type="text" class="border-0" name="contact_person" value="<?php echo e(strtoupper($company->contact_person)); ?>" /></td>
                      </tr>
                      <tr>
                        <th>Postal Address</th>
                        <td><input type="text" class="border-0" name="postal_address" value="<?php echo e(strtoupper($company->postal_address)); ?>" /></td>
                      </tr>
                      <tr>
                        <th>Email Address</th>
                        <td><a href="mailto:<?php echo e($company->email_address); ?>"><?php echo e(($company->email_address)); ?></a></td>
                      </tr>
                      <tr>
                        <th>Phone No.</th>
                        <td>+255<?php echo e(($company->phone_number)); ?></td>
                      </tr>
                      <tr>
                        <th>Registration Date</th>
                        <td><?php echo e(strtoupper($company->create_at->format('d M Y, H:i:s'))); ?></td>
                      </tr>
                      <tr>
                        <th>Status</th>
                        <td><?php echo e(strtoupper($company->status)); ?></td>
                      </tr>
                    </table>
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                      <i class="icon-info-alt txt-danger"></i>
                          <?php echo e($error); ?>

                      </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      <br />
                      <?php if($message = Session::get('success')): ?>
                      <div class="alert alert-success outline alert-dismissible fade show" role="alert">
                      <i class="icofont icofont-check-circled"></i>
                          <?php echo $message; ?>

                       </div>
                      <br />
                      <?php endif; ?>

                      <div class="form-footer">
                          <button type="submit" class="btn btn-outline-primary btn-block">Update Profile</button>
                      </div>
                    </form>
                 </div>
                  </div>
                    </div>
	            </div>
	        </div>
	</div>
  </div>

  
  <?php $__env->startPush('scripts'); ?>
  <?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/companies/profile.blade.php ENDPATH**/ ?>