
<?php
    $n = fn ($v) => number_format((float) $v, 0);
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $sum = $ledger['summary'] ?? [];
    $tot = $ledger['totals'] ?? [];
?>
<div class="timber-ledger">
    <div style="text-align: center; font-weight: bold; font-size: 1.05em;">TIMBER CONTROL LEDGER</div>
    <div style="text-align: center; margin-bottom: 6px;">CONTROL LEDGER DATE: <strong><?php echo e(\Carbon\Carbon::parse($ledgerDate)->format('d/m/Y')); ?></strong></div>

    <table class="<?php echo e($tableClass); ?>" style="width: 100%;">
        <thead>
            <tr>
                <th rowspan="2" style="vertical-align: bottom;">AINA YA MBAO</th>
                <th colspan="3" style="text-align: center;">MBAO</th>
                <th colspan="2" style="text-align: center;">THAMANI YA MBAO</th>
                <th colspan="2" style="text-align: center;">JUMLA YA BEI</th>
            </tr>
            <tr>
                <th class="num">ZILIZOSALIA</th>
                <th class="num">ZILIZOUZWA</th>
                <th class="num">ZILIZOBAKI</th>
                <th class="num">KUNUNUA</th>
                <th class="num">KUUZIA</th>
                <th class="num">KUNUNUA</th>
                <th class="num">KUUZIA</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $ledger['rows'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
                <td><strong><?php echo e($r['type']); ?></strong></td>
                <td class="num"><?php echo e($q($r['opening'])); ?></td>
                <td class="num"><?php echo e($q($r['sold'])); ?></td>
                <td class="num"><?php echo e($q($r['remaining'])); ?></td>
                <td class="num">@ <?php echo e($n($r['unit_cost'])); ?></td>
                <td class="num">@ <?php echo e($n($r['unit_price'])); ?></td>
                <td class="num"><?php echo e($n($r['cost_total'])); ?></td>
                <td class="num"><?php echo e($n($r['sales_total'])); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="8" style="text-align: center;">No timber stock or sales today.</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td><strong>JUMLA KUU</strong></td>
                <td class="num"><?php echo e($q($tot['opening'] ?? 0)); ?></td>
                <td class="num"><?php echo e($q($tot['sold'] ?? 0)); ?></td>
                <td class="num"><?php echo e($q($tot['remaining'] ?? 0)); ?></td>
                <td class="num">&mdash;</td>
                <td class="num">&mdash;</td>
                <td class="num"><?php echo e($n($tot['cost_total'] ?? 0)); ?></td>
                <td class="num"><?php echo e($n($tot['sales_total'] ?? 0)); ?></td>
            </tr>
        </tfoot>
    </table>

    <table class="<?php echo e($tableClass); ?> ledger-summary" style="width: 100%; margin-top: 8px;">
        <tbody>
            <tr><td>JUMLA KUU YA MAUZO</td><td class="num"><strong>TSH <?php echo e($n($sum['mauzo'] ?? 0)); ?></strong></td></tr>
            <tr><td>MATUMIZI JUMLA KUU</td><td class="num"><strong>TSH <?php echo e($n($sum['matumizi_jumla'] ?? 0)); ?></strong></td></tr>
            <tr><td>&nbsp;&nbsp;&nbsp;MATUMIZI YA NDANI <small>(Daily expenses)</small></td><td class="num">TSH <?php echo e($n($sum['matumizi_ndani'] ?? 0)); ?></td></tr>
            <tr><td>&nbsp;&nbsp;&nbsp;MATUMIZI YA NJE <small>(Inventory expenses)</small></td><td class="num">TSH <?php echo e($n($sum['matumizi_nje'] ?? 0)); ?></td></tr>
            <tr><td>MADENI: YALIYOLIPWA <small>(paid today on invoices)</small></td><td class="num">TSH <?php echo e($n($sum['madeni_yaliyolipwa'] ?? 0)); ?></td></tr>
            <tr><td>&nbsp;&nbsp;&nbsp;YASIYOLIPWA <small>(unpaid, today's invoices)</small></td><td class="num">TSH <?php echo e($n($sum['madeni_yasiyolipwa'] ?? 0)); ?></td></tr>
            <tr><td>KIASI KILICHOBAKI <small>(Balance today)</small></td><td class="num"><strong>TSH <?php echo e($n($sum['kilichobaki'] ?? 0)); ?></strong></td></tr>
            <tr><td>JUMLA KUU BANK ILIYOWEKWA</td><td class="num"><strong>TSH <?php echo e($n($sum['bank_jumla'] ?? 0)); ?></strong></td></tr>
            <tr><td>BANK ACC. / BANK NAME</td><td class="num"><?php echo e(implode(', ', $sum['bank_accounts'] ?? []) ?: '—'); ?></td></tr>
            <?php if(!empty($closedBy)): ?>
            <tr><td>IMEANDALIWA NA (Prepared by)</td><td class="num"><?php echo e(strtoupper($closedBy)); ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/partials/timber-ledger.blade.php ENDPATH**/ ?>