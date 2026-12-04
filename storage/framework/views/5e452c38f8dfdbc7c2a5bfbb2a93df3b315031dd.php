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

        <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">New <i class="icofont icofont-plus-circle"></i></button></li>


    <?php $__env->endSlot(); ?>
    <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
    <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
  <?php echo $__env->renderComponent(); ?>
  
  <div class="container-fluid">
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
      <div class="row">
        <?php if(isset($Customers)): ?>
          <div class="col-sm-12">
              <div class="card">
                  <div class="card-body">
                    <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                        <li class="nav-item"><a class="nav-link active" id="vehicles-tab" data-bs-toggle="tab" href="#vehicles" role="tab" aria-controls="vehicles" aria-selected="true"><i class="icofont icofont-user-alt-3"></i>Bills</a></li>
                        <li class="nav-item"><a class="nav-link" id="contact-top-tab" data-bs-toggle="tab" href="#policies" role="tab" aria-controls="policies" aria-selected="false"><i class="icofont icofont-shield"></i>Payments</a></li>
                    </ul>
                    <div class="tab-content" id="top-tabContent">
                        <div class="tab-pane fade active show" id="vehicles" role="tabpanel" aria-labelledby="vehicles-tab"> 
                      
                       
                    <div class="table-responsive">
                     
                       <?php if(count($HotelInvoice)>0): ?>
                       <table class="table table-xs">
    <thead>
        <tr>
            <th scope="col">#</th>
            <th scope="col">Invoice No</th>
            <th scope="col">Type</th>
            <th scope="col">Customer</th>
            <th scope="col">Invoice Date</th>
            <th scope="col">Total Days</th>
            <th scope="col">Total Amount</th>
            <th scope="col">Status</th>
            <th scope="col">Created By</th>
            <th scope="col">Action</th>
        </tr>
    </thead>
    <tbody>
        <?php $__currentLoopData = $HotelInvoice; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $totalQty = 0;
                $totalAmount = 0;

                foreach ($invoice['hotel_invoice_items'] as $item) {
                    $days = \Carbon\Carbon::parse($item['end_date'])->diffInDays(\Carbon\Carbon::parse($item['start_date']));
                    $totalQty += $days;
                    $totalAmount += $days * $item['price'];
                }
            ?>
            <tr>
                <th scope="row"><?php echo e($loop->iteration); ?>.</th>
                <td><a href="#"><small>HF000<?php echo e($invoice['id']); ?>/025</small></a></td>
                <td>
                    <?php if($invoice['status'] == 'Pending'): ?>
                        PROFORMA INVOICE
                    <?php elseif($invoice['status'] == 'Confirmed'): ?>
                        INVOICE
                    <?php else: ?>
                        INVOICE
                    <?php endif; ?>
                </td>
                <td><a href="#"><small><?php echo e($invoice['hotel_customer']['name'] ?? 'N/A'); ?></small></a></td>
                <td><?php echo e(\Carbon\Carbon::parse($invoice['invoice_date'])->format('d/m/Y H:i:s')); ?></td>
                <td><?php echo e(number_format($totalQty, 2)); ?></td>
                <td><?php echo e(number_format($totalAmount, 2)); ?></td>
                <td><?php echo e($invoice['status']); ?></td>
                <td><?php echo e($invoice['user']['first_name'] ?? 'N/A'); ?></td>
                <td>
                    <a href="<?php echo e(route('hotel-invoice-download', ['id' => $invoice['id']])); ?>" class="btn btn-outline-primary btn-xs">Print <i class="icofont icofont-printer"></i></a>
                    <a href="<?php echo e(route('hotel-invoice-preview', ['id' => $invoice['id']])); ?>" class="btn btn-outline-primary btn-xs">View <i class="icofont icofont-eye"></i></a>

                    <?php if($invoice['status'] == 'Pending'): ?>
                        <a href="<?php echo e(route('hotel-invoice-status-update', ['id' => $invoice['id']])); ?>" class="btn btn-outline-primary btn-xs">Confirm <i class="icofont icofont-tick-mark"></i></a>
                    <?php elseif($invoice['status'] == 'Confirmed'): ?>
                        <a href="<?php echo e(route('hotel-invoice-status-paid', ['id' => $invoice['id']])); ?>" class="btn btn-outline-secondary btn-xs">Mark Paid <i class="icofont icofont-money"></i></a>
                    <?php else: ?>
                        <a href="#" class="btn btn-outline-info btn-xs">Paid <i class="icofont icofont-tick-mark"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
</table>

                        <br />
                      

                        <?php else: ?> 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
								No Records Found yet
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                       	</div>
                        <?php endif; ?>
					</div>

                        </div>
                        <div class="tab-pane fade" id="policies" role="tabpanel" aria-labelledby="policies-tab"> 
                        
                        <div class="table-responsive">
                       
					</div>
                        </div>
                      </div>
                  </div>
              </div>
          </div>
          <?php else: ?>
          <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                       Employee Does not exit
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
          <?php endif; ?>
      </div>
  </div>



  <?php $__env->startPush('scripts'); ?>
	<script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.en.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datepicker/date-picker/datepicker.custom.js')); ?>"></script>




	<?php $__env->stopPush(); ?>

  
<?php $__env->stopSection(); ?>

<!-- NEW QUOTATION MODAL START -->
<div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-fullscreen" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Prepare Bill For <b><?php echo e($Customers->name); ?></b> </h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
            <div style="padding-right: 2em;padding-left: 2em;">
                        <?php
if (! isset($_instance)) {
    $html = \Livewire\Livewire::mount('hotel—management.customer-bill-details',['Customers_details'=>$Customers])->html();
} elseif ($_instance->childHasBeenRendered('NZPOC7x')) {
    $componentId = $_instance->getRenderedChildComponentId('NZPOC7x');
    $componentTag = $_instance->getRenderedChildComponentTagName('NZPOC7x');
    $html = \Livewire\Livewire::dummyMount($componentId, $componentTag);
    $_instance->preserveRenderedChild('NZPOC7x');
} else {
    $response = \Livewire\Livewire::mount('hotel—management.customer-bill-details',['Customers_details'=>$Customers]);
    $html = $response->html();
    $_instance->logRenderedChild('NZPOC7x', $response->id(), \Livewire\Livewire::getRootElementTagName($html));
}
echo $html;
?> 
                    </div>
            </div>
        </div>
    </div>
    </div>
 <!-- NEW QUOTATION MODAL END -->
 

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/hotel/customer-profile-hotel.blade.php ENDPATH**/ ?>