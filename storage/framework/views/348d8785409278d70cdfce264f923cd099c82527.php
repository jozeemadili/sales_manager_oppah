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
    <?php if($claim->status == 'Accepted' && $claim->reference_number != null && count($claim->claim_intimations)<=0): ?>
      <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newIntimation">Claim Intimation <i class="icofont icofont-checked"></i></button></li>
    <?php endif; ?>
    <?php if($claim->status == 'Accepted' && count($claim->claim_intimations) > 0): ?>
      <?php if($claim->claim_intimations[0]->status == 'Accepted'): ?>
        <?php if(count($claim->claim_intimations[0]->claim_assessments) <= 0): ?>
         <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newAssesment">Assessment <i class="icofont icofont-document-search"></i></button></li>
        <?php endif; ?> 
       <?php endif; ?>
    <?php endif; ?>
    <?php if(count($claim->claim_intimations) > 0): ?>
    <?php if(count($claim->claim_intimations[0]->claim_assessments) >0): ?>
    <?php if($claim->claim_intimations[0]->claim_assessments[0]->status == 'Accepted'): ?>
      <?php if(count($claim->claim_intimations[0]->claim_assessments[0]->claim_discharge_vouchers) <= 0 && count($claim->claim_intimations[0]->claim_rejections) <= 0): ?>
        <li><button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#newDischargeVoucher">Discharge Voucher <i class="icofont icofont-holding-hands"></i></button></li>
      <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>

    <?php if(count($claim->claim_intimations) > 0): ?>
    <?php if(count($claim->claim_intimations[0]->claim_assessments) > 0): ?>
    <?php if(count($claim->claim_intimations[0]->claim_assessments[0]->claim_discharge_vouchers) > 0): ?>
      <?php if(count($claim->claim_intimations[0]->claim_assessments[0]->claim_payments) <= 0 && count($claim->claim_intimations[0]->claim_rejections) <= 0 ): ?>
        <li><button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#newPayment">Payment <i class="icofont icofont-credit-card"></i></button></li>
      <?php endif; ?>
      <?php elseif(count($claim->claim_intimations[0]->claim_assessments[0]->claim_discharge_vouchers) <= 0 && count($claim->claim_intimations[0]->claim_rejections) <= 0): ?>
      <li><button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#newRejection">Reject <i class="icofont icofont-close-line"></i></button></li>
      <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>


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
      </div><br />
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php if($message = Session::get('error')): ?>
    <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
      <i class="icon-info-alt txt-danger"></i>
      <?php echo $message; ?>

      <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
      </div><br />
    <?php endif; ?>
    
    <?php if($message = Session::get('success')): ?>
      <div class="alert alert-success outline alert-dismissible fade show" role="alert">
      <i class="icofont icofont-check-circled"></i>
          <?php echo $message; ?>

      <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
      </div>
      <br />
     <?php endif; ?>

    <div class="row">
      <div class="card">
        <div class="card-body">
          <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
              <li class="nav-item"><a class="nav-link active" id="claims_notifications-tab" data-bs-toggle="tab" href="#claims_notifications" role="tab" aria-controls="claims_notifications" aria-selected="true"><i class="icofont icofont-bell-alt"></i>Notification</a></li>
              <li class="nav-item"><a class="nav-link" id="claims_intimations-tab" data-bs-toggle="tab" href="#claims_intimations" role="tab" aria-controls="claims_intimations" aria-selected="true"><i class="icofont icofont-checked"></i>Intimation</a></li>
              <li class="nav-item"><a class="nav-link" id="assessment-top-tab" data-bs-toggle="tab" href="#assessment" role="tab" aria-controls="assessment" aria-selected="false"><i class="icofont icofont-document-search"></i>Assessment</a></li>
              <li class="nav-item"><a class="nav-link" id="contact-top-tab" data-bs-toggle="tab" href="#claims_discharge_vouchers" role="tab" aria-controls="claims_discharge_vouchers" aria-selected="false"><i class="icofont icofont-holding-hands"></i>Discharge Voucher</a></li>
              <li class="nav-item"><a class="nav-link" id="rejection-top-tab" data-bs-toggle="tab" href="#rejection" role="tab" aria-controls="rejection" aria-selected="false"><i class="icofont icofont-close-line"></i>Rejection</a></li>
              <li class="nav-item"><a class="nav-link" id="payments-top-tab" data-bs-toggle="tab" href="#payments" role="tab" aria-controls="payments" aria-selected="false"><i class="icofont icofont-credit-card"></i>Payments</a></li>
          </ul>

            <div class="tab-content" id="top-tabContent">

              <div class="tab-pane fade active show" id="claims_notifications" role="tabpanel" aria-labelledby="claims_notifications-tab">
                <ul class="list-group">
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim->reference_number); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Customer<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim->policy->quotation->customer->first_name)); ?> <?php echo e(strtoupper($claim->policy->quotation->customer->last_name)); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Product<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim->policy->quotation->risk->product->name)); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Risk<span class="badge badge-primary rounded-pill"><?php echo e($claim->policy->quotation->risk->name); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Total Premium Amount (Icluding Tax)<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim->policy->quotation->premium_including_tax, 2, '.', ',')); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Claim Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim->claim_reference_number); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Loss Date<span class="badge badge-primary rounded-pill"><?php echo e($claim->loss_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim->loss_date->diffForHumans()); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Report Date<span class="badge badge-primary rounded-pill"><?php echo e($claim->report_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim->report_date->diffForHumans()); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Loss Nature<span class="badge badge-primary rounded-pill"><?php echo e($claim->loss_nature->title); ?> (<?php echo e($claim->loss_nature->description); ?>)</span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Loss Type<span class="badge badge-primary rounded-pill"><?php echo e($claim->loss_nature->title); ?> (<?php echo e($claim->loss_nature->description); ?>)</span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Created At<span class="badge badge-primary rounded-pill"><?php echo e($claim->created_at->format('d/m/Y H:i:s')); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reported By<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim->creator->first_name)); ?> <?php echo e(strtoupper($claim->creator->last_name)); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">TIRA Response<span class="badge badge-primary rounded-pill"><?php echo e($claim->tira_response_status); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Status<span class="badge badge-primary rounded-pill"><?php echo e($claim->status); ?></span></li>
              </ul>
              </div>

              <div class="tab-pane fade" id="claims_intimations" role="tabpanel" aria-labelledby="contact-top-tab">
                <?php if(count($claim->claim_intimations) > 0): ?>
                <?php $__currentLoopData = $claim->claim_intimations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_intimation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <ul class="list-group">
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->reference_number); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Claim Intimation Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->intimation_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim->loss_date->diffForHumans()); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Currency Code<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->currency_code); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Exchange Rate<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->exchange_rate); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Estimated Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_intimation->estimated_amount, 2, '.', ',')); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reserve Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_intimation->reserve_amount, 2, '.', ',')); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reserve Method<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->reserve_method); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Loss Assessment Option<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->loss_assessment_option == 1 ? 'In - House' : 'External'); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Reported By<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim_intimation->creator->first_name)); ?> <?php echo e(strtoupper($claim_intimation->creator->last_name)); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">TIRA Response<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->tira_response_status); ?></span></li>
                  <li class="list-group-item d-flex justify-content-between align-items-center">Status<span class="badge badge-primary rounded-pill"><?php echo e($claim_intimation->status); ?></span></li>
                </ul>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Intimation found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
              </div>

              <div class="tab-pane fade" id="assessment" role="tabpanel" aria-labelledby="assessment-top-tab">
                <?php if(count($claim->claim_intimations) > 0): ?>
                <?php $__currentLoopData = $claim->claim_intimations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_intimation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(count($claim_intimation->claim_assessments) > 0): ?>
                <table class="table table-xs">
                  <thead>
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">Reference Number</th>
                      <th scope="col">Received</th>
                      <th scope="col">Approval</th>
                      <th scope="col">Amount</th> 
                      <th scope="col">Approved</th>
                      <th scope="col">Summary</th>
                      <th scope="col">Reassessment</th>
                      <th scope="col">TIRA</th>
                      <th scope="col">Status</th>
                    </tr>
                  </thead>
                  <tbody>
                       <?php $__currentLoopData = $claim_intimation->claim_assessments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_assessment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                          <th scope="row"><?php echo e($loop->index + 1); ?>.</th>
                          <td><?php echo e($claim_assessment->reference_number); ?></td>
                          <td><?php echo e($claim_assessment->received_date->format('d/M/Y')); ?></td>
                          <td><?php echo e($claim_assessment->approval_date->format('d/M/Y')); ?></td>
                          <td><?php echo e(number_format($claim_assessment->amount, 2, '.', ',')); ?></td>
                          <td><?php echo e(number_format($claim_assessment->approved_amount, 2, '.', ',')); ?></td>
                          <td><?php echo e($claim_assessment->report_summary); ?></td>
                          <td><?php echo e($claim_assessment->is_reassessment); ?></td>
                          <td><?php echo e($claim_assessment->tira_response_status); ?></td>
                          <td><?php echo e($claim_assessment->status); ?></td>
                        </tr>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </tbody>
                </table>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Assessment found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Intimation found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
              </div> 

              <div class="tab-pane fade" id="claims_discharge_vouchers" role="tabpanel" aria-labelledby="claims_discharge_vouchers-top-tab">
                <?php if(count($claim->claim_intimations) > 0): ?>
                <?php $__currentLoopData = $claim->claim_intimations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_intimation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(count($claim_intimation->claim_assessments) > 0): ?>
                <?php $__currentLoopData = $claim_intimation->claim_assessments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_assessment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(count($claim_assessment->claim_discharge_vouchers) > 0): ?>
                <ul class="list-group">
                  <?php $__currentLoopData = $claim_assessment->claim_discharge_vouchers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_discharge_voucher): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->reference_number); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Discharge Voucher Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->discharge_voucher_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_discharge_voucher->discharge_voucher_date->diffForHumans()); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Offer Communication Date Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->claim_offer_communication_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_discharge_voucher->claim_offer_communication_date->diffForHumans()); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Claimant Response Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->claimant_response_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_discharge_voucher->claimant_response_date->diffForHumans()); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Claim Offer Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_discharge_voucher->claim_offer_amount, 2, '.', ',')); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Adjustment Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->adjustment_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_discharge_voucher->adjustment_date->diffForHumans()); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Adjustment Reason<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->adjustment_reason); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Adjustment Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_discharge_voucher->adjustment_amount, 2, '.', ',')); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Reconciliation Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->reconciliation_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_discharge_voucher->reconciliation_date->diffForHumans()); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Reconciled Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_discharge_voucher->reconciled_amount, 2, '.', ',')); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Reconciliation Summary<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->reconciliation_summary); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Currency Code<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->currency_code); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Exchange Rate<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->exchange_rate); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Is Offer Accepted<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->offer_accepted); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Reported By<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim_discharge_voucher->creator->first_name)); ?> <?php echo e(strtoupper($claim_intimation->creator->last_name)); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">TIRA Response<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->tira_response_status); ?></span></li>
                      <li class="list-group-item d-flex justify-content-between align-items-center">Status<span class="badge badge-primary rounded-pill"><?php echo e($claim_discharge_voucher->status); ?></span></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Discharge Voucher found yet. There might be a Claim rejection or not filled
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Assessment found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Intimation found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
              </div> 

              <div class="tab-pane fade" id="rejection" role="tabpanel" aria-labelledby="rejection-top-tab">
                <?php if(count($claim->claim_intimations) > 0): ?>
                <?php $__currentLoopData = $claim->claim_intimations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_intimation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(count($claim_intimation->claim_rejections) > 0): ?>
                <ul class="list-group">
                  <?php $__currentLoopData = $claim_intimation->claim_rejections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_rejection): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->reference_number); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Claim Rejection Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->rejection_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_rejection->rejection_date->diffForHumans()); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Currency Code<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->currency_code); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Exchange Rate<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->exchange_rate); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Claim Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_rejection->claim_amount, 2, '.', ',')); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Rejection Reason<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->rejection_reason); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Has resulted into Ligitation ?<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->resulted_litigation); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Reported By<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim_rejection->creator->first_name)); ?> <?php echo e(strtoupper($claim_rejection->creator->last_name)); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">TIRA Response<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->tira_response_status); ?></span></li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">Status<span class="badge badge-primary rounded-pill"><?php echo e($claim_rejection->status); ?></span></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Rejection found yet. It might be Already Paid or not filled
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php else: ?> 
                <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                  <i class="icon-info-alt txt-danger"></i>
                      No Any Claim Intimation found yet
                  <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                 </div>
                <?php endif; ?>
              </div> 

              <div class="tab-pane fade" id="payments" role="tabpanel" aria-labelledby="payments-top-tab">
                  <?php if(count($claim->claim_intimations) > 0): ?>
                  <?php $__currentLoopData = $claim->claim_intimations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_intimation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <?php if(count($claim_intimation->claim_assessments) > 0): ?>
                  <?php $__currentLoopData = $claim_intimation->claim_assessments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_assessment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <?php if(count($claim_assessment->claim_payments) > 0): ?>
                  <ul class="list-group">
                    <?php $__currentLoopData = $claim_assessment->claim_payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $claim_payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Reference Number<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->reference_number); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Payment Date<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->payment_date->format('d/m/Y H:i:s')); ?> | <?php echo e($claim_payment->payment_date->diffForHumans()); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Currency Code<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->currency_code); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Exchange Rate<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->exchange_rate); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Paid Amount<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_payment->paid_amount, 2, '.', ',')); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Net Premium Earned<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_payment->net_premium_earned, 2, '.', ',')); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Deductions<span class="badge badge-primary rounded-pill"><?php echo e(number_format($claim_payment->deductions, 2, '.', ',')); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Were Parties Notified ? <span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->parties_notified); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Payment Method<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->method == 1 ? 'CASH' : ($claim_payment->method == 2 ? 'CHEQUE' : 'EFT')); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Resulted into Ligitation ? <span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->resulted_litigation); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Ligitation Reason<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->litigation_reason); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Reported By<span class="badge badge-primary rounded-pill"><?php echo e(strtoupper($claim_payment->user->first_name)); ?> <?php echo e(strtoupper($claim_payment->user->last_name)); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">TIRA Response<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->tira_response_status); ?></span></li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">Status<span class="badge badge-primary rounded-pill"><?php echo e($claim_payment->status); ?></span></li>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </ul>
                  <?php else: ?> 
                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                        No Any Claim Payment found yet. There might be a Claim rejection or not filled
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                   </div>
                  <?php endif; ?>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  <?php else: ?> 
                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                        No Any Claim Assessment found yet
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                  </div>
                  <?php endif; ?>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  <?php else: ?> 
                  <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt txt-danger"></i>
                        No Any Claim Intimation found yet
                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                  </div>
                  <?php endif; ?>
              </div> 

            </div>

        </div>
    </div>
    </div>
  </div>

 <!-- NEW CLAIM INTIMATION MODAL START -->
 <div class="modal fade" id="newIntimation" tabindex="-1" aria-hidden="true" style="display: none;">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Claim Intimation</h5>
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?php echo e(Route('claim-intimation-registration')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row">
                    <input type="hidden" name="claim_notification_id" value="<?php echo e($claim->id); ?>" />
                    <div class="col-lg-12">
                        <div class="form-group">
                          <label class="col-form-label" >Intimation Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('intimation_date')); ?>"  name="intimation_date" >
                      </div>
                        <div class="form-group">
                            <label class="col-form-label" >Estimated Amount</label>
                            <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('estimated_amount')); ?>" required  name="estimated_amount">
                        </div>
                        <div class="form-group">
                          <label class="col-form-label" >Reserve Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('reserve_amount')); ?>" required  name="reserve_amount">
                       </div>
                       <div class="form-group">
                        <label class="col-form-label" >Reserve Method</label>
                        <input class="form-control" type="text"  value="<?php echo e(old('reserve_method')); ?>" required  name="reserve_method">
                       </div>

                       <div class="form-group">
                        <label class="col-form-label">Loss Assessment Option</label><br>
                        <input type="radio" checked class="radio_animated" value="1" name="loss_assessment_option"> In - House
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <input type="radio" class="radio_animated" value="2" name="loss_assessment_option"> External
                    </div>

                    </div>
                  
                </div>
            
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
            <button class="btn btn-primary" type="submit" >Confirm & Submit</button>
            </form>
        </div>
    </div>
