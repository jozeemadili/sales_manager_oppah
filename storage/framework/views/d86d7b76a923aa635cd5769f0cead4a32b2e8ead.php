<div class="row">
    <div class="col-lg-4">
        <div class="form-group">
            <label class="col-form-label">Date</label>
            <input class="form-control" type="date" name="expense_date" required
                   min="<?php echo e($minDate); ?>" max="<?php echo e(now()->toDateString()); ?>"
                   value="<?php echo e($expense ? $expense->expense_date->toDateString() : now()->toDateString()); ?>">
        </div>
    </div>
    <div class="col-lg-4">
        <div class="form-group">
            <label class="col-form-label">Expense Type</label>
            <select class="form-select" name="expense_type_id" required>
                <option value="">--- Choose ---</option>
                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($type->id); ?>" <?php if($expense && $expense->expense_type_id === $type->id): echo 'selected'; endif; ?>><?php echo e(strtoupper($type->name)); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($types->isEmpty()): ?>
                <small class="text-danger">Add an expense type first (Expense Types button).</small>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="form-group">
            <label class="col-form-label">Amount (TZS)</label>
            <input class="form-control" type="number" name="amount" required min="1" step="any"
                   value="<?php echo e($expense ? $expense->amount : ''); ?>">
        </div>
    </div>
    <div class="col-lg-4">
        <div class="form-group">
            <label class="col-form-label">Store</label>
            <input class="form-control" type="text" value="<?php echo e(strtoupper($store->name)); ?>" readonly>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="form-group">
            <label class="col-form-label">Description</label>
            <input class="form-control" type="text" name="description" maxlength="500"
                   value="<?php echo e($expense ? $expense->description : ''); ?>" placeholder="Optional">
        </div>
    </div>
</div>
<?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/partials/daily-expense-fields.blade.php ENDPATH**/ ?>