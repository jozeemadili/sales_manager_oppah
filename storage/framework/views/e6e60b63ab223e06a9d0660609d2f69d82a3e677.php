<?php $__env->startSection('title'); ?>
Customer Statement
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Customer Statement</h3>
    <?php $__env->endSlot(); ?>

    <?php $__env->slot('breadcrumb_action_buttons'); ?>
      <li><a class="btn btn-outline-secondary" href="<?php echo e(route('home')); ?>"><i class="icofont icofont-arrow-left"></i> Dashboard</a></li>
      <?php if($invoices->count()): ?>
      <li><a class="btn btn-primary" href="<?php echo e(route('customer-statement-pdf', $customer->id)); ?>"><i class="icofont icofont-file-pdf"></i> Download PDF Reminder</a></li>
      <?php endif; ?>
    <?php $__env->endSlot(); ?>

    <li class="breadcrumb-item">Customers</li>
    <li class="breadcrumb-item active">Statement</li>
  <?php echo $__env->renderComponent(); ?>

  <div class="container-fluid">
      <div class="row">
          <div class="col-lg-4">
              <div class="card">
                  <div class="card-body">
                      <h5 class="mb-1"><?php echo e(strtoupper($customer->name)); ?></h5>
                      <?php if($customer->phone): ?><div><i class="icofont icofont-phone"></i> +255<?php echo e($customer->phone); ?></div><?php endif; ?>
                      <?php if($customer->email): ?><div><i class="icofont icofont-email"></i> <?php echo e($customer->email); ?></div><?php endif; ?>
                      <?php if($customer->tin): ?><div><small class="text-muted">TIN: <?php echo e($customer->tin); ?></small></div><?php endif; ?>
                      <?php if($customer->physical_addres): ?><div><small class="text-muted"><?php echo e($customer->physical_addres); ?></small></div><?php endif; ?>
                      <hr>
                      <div class="d-flex justify-content-between"><span>Unpaid invoices</span><strong><?php echo e($invoices->count()); ?></strong></div>
                      <div class="d-flex justify-content-between"><span>Total invoiced</span><strong><?php echo e(number_format($totals['total'], 0)); ?></strong></div>
                      <div class="d-flex justify-content-between"><span>Total paid</span><strong><?php echo e(number_format($totals['paid'], 0)); ?></strong></div>
                      <div class="d-flex justify-content-between fs-5 mt-2 text-danger"><span>Balance due</span><strong><?php echo e(number_format($totals['balance'], 0)); ?> TZS</strong></div>
                  </div>
              </div>
          </div>

          <div class="col-lg-8">
              <div class="card">
                  <div class="card-header"><h5 class="mb-0">Unpaid Invoices</h5></div>
                  <div class="card-body p-0">
                      <div class="table-responsive">
                          <table class="table table-sm table-hover mb-0 align-middle">
                              <thead>
                                  <tr>
                                      <th>#</th>
                                      <th>Invoice No</th>
                                      <th>Invoice Date</th>
                                      <th class="text-end">Age (days)</th>
                                      <th>Status</th>
                                      <th class="text-end">Total</th>
                                      <th class="text-end">Paid</th>
                                      <th class="text-end">Remaining</th>
                                  </tr>
                              </thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                  <tr>
                                      <td><?php echo e($loop->iteration); ?></td>
                                      <td><a href="<?php echo e(route('invoice-preview', $invoice->id)); ?>" target="_blank"><?php echo e(\App\Http\Controllers\Stock\CustomerStatementController::invoiceNumber($invoice)); ?></a></td>
                                      <td><?php echo e(optional($invoice->invoice_date)->format('d M Y')); ?></td>
                                      <td class="text-end"><?php echo e($invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->startOfDay()->diffInDays(today()) : ''); ?></td>
                                      <td><span class="badge bg-light text-dark border"><?php echo e($invoice->status); ?></span></td>
                                      <td class="text-end"><?php echo e(number_format($invoice->total_invoice_amount, 0)); ?></td>
                                      <td class="text-end"><?php echo e(number_format($invoice->amount_paid, 0)); ?></td>
                                      <td class="text-end fw-semibold"><?php echo e(number_format($invoice->amount_remained, 0)); ?></td>
                                  </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                  <tr><td colspan="8" class="text-center text-muted py-4">This customer has no unpaid invoices.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                              <?php if($invoices->count()): ?>
                              <tfoot>
                                  <tr class="fw-bold">
                                      <td colspan="5">Total</td>
                                      <td class="text-end"><?php echo e(number_format($totals['total'], 0)); ?></td>
                                      <td class="text-end"><?php echo e(number_format($totals['paid'], 0)); ?></td>
                                      <td class="text-end text-danger"><?php echo e(number_format($totals['balance'], 0)); ?></td>
                                  </tr>
                              </tfoot>
                              <?php endif; ?>
                          </table>
                      </div>
                  </div>
              </div>
          </div>
      </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/customer-statement.blade.php ENDPATH**/ ?>