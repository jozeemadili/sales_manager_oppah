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
        <?php if(Auth::user()->role == 'System Admin' || Auth::user()->role == 'Insurer Admin'): ?>
         <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newCompanyModal">New <i class="icofont icofont-plus-circle"></i></button></li>
        <?php endif; ?>
    <?php $__env->endSlot(); ?>
    
    <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
    <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
  <?php echo $__env->renderComponent(); ?>
  
  <div class="container-fluid">
      <div class="row">
          <div class="col-sm-12">
              <div class="card">

                  <div class="card-body">
                  <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                        <?php echo e($error); ?>

                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  
                  <?php if($message = Session::get('success')): ?>
                    <div class="alert alert-success outline alert-dismissible fade show" role="alert">
                    <i class="icofont icofont-check-circled"></i>
                        <?php echo $message; ?>

                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
                    <br />
					<?php endif; ?>

                      <p>
                      <div class="table-responsive">
                        <?php if(count($companies)>0): ?>
						<table class="table table-xs">
							<thead>
								<tr>
									<th scope="col">#</th>
									<th scope="col">Code</th>
                                    <th scope="col">Name</th>
									<th scope="col">Reg #</th>
									<!-- <th scope="col">Licence</th> -->
                                    <th scope="col">TIN</th>
                                    <!-- <th scope="col">SPCode</th> -->
                                    <th scope="col">Category</th>
                                    <th scope="col">Address</th>
                                    <th scope="col">Reg At</th>
                                    <!-- <th scope="col">Created By</th> -->
                                    <th scope="col">Status</th>
								</tr>
							</thead>
							<tbody>
                                <?php $__currentLoopData = $companies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $company): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
								<tr>
									<th scope="row"><?php echo e($loop->index + 1); ?>.</th>
									<td><?php echo e($company->code); ?></td>
									<td><a href='<?php echo e(Route('companies-profile', ['id' => $company->id])); ?>'><?php echo e(strtoupper($company->name)); ?></a></td>
									<td><?php echo e($company->registration_number); ?></td>
                                    <!-- <td><?php echo e($company->license_number); ?></td> -->
                                    <td><?php echo e($company->tin); ?></td>
                                    <!-- <td><?php echo e($company->sale_point_code); ?></td> -->
                                    <td><?php echo e($company->category); ?></td>
                                    <td><small><?php echo e($company->postal_address); ?><br /><?php echo e($company->email_address); ?></small></td>
                                    <td><?php echo e($company->create_at->format('d/m/y')); ?></td>
                                    <!-- <td><?php echo e(ucfirst(strtolower($company->user->first_name))); ?> <?php echo e(ucfirst(strtolower($company->user->last_name))); ?></td> -->
                                    <td><?php echo e($company->status); ?></td>
								</tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</tbody>
						</table>
                        <br />
                        <?php echo e($companies->links()); ?>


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

 <!-- NEW MODAL START -->
 <div class="modal fade" id="newCompanyModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title">Company Registration</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="/v1/companies/add">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label" >Company Name</label>
                                <input class="form-control" type="text" value="<?php echo e(old('name')); ?>" required  name="name">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Short Form</label>
                                <input class="form-control" type="text" minlength="3" maxlength="3" value="<?php echo e(old('short_form')); ?>" required  name="short_form" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Company Code</label>
                                <input class="form-control" type="text" value="<?php echo e(old('code')); ?>" required  name="code" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Registration Number</label>
                                <input class="form-control" type="number" minlength="5" value="<?php echo e(old('registration_number')); ?>" required  name="registration_number" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Licence Number</label>
                                <input class="form-control" type="number" minlength="5"  value="<?php echo e(old('license_number')); ?>" required  name="license_number">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >TIN</label>
                                <input class="form-control" type="number" minlength="6"  value="<?php echo e(old('tin')); ?>" required  name="tin">
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label" >SP Code</label>
                                <input class="form-control" type="text" value="<?php echo e(old('sale_point_code')); ?>"  name="sale_point_code">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Category</label>
                                <select class="form-select" required value="<?php echo e(old('category')); ?>" name="category">
                                <option value="">--- Choose Category ---</option>    
                                <option>Insurer</option>
                                    <option>Broker</option>
                                    <option>Agent</option>
                                    <option>Bank Assurance</option>
                                    <option>Assessor</option>
                                    <option>Garage</option>
                                    <option>Coorporate Customer</option>
                                    <option>Others (N/A)</option>
								</select>
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Email Address</label>
                                <input class="form-control" type="text" value="<?php echo e(old('email_address')); ?>" required  name="email_address">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Phone Number</label>
                                <input class="form-control" type="number" minlength="9" maxlength="9" value="<?php echo e(old('phone_number')); ?>" required name="phone_number" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Postal Address</label>
                                <input class="form-control" type="text" value="<?php echo e(old('postal_address')); ?>" required  name="postal_address">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Contact Person</label>
                                <input class="form-control" type="text" value="<?php echo e(old('contact_person')); ?>" required  name="contact_person">
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="col-form-label" >Corporate Color</label>
                                <input class="form-control" type="color" value="<?php echo e(old('color')); ?>"  name="color" placeholder="Choose Corporate Color ...">
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Confirm & Register</button>
                </form>
            </div>
        </div>
    </div>
    </div>
 <!-- NEW MODAL END -->

  <?php $__env->startPush('scripts'); ?>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/companies/registration.blade.php ENDPATH**/ ?>