</div>
  </div>
<!-- NEW CLAIM INTIMATION MODAL END -->

 <!-- NEW CLAIM ASSESSMENT MODAL START -->
 <div class="modal fade" id="newAssesment" tabindex="-1" aria-hidden="true" style="display: none;">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Claim Assessment</h5>
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?php echo e(Route('claim-assessment-registration')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row">
                    <?php if(count($claim->claim_intimations) > 0): ?>
                      <input type="hidden" name="claim_intimation_id" value="<?php echo e($claim->claim_intimations[0]->id); ?>" />
                    <?php endif; ?>
                    <div class="col-lg-12">
                        <div class="form-group">
                          <label class="col-form-label" >Received Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('received_date')); ?>"  name="received_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Approval Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('approval_date')); ?>"  name="approval_date" >
                         </div>
                        <div class="form-group">
                            <label class="col-form-label" >Assessment Amount</label>
                            <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('amount')); ?>" required  name="amount">
                        </div>
                        <div class="form-group">
                          <label class="col-form-label" >Approved Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('approved_amount')); ?>" required  name="approved_amount">
                       </div>
                       <div class="form-group">
                        <label class="col-form-label" >Report Summary</label>
                        <textarea class="form-control"  value="<?php echo e(old('report_summary')); ?>" required  name="report_summary"></textarea>
                       </div>

                       <div class="form-group">
                        <label class="col-form-label">Is re-assessment ?</label><br>
                        <input type="radio" class="radio_animated" value="Y" name="is_reassessment"> Yes
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <input type="radio" checked class="radio_animated" value="N" name="is_reassessment"> No
                    </div>

                    </div>
                  
                </div>
            
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
            <button class="btn btn-primary" type="submit" >Confirm & Submit</button>
            </form>
        </div>
    </div>
