<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>End Day Report <?php echo e($s['business_date'] ?? ''); ?></title>
    <?php
        $color = optional($company)->color ?: '#4c73aa';
        $logo = $company ? public_path('assets/images/logo/'.strtolower($company->short_form).'.png') : null;
        $m = fn ($v) => number_format((float) $v, 2);
        $lists = $s['lists'] ?? [];
    ?>
    <style>
        @page { margin: 26px 28px 50px 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #222; }
        .header { width: 100%; border-bottom: 2px solid <?php echo e($color); ?>; padding-bottom: 6px; }
        .header td { vertical-align: middle; }
        .company-name { font-size: 14px; font-weight: bold; }
        .muted { color: #666; }
        h1 { text-align: center; font-size: 14px; margin: 12px 0 2px; color: <?php echo e($color); ?>; letter-spacing: 1px; }
        h2 { font-size: 11px; margin: 16px 0 5px; padding: 4px 6px; background: #eef2f8; border-left: 4px solid <?php echo e($color); ?>; }
        .meta { text-align: center; margin-bottom: 8px; }
        table.t { width: 100%; border-collapse: collapse; }
        table.t th { background: <?php echo e($color); ?>; color: #fff; padding: 4px 5px; font-weight: normal; text-align: left; }
        table.t td { padding: 4px 5px; border-bottom: 1px solid #e3e3e3; }
        table.t th { text-align: left; }
        table.t th[colspan] { text-align: center; }
        table.ledger-summary td { padding: 3px 5px; }
        table.t tfoot td { font-weight: bold; border-top: 1.5px solid #999; border-bottom: none; }
        .num, table.t th.num { text-align: right; white-space: nowrap; }
        table.kpi { width: 100%; border-collapse: collapse; }
        table.kpi td { padding: 5px 7px; border: 1px solid #ddd; width: 25%; }
        table.kpi .label { color: #666; font-size: 8.5px; }
        table.kpi .value { font-size: 11.5px; font-weight: bold; }
        .balance { border: 2px solid <?php echo e(($s['balance_today'] ?? 0) < 0 ? '#c0392b' : '#27ae60'); ?>; padding: 8px; margin-top: 8px; }
        .balance .value { font-size: 15px; font-weight: bold; color: <?php echo e(($s['balance_today'] ?? 0) < 0 ? '#c0392b' : '#27ae60'); ?>; }
        .warn { color: #c0392b; font-weight: bold; }
        .empty { color: #888; font-style: italic; padding: 4px 0; }
        .slip { display: inline-block; margin: 4px 6px 0 0; text-align: center; }
        .sign td { padding-top: 28px; width: 50%; }
        .footer { position: fixed; bottom: -32px; left: 0; right: 0; text-align: center; font-size: 8px; color: #777; border-top: 1px solid #ccc; padding-top: 3px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 80px;">
                <?php if($logo && file_exists($logo)): ?><img src="<?php echo e($logo); ?>" style="width: 70px;"><?php endif; ?>
            </td>
            <td>
                <div class="company-name"><?php echo e(strtoupper(optional($company)->name)); ?></div>
                <?php if($company): ?>
                    <div class="muted">+255<?php echo e($company->phone_number); ?> | <?php echo e($company->email_address); ?> | P.O.BOX <?php echo e($company->postal_address); ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <h1>END OF DAY REPORT &mdash; <?php echo e(strtoupper($s['store'] ?? '')); ?></h1>
    <div class="meta">
        Business date: <strong><?php echo e(\Carbon\Carbon::parse($s['business_date'])->format('l, d M Y')); ?></strong>
        &middot; Closed by <strong><?php echo e(optional($closure->closer)->first_name); ?></strong> at <?php echo e($closure->closed_at->format('d M Y H:i')); ?>

        <?php if($closure->status === 'Reopened'): ?>
            <br><span class="warn">Re-opened by <?php echo e(optional($closure->reopener)->first_name); ?> at <?php echo e(optional($closure->reopened_at)->format('d M Y H:i')); ?></span>
        <?php endif; ?>
    </div>

    <?php if(!empty($s['ledger'])): ?>
    <h2>Timber Control Ledger</h2>
    <?php echo $__env->make('admin.sales_management.partials.timber-ledger', ['ledger' => $s['ledger'], 'ledgerDate' => $s['business_date'], 'tableClass' => 't', 'closedBy' => optional($closure->closer)->first_name], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>

    <h2>Summary</h2>
    <table class="kpi">
        <tr>
            <td><div class="label">Stock Value (Selling Price)</div><div class="value"><?php echo e($m($s['stock_selling'])); ?></div></td>
            <td><div class="label">Stock Value (Cost Price)</div><div class="value"><?php echo e($m($s['stock_cost'])); ?></div></td>
            <td><div class="label">Total Generated (Today)</div><div class="value"><?php echo e($m($s['generated_today'])); ?></div></td>
            <td><div class="label">Total Paid (Today)</div><div class="value"><?php echo e($m($s['paid_today'])); ?></div></td>
        </tr>
        <tr>
            <td><div class="label">Remaining Unpaid (Today)</div><div class="value"><?php echo e($m($s['unpaid_today'])); ?></div></td>
            <td><div class="label">Total Unpaid (All Time)</div><div class="value"><?php echo e($m($s['unpaid_all'])); ?></div></td>
            <td><div class="label">Inventory Expenses (Today)</div><div class="value"><?php echo e($m($s['inventory_expenses_today'])); ?></div></td>
            <td><div class="label">Daily Expenses (Today)</div><div class="value"><?php echo e($m($s['daily_expenses_today'])); ?></div></td>
        </tr>
    </table>

    <div class="balance">
        <table style="width: 100%;"><tr>
            <td>
                <div class="label muted">BALANCE (TODAY) = Paid <?php echo e($m($s['paid_today'])); ?> &minus; Inventory exp. <?php echo e($m($s['inventory_expenses_today'])); ?> &minus; Daily exp. <?php echo e($m($s['daily_expenses_today'])); ?></div>
                <div class="value"><?php echo e($m($s['balance_today'])); ?> TZS</div>
            </td>
            <td class="num">
                Deposited to bank: <strong><?php echo e($m($s['deposited_today'])); ?></strong><br>
                Left to deposit: <strong class="<?php echo e(($s['left_to_deposit'] ?? 0) > 0 ? 'warn' : ''); ?>"><?php echo e($m($s['left_to_deposit'])); ?></strong>
            </td>
        </tr></table>
    </div>

    
    <?php $__currentLoopData = [
        'generated_today' => 'Total Generated Amount (Today)',
        'paid_today' => 'Total Paid Amount (Today)',
        'unpaid_today' => 'Remaining (Unpaid) Amount (Today)',
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $title): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php $list = $lists[$key] ?? ['rows' => [], 'total' => 0, 'count' => 0]; ?>
        <h2><?php echo e($title); ?> &mdash; <?php echo e($m($list['total'])); ?> (<?php echo e($list['count']); ?>)</h2>
        <?php if(count($list['rows'])): ?>
            <?php if($key === 'paid_today'): ?>
            <table class="t">
                <thead><tr><th>Time</th><th>Receipt</th><th>Invoice</th><th>Customer</th><th>Channel</th><th>Received By</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    <?php $__currentLoopData = $list['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($r['time']); ?></td><td><?php echo e($r['receipt']); ?></td>
                        <td><?php echo e($r['invoice_id'] ? 'OP000'.$r['invoice_id'].'/025' : 'Quick Sale'); ?></td>
                        <td><?php echo e(strtoupper($r['customer'])); ?></td><td><?php echo e($r['channel']); ?></td><td><?php echo e($r['by']); ?></td>
                        <td class="num"><?php echo e($m($r['amount'])); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
                <tfoot><tr><td colspan="6">Total</td><td class="num"><?php echo e($m($list['total'])); ?></td></tr></tfoot>
            </table>
            <?php else: ?>
            <table class="t">
                <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Status</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Remaining</th></tr></thead>
                <tbody>
                    <?php $__currentLoopData = $list['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($r['id'] ? 'OP000'.$r['id'].'/025' : '—'); ?></td><td><?php echo e($r['date']); ?></td>
                        <td><?php echo e(strtoupper($r['customer'])); ?></td><td><?php echo e($r['status']); ?></td>
                        <td class="num"><?php echo e($m($r['total'])); ?></td><td class="num"><?php echo e($m($r['paid'])); ?></td><td class="num"><?php echo e($m($r['remained'])); ?></td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
                <tfoot><tr><td colspan="4">Total</td>
                    <td class="num"><?php echo e($m(collect($list['rows'])->sum('total'))); ?></td>
                    <td class="num"><?php echo e($m(collect($list['rows'])->sum('paid'))); ?></td>
                    <td class="num"><?php echo e($m(collect($list['rows'])->sum('remained'))); ?></td></tr></tfoot>
            </table>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty">None.</div>
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php $unpaid = $lists['unpaid_all'] ?? ['customers' => [], 'total' => 0, 'count' => 0]; ?>
    <h2>Total Unpaid Amount (All Time) &mdash; <?php echo e($m($unpaid['total'])); ?> (<?php echo e($unpaid['count']); ?> invoices)</h2>
    <?php if(count($unpaid['customers'])): ?>
    <table class="t">
        <thead><tr><th>Customer</th><th>Phone</th><th class="num">Invoices</th><th class="num">Oldest (days)</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Remaining</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $unpaid['customers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <td><?php echo e(strtoupper($c['name'])); ?></td><td><?php echo e($c['phone'] ? '+255'.$c['phone'] : ''); ?></td>
                <td class="num"><?php echo e($c['invoices']); ?></td><td class="num"><?php echo e($c['oldest_days']); ?></td>
                <td class="num"><?php echo e($m($c['total'])); ?></td><td class="num"><?php echo e($m($c['paid'])); ?></td><td class="num"><?php echo e($m($c['remained'])); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
        <tfoot><tr><td colspan="4"><?php echo e(count($unpaid['customers'])); ?> customers</td>
            <td class="num"><?php echo e($m(collect($unpaid['customers'])->sum('total'))); ?></td>
            <td class="num"><?php echo e($m(collect($unpaid['customers'])->sum('paid'))); ?></td>
            <td class="num"><?php echo e($m(collect($unpaid['customers'])->sum('remained'))); ?></td></tr></tfoot>
    </table>
    <?php else: ?>
        <div class="empty">None.</div>
    <?php endif; ?>

    <h2>Daily Expenses (Today) &mdash; <?php echo e($m($s['daily_expenses_today'])); ?></h2>
    <?php if(count($s['daily_by_type'] ?? [])): ?>
    <table class="t" style="margin-bottom: 6px;">
        <thead><tr><th>Expense Type</th><th class="num">Entries</th><th class="num">Amount</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $s['daily_by_type']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e(strtoupper($t['name'])); ?></td><td class="num"><?php echo e($t['entries']); ?></td><td class="num"><?php echo e($m($t['total'])); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <table class="t">
        <thead><tr><th>Time</th><th>Expense</th><th>Description</th><th>Recorded By</th><th class="num">Amount</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $s['daily_entries']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($e['time']); ?></td><td><?php echo e(strtoupper($e['type'])); ?></td><td><?php echo e($e['description']); ?></td><td><?php echo e($e['by']); ?></td><td class="num"><?php echo e($m($e['amount'])); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="empty">No daily expenses recorded today.</div>
    <?php endif; ?>

    <h2>Bank Deposits (Today) &mdash; <?php echo e($m($s['deposited_today'])); ?></h2>
    <?php if(count($s['deposits'] ?? [])): ?>
    <table class="t">
        <thead><tr><th>Time</th><th>Bank</th><th>Account</th><th>By</th><th class="num">Amount</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $s['deposits']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr><td><?php echo e($d['time']); ?></td><td><?php echo e(strtoupper($d['bank'])); ?></td><td><?php echo e($d['account']); ?></td><td><?php echo e($d['by']); ?></td><td class="num"><?php echo e($m($d['amount'])); ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <div>
        <?php $__currentLoopData = $s['deposits']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php $__currentLoopData = $d['slips']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slip): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="slip">
                    <?php if(!empty($slip['file'])): ?>
                        <img src="<?php echo e($slip['file']); ?>" style="max-width: 160px; max-height: 210px; border: 1px solid #ccc;">
                    <?php else: ?>
                        <div style="border: 1px solid #ccc; padding: 18px 10px;">PDF slip</div>
                    <?php endif; ?>
                    <div class="muted"><?php echo e(strtoupper($d['bank'])); ?> &middot; <?php echo e($m($d['amount'])); ?></div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php else: ?>
        <div class="empty">No bank deposit recorded today.</div>
    <?php endif; ?>
    <?php if(($s['left_to_deposit'] ?? 0) > 0): ?>
        <div class="warn" style="margin-top: 6px;">Not yet deposited: <?php echo e($m($s['left_to_deposit'])); ?> TZS</div>
    <?php endif; ?>

    <table class="sign" style="width: 100%;">
        <tr>
            <td>Closed by: <?php echo e(optional($closure->closer)->first_name); ?> ____________________</td>
            <td>Checked by: ______________________________</td>
        </tr>
    </table>

    <div class="footer">
        <?php echo e(optional($company)->name); ?> &middot; End Day #<?php echo e($closure->id); ?> &middot; Report generated <?php echo e(now()->format('d M Y H:i')); ?>

    </div>
</body>
</html>
<?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/day-closure-pdf.blade.php ENDPATH**/ ?>