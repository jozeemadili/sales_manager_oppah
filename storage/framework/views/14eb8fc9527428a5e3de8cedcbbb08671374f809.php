<?php $__env->startSection('title'); ?>
    <?php echo e(ucfirst(str_replace('-', ' ', Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php $__env->startComponent('components.breadcrumb'); ?>
        <?php $__env->slot('breadcrumb_title'); ?>
            <h3><?php echo e(ucfirst(str_replace('-', ' ', Route::currentRouteName()))); ?></h3>
        <?php $__env->endSlot(); ?>
        <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
        <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
    <?php echo $__env->renderComponent(); ?>

    <div class="container-fluid">

        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="icon-info-alt txt-danger"></i> <?php echo e($error); ?>

                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php if($message = Session::get('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="icofont icofont-check-circled"></i> <?php echo $message; ?>

                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php if(isset($Products) && count($Products) > 0): ?>
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="mb-3">Store Summary</h5>

                            <div class="row mb-4">
                            <div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header bg-primary text-white">General Summary</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Products</span>
                    <strong><?php echo e(count($AllProducts)); ?></strong>
                </li>
                <?php if(Auth::user()->hasFullAccess() ): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Stock Value</span>
                    <strong>
                        <?php echo e(number_format($AllProducts->sum(fn($p) => $p->qty_remained * $p->purchasing_price), 2)); ?>

                    </strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Expected Profit</span>
                    <strong>
                        <?php echo e(number_format($AllProducts->sum(fn($p) => ($p->qty * $p->selling_price) - ($p->qty * $p->purchasing_price)), 2)); ?>

                    </strong>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header bg-success text-white">Stock Summary</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Quantity</span>
                    <strong><?php echo e(number_format($AllProducts->sum('qty'), 2)); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Quantity Remaining</span>
                    <strong><?php echo e(number_format($AllProducts->sum('qty_remained'), 2)); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Sold Quantity </span>
                    <strong>
                        <?php echo e(number_format($AllProducts->sum('qty')-$AllProducts->sum('qty_remained'), 2)); ?>

                    </strong>
                </li>
            </ul>
        </div>
    </div>
</div>

                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>#</th>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Store</th>
                                            <th>Barcode</th>
                                            <th>Qty Recorded</th>
                                            <th>Qty Remained</th>
                                            <?php if(Auth::user()->hasFullAccess() ): ?>
                                            <th>Purchasing Price</th>
                                            <?php endif; ?>
                                            <th>Selling Price</th>
                                            <?php if(Auth::user()->hasFullAccess() ): ?>
                                            <th>Expected Profit/Loss</th>
                                            <?php endif; ?>
                                            
                                            <th>Status</th>
                                            <th>Created By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__currentLoopData = $Products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php
                                                $profit = ($product->qty * $product->selling_price) - ($product->qty * $product->purchasing_price);
                                            ?>
                                            <tr>
                                                <td><?php echo e($loop->iteration); ?></td>
                                                <td><?php echo e(strtoupper($product->product_name)); ?></td>
                                                <td><?php echo e(strtoupper($product->Category->name)); ?></td>
                                                <td><?php echo e(strtoupper($product->Store->name)); ?></td>
                                                <td><?php echo e($product->barcode); ?></td>
                                                <td><?php echo e(number_format($product->qty, 2)); ?></td>
                                                
                                                <td><?php echo e(number_format($product->qty_remained, 2)); ?></td>
                                                <?php if(Auth::user()->hasFullAccess() ): ?>
                                                <td><?php echo e(number_format($product->purchasing_price, 2)); ?></td>
                                                <?php endif; ?>
                                                <td><?php echo e(number_format($product->selling_price, 2)); ?></td>
                                                <?php if(Auth::user()->hasFullAccess() ): ?>
                                                <td style="color: <?php echo e($profit < 0 ? 'red' : 'green'); ?>;">
                                                    <?php echo e(number_format($profit, 2)); ?>

                                                </td>
                                                <?php endif; ?>
                                                <td><?php echo e($product->status); ?></td>
                                                <td><?php echo e($product->user->first_name); ?></td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-3">
                                <?php echo e($Products->links()); ?>

                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="icon-info-alt"></i> No Records Found.
                    <button class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/tuli_sales_management/store-preview.blade.php ENDPATH**/ ?>