</div>
  </div>
<!-- NEW CLAIM ASSESSMENT MODAL END -->

 <!-- NEW CLAIM DISCHARGE VOUCHER MODAL START -->
 <div class="modal fade" id="newDischargeVoucher" tabindex="-1" aria-hidden="true" style="display: none;">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Claim Discharge Voucher</h5>
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?php echo e(Route('claim-discharge-voucher-registration')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row">
                    <?php if(count($claim->claim_intimations)): ?>
                      <?php if(count($claim->claim_intimations[0]->claim_assessments) > 0): ?>
                      <input type="hidden" name="claim_assessment_id" value="<?php echo e($claim->claim_intimations[0]->claim_assessments[0]->id); ?>" />
                      <?php endif; ?>
                    <?php endif; ?>
                    <div class="col-lg-6">
                        <div class="form-group">
                          <label class="col-form-label" >Discharge Voucher Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('discharge_voucher_date')); ?>" required  name="discharge_voucher_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Communication Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('claim_offer_communication_date')); ?>" required  name="claim_offer_communication_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Offer Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('claim_offer_amount')); ?>" required  name="claim_offer_amount">
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Response Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('claimant_response_date')); ?>" required  name="claimant_response_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Adjustment Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('adjustment_date')); ?>"  name="adjustment_date" >
                        </div>
                        <div class="form-group">
                          <label class="col-form-label" >Adjustment Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('adjustment_amount')); ?>"  name="adjustment_amount">
                      </div>
                    </div>

                    <div class="col-lg-6">
                      <div class="form-group">
                        <label class="col-form-label" >Adjustment Reason</label>
                        <textarea class="form-control"  value="<?php echo e(old('adjustment_reason')); ?>"  name="adjustment_reason"></textarea>
                      </div>
                        <div class="form-group">
                          <label class="col-form-label" >Reconciliation Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('reconciliation_date')); ?>"  name="reconciliation_date" >
                        </div>
                        <div class="form-group">
                          <label class="col-form-label" >Reconciliation Summary</label>
                          <textarea class="form-control"  value="<?php echo e(old('reconciliation_summary')); ?>"  name="reconciliation_summary"></textarea>
                        </div>
                        <div class="form-group">
                          <label class="col-form-label" >Reconciled Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('reconciled_amount')); ?>"  name="reconciled_amount">
                        </div>
                        <div class="form-group">
                          <label class="col-form-label">Offer Accepted ?</label><br>
                          <input type="radio" checked class="radio_animated" value="Y" name="offer_accepted"> Yes
                          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                          <input type="radio" class="radio_animated" value="N" name="offer_accepted"> No
                        </div>
                    </div>
                  
                </div>
            
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
            <button class="btn btn-primary" type="submit" >Confirm & Submit</button>
            </form>
        </div>
    </div>
