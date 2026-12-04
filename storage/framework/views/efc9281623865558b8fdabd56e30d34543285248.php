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
    <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#searchModal">Search <i class="icofont icofont-search-alt-1"></i></button></li>
    <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">New <i class="icofont icofont-plus-circle"></i></button></li>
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
                        <?php if(count($customers)>0): ?>
						<table class="table table-xs">
							<thead>
								<tr>
									<th scope="col">#</th>
									<th scope="col">Name</th>
                                    <th scope="col">Sex</th>
									<th scope="col">Type</th>
									<th scope="col">ID Type</th> 
                                    <th scope="col">ID Number</th>
                                    <th scope="col">Mobile</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Status</th>
								</tr>
							</thead>
							<tbody>
                                <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
								<tr>
									<th scope="row"><?php echo e($loop->index + 1); ?>.</th>
									<td><a href='<?php echo e(url()->current()); ?>/profile/<?php echo e($customer->id); ?>''><small><?php echo e(strtoupper($customer->first_name)); ?> <?php echo e(strtoupper($customer->last_name)); ?></small></a></td>
									<td><?php echo e(strtoupper(substr($customer->gender,0,1))); ?></td>
									<td><?php echo e(($customer->type == 1 ? "Individual" : "Corporate")); ?></td>
                                    <td><?php echo e(App\Http\Controllers\API\Auth\CustomersController::resolveIdType($customer->id_type)); ?></td>
                                    <td><a href='<?php echo e(url()->current()); ?>/profile/<?php echo e($customer->id); ?>'><?php echo e($customer->id_number); ?></a></td>
                                    <td><?php echo e($customer->mobile); ?></td>
                                    <td><?php echo e($customer->email); ?></td>
                                    <td><?php echo e($customer->status); ?></td>
								</tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</tbody>
						</table>
                        <br />
                        <?php echo e($customers->links()); ?>


                        <?php else: ?> 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
								No Customers Records created by you Found yet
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
 <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Customer Registration</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="<?php echo e(Route('customers-add')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label" >First Name</label>
                                <input class="form-control" type="text" value="<?php echo e(old('first_name')); ?>" required  name="first_name">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Middle Name</label>
                                <input class="form-control" type="text" value="<?php echo e(old('middle_name')); ?>"  name="middle_name" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Last Name</label>
                                <input class="form-control" type="text" value="<?php echo e(old('last_name')); ?>" required  name="last_name" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Gender</label><br>
                                <input type="radio" checked class="radio_animated" value="Male" name="gender"> Male
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <input type="radio" class="radio_animated" value="Female" name="gender"> Female
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Customer Type</label><br>
                                <input type="radio" checked class="radio_animated" value="1" name="type"> Individual
                                &nbsp;&nbsp;
                                <input type="radio" class="radio_animated" value="2" name="type"> Corporate
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label" >Date of Birth</label>
                                <input class="datepicker-here form-control digits" type="text" data-language="en" value="<?php echo e(old('dob')); ?>"  name="dob">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Email Address</label>
                                <input class="form-control" type="text" value="<?php echo e(old('email')); ?>" required  name="email">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Phone Number</label>
                                <input class="form-control" type="text" minlength="9" maxlength="9" value="<?php echo e(old('mobile')); ?>" required name="mobile" >
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Identity Type</label>
                                <select class="form-select" required value="<?php echo e(old('id_type')); ?>" name="id_type">
                                <option value="">--- Choose ID Type ---</option>    
                                    <option value="1">NIDA</option>
                                    <option value="2">VOTERS</option>
                                    <option value="3">PASSPORT</option>
                                    <option value="4">DRIVING LICENCE</option>
                                    <option value="5">ZANID</option>
                                    <option value="6">TIN</option>
                                    <option value="7">INCORPORATION CERTIFICATE NUMBER</option>
								</select>
                            </div>
                            <div class="form-group">
                                <label class="col-form-label" >Identity Number</label>
                                <input class="form-control" type="text" minlength="3"  value="<?php echo e(old('id_number')); ?>" required  name="id_number">
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label" >Country Code</label>
                                <?php echo $__env->make('admin.customers.countries', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                            </div>

                            <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('components.regions-districts-wards')->html();
} elseif ($_instance->childHasBeenRendered('IALB0xC')) {
    $componentId = $_instance->getRenderedChildComponentId('IALB0xC');
    $componentTag = $_instance->getRenderedChildComponentTagName('IALB0xC');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('IALB0xC');
} else {
    $response = \Livewire\Livewire::mount('components.regions-districts-wards');
    $html = $response->html();
    $_instance->logRenderedChild('IALB0xC', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?>

                            <div class="form-group">
                                <label class="col-form-label" >Choose Password | Default : <b>Policypro<?php echo e(date('Y')); ?>!</b></label>
                                <input class="form-control" type="password" value="Policypro<?php echo e(date('Y')); ?>!" minlength="8"  value="<?php echo e(old('password')); ?>" required  name="password">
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

   <!-- SEARCH MODAL START -->
   <div class="modal fade" id="searchModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Customer Search</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="<?php echo e(url()->current()); ?>">
                    <?php echo csrf_field(); ?>

                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="col-form-label">Search By</label><br>
                                <input type="radio" checked class="radio_animated" value="id_number" name="search_by" id="search_by" onChange="searchBy(this)"> Identity No.
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <input type="radio" class="radio_animated" value="phone_number" name="search_by" id="search_by" onChange="searchBy(this)"> Phone No.
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <input type="radio" class="radio_animated" value="name" name="search_by" id="search_by" onChange="searchBy(this)"> Name
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <input class="form-control" type="text" value="<?php echo e(old('reference_number')); ?>" maxlength="20" required id="reference_number">
                            </div>
                        </div>
                    </div>
                
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Search</button>
                </form>
            </div>
        </div>
    </div>
    </div>
 <!-- SEARCH MODAL END -->

  <?php $__env->startPush('scripts'); ?>
  <script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.en.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.custom.js')); ?>"></script>
  <script>
    document.getElementById("reference_number").placeholder = "Enter Customer's ID Number ...";
    document.getElementById('reference_number').name = 'id_number';
    function searchBy(search_by)
    {
        if(search_by.value == "id_number")
        {
            document.getElementById("reference_number").type = "text";
            document.getElementById("reference_number").placeholder = "Enter Customer's ID Number ...";
            document.getElementById('reference_number').name = 'id_number';
        }
        else if(search_by.value == "phone_number")
        {
            document.getElementById("reference_number").maxlength = "9";
            document.getElementById("reference_number").type = "number";
            document.getElementById("reference_number").placeholder = "Enter Customer's Phone (e.g. 766192332) ...";
            document.getElementById('reference_number').name = 'phone_number';
            
        }
        else
        {
            document.getElementById("reference_number").type = "text";
            document.getElementById("reference_number").placeholder = "Enter Customer's First Name or Middle Name or Last Name ...";
            document.getElementById('reference_number').name = 'cname';
        }
    }
 </script>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/customers/registration.blade.php ENDPATH**/ ?>