</div>
  </div>
<!-- NEW CLAIM DISCHARGE VOUCHER MODAL END -->


 <!-- NEW CLAIM PAYMENT MODAL START -->
 <div class="modal fade" id="newPayment" tabindex="-1" aria-hidden="true" style="display: none;">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Claim Payment</h5>
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?php echo e(Route('claim-payment-registration')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row">
                    <?php if(count($claim->claim_intimations)): ?>
                      <?php if(count($claim->claim_intimations[0]->claim_assessments) > 0): ?>
                      <input type="hidden" name="assessment_id" value="<?php echo e($claim->claim_intimations[0]->claim_assessments[0]->id); ?>" />
                      <?php endif; ?>
                    <?php endif; ?>
                    <div class="col-lg-6">
                        <div class="form-group">
                          <label class="col-form-label" >Payment Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('payment_date')); ?>" required  name="payment_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Paid Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('paid_amount')); ?>" required  name="paid_amount">
                         </div>
                        <div class="form-group">
                          <label class="col-form-label" >Net Premium Earned</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('net_premium_earned')); ?>"  name="net_premium_earned">
                          </div>
                          <div class="form-group">
                            <label class="col-form-label" >Deductions</label>
                            <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('deductions')); ?>"  name="deductions">
                          </div>
                    </div>

                    <div class="col-lg-6">
                      <div class="form-group">
                        <label class="col-form-label">Resulted in Ligitation ?</label><br>
                        <input type="radio" class="radio_animated" value="Y" name="resulted_litigation"> Yes
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <input type="radio" checked class="radio_animated" value="N" name="resulted_litigation"> No
                      </div>
                        <div class="form-group">
                          <label class="col-form-label" >Ligitation Reason</label>
                          <textarea class="form-control"  value="<?php echo e(old('litigation_reason')); ?>"  name="litigation_reason"></textarea>
                        </div>
                        <div class="form-group">
                          <label class="col-form-label">Payment Method</label><br>
                          <input type="radio" checked class="radio_animated" value="1" name="method"> Cash
                          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                          <input type="radio" class="radio_animated" value="2" name="method"> Cheque
                          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                          <input type="radio" class="radio_animated" value="3" name="method"> EFT
                        </div>
                        <div class="form-group">
                          <label class="col-form-label">Offer Accepted ?</label><br>
                          <input type="radio" checked class="radio_animated" value="Y" name="parties_notified"> Yes
                          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                          <input type="radio" class="radio_animated" value="N" name="parties_notified"> No
                        </div>
                    </div>
                  
                </div>
            
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
            <button class="btn btn-primary" type="submit" >Confirm & Submit</button>
            </form>
        </div>
    </div>
</div>
  </div>
<!-- NEW CLAIM PAYMENT MODAL END -->

 <!-- NEW CLAIM REJECTION MODAL START -->
 <div class="modal fade" id="newRejection" tabindex="-1" aria-hidden="true" style="display: none;">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Claim Rejection</h5>
            <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
        </div>
        <div class="modal-body">
            <form method="post" action="<?php echo e(Route('claim-rejection-registration')); ?>">
                <?php echo csrf_field(); ?>
                <div class="row">
                    <?php if(count($claim->claim_intimations)): ?>
                      <input type="hidden" name="claim_intimation_id" value="<?php echo e($claim->claim_intimations[0]->id); ?>" />
                    <?php endif; ?>
                    <div class="col-lg-12">
                        <div class="form-group">
                          <label class="col-form-label" >Rejection Date</label>
                          <input class="form-control" type="datetime-local" data-language="en" value="<?php echo e(old('rejection_date')); ?>" required  name="rejection_date" >
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Claim Amount</label>
                          <input class="form-control" type="number" step="0.0001" value="<?php echo e(old('claim_amount')); ?>" required  name="claim_amount">
                         </div>
                         <div class="form-group">
                          <label class="col-form-label" >Rejection Reason</label>
                          <textarea class="form-control"  value="<?php echo e(old('rejection_reason')); ?>"  name="rejection_reason"></textarea>
                        </div>
                        <div class="form-group">
                          <label class="col-form-label">Resulted in Ligitation ?</label><br>
                          <input type="radio" class="radio_animated" value="Y" name="resulted_litigation"> Yes
                          &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                          <input type="radio" checked class="radio_animated" value="N" name="resulted_litigation"> No
                        </div>
                    </div>
                </div>
            
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
            <button class="btn btn-primary" type="submit" >Confirm & Submit</button>
            </form>
        </div>
    </div>
</div>
  </div>
<!-- NEW CLAIM REJECTION MODAL END -->

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/claims/claim-profile.blade.php ENDPATH**/ ?>