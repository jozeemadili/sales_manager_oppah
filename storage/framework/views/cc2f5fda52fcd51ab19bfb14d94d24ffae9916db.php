<?php $__env->startSection('title'); ?>
Daily Profit (<?php echo e($moduleLabel); ?>)
<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<style>
    .pf-hero { border-radius: 16px; padding: 20px 24px; color: #fff; background: linear-gradient(120deg, #1e7a4c, #2fae6e); }
    .pf-hero.loss { background: linear-gradient(120deg, #a93226, #d9534f); }
    .pf-hero.none { background: linear-gradient(120deg, #5d6d7e, #85929e); }
    .pf-hero h4, .pf-hero h2 { color: #fff; margin: 0; }
    .pf-hero .sw { color: rgba(255,255,255,.85); font-size: 13px; }
    .pf-hero .big { font-size: 34px; font-weight: 800; line-height: 1.1; }
    .pf-hero .chip { background: rgba(255,255,255,.2); border-radius: 30px; padding: 4px 12px; font-size: 13px; display: inline-block; }
    .formula { display: flex; flex-wrap: wrap; align-items: stretch; gap: 8px; }
    .formula .box { flex: 1 1 140px; background: #fff; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); padding: 14px 16px; }
    .formula .box .label { font-size: 12px; font-weight: 700; color: #495057; }
    .formula .box .sw { font-size: 11px; color: #8a94a0; }
    .formula .box .value { font-size: 21px; font-weight: 800; color: #1d2733; margin-top: 4px; }
    .formula .box.result { background: #eafaf1; }
    .formula .box.result.neg { background: #fdecea; }
    .formula .op { align-self: center; font-size: 26px; font-weight: 800; color: #adb5bd; }
    .hl { border: 0; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); height: 100%; margin: 0; }
    .hl .label { font-size: 12px; font-weight: 600; color: #495057; }
    .hl .sw { font-size: 11px; color: #8a94a0; }
    .hl .value { font-size: 18px; font-weight: 800; }
    .quick-chips .btn { border-radius: 30px; }
    .profit-table th { font-size: 12px; white-space: nowrap; vertical-align: bottom; }
    .profit-table th .sw { display: block; font-weight: 400; color: #8a94a0; font-size: 11px; }
    .profit-table td { white-space: nowrap; vertical-align: middle; }
    .profit-table tr.empty td { color: #b8c0c8; }
    .profit-table tr.active-day { background: #eef4ff; }
    .profit-table a.day-link { font-weight: 700; text-decoration: none; }
    .verdict { font-size: 11px; font-weight: 700; border-radius: 30px; padding: 2px 8px; }
    .verdict.pos { background: #e3f6ec; color: #1e7a4c; } .verdict.neg { background: #fdecea; color: #c0392b; }
    .pos { color: #1e7a4c; } .neg { color: #c0392b; }
    .net-bar { width: 70px; height: 6px; background: #eef1f5; border-radius: 4px; overflow: hidden; display: inline-block; vertical-align: middle; margin-left: 6px; }
    .net-bar span { display: block; height: 100%; }
    .net-bar span.pos { background: #2fae6e; } .net-bar span.neg { background: #d9534f; }
    .pf-section-title { font-weight: 700; margin-bottom: 2px; }
    .pf-section-sub { font-size: 12px; color: #8a94a0; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Daily Profit <small class="text-muted">— <?php echo e($moduleLabel); ?></small></h3>
    <?php $__env->endSlot(); ?>
    <?php $__env->slot('breadcrumb_action_buttons'); ?>
      <li><a class="btn btn-outline-success" href="<?php echo e(route($route, ['from' => $from, 'to' => $to, 'export' => 'csv'])); ?>"><i class="icofont icofont-download"></i> Download Excel (CSV)</a></li>
    <?php $__env->endSlot(); ?>
    <li class="breadcrumb-item"><?php echo e($breadcrumb); ?></li>
    <li class="breadcrumb-item active">Daily Profit</li>
  <?php echo $__env->renderComponent(); ?>

  <?php
    $m = fn ($v) => number_format($v, 0);
    $cls = fn ($v) => $v < 0 ? 'neg' : ($v > 0 ? 'pos' : '');
    $periodLabel = \Carbon\Carbon::parse($from)->format('d M Y').($from === $to ? '' : ' – '.\Carbon\Carbon::parse($to)->format('d M Y'));
    $active = $days->filter(fn ($r) => $r['sales'] != 0 || $r['expenses'] != 0);
    $best = $active->sortByDesc('net')->first();
    $worst = $active->sortBy('net')->first();
    $profitDays = $active->where('net', '>', 0)->count();
    $lossDays = $active->where('net', '<', 0)->count();
    $maxAbs = $active->map(fn ($r) => abs($r['net']))->max() ?: 1;
    $state = $active->isEmpty() ? 'none' : ($totals['net'] < 0 ? 'loss' : 'profit');
    $quick = [
        'Today · Leo' => [date('Y-m-d'), date('Y-m-d')],
        'Yesterday · Jana' => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
        'Last 7 days · Siku 7' => [now()->subDays(6)->toDateString(), date('Y-m-d')],
        'This month · Mwezi huu' => [now()->startOfMonth()->toDateString(), date('Y-m-d')],
        'Last month · Mwezi uliopita' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
  ?>

  <div class="container-fluid">
      <!-- The answer first: did we make money? -->
      <div class="pf-hero <?php echo e($state === 'loss' ? 'loss' : ($state === 'none' ? 'none' : '')); ?> mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
              <h4>Did we make money? <span class="sw">· Tumepata faida?</span></h4>
              <div class="mt-1"><span class="chip"><i class="icofont icofont-calendar"></i> <?php echo e($periodLabel); ?></span>
                  <?php if($storeName): ?><span class="chip ms-1"><i class="icofont icofont-building-alt"></i> <?php echo e($storeName); ?></span><?php endif; ?></div>
          </div>
          <div class="text-end">
              <?php if($state === 'none'): ?>
                  <div class="big">No sales</div><div class="sw">Hakuna mauzo wala matumizi kwa kipindi hiki</div>
              <?php elseif($state === 'loss'): ?>
                  <div class="sw">LOSS · HASARA</div><div class="big"><?php echo e($m(abs($totals['net']))); ?> TZS</div>
              <?php else: ?>
                  <div class="sw">PROFIT · FAIDA</div><div class="big"><?php echo e($m($totals['net'])); ?> TZS</div>
              <?php endif; ?>
          </div>
      </div>

      <!-- How it is worked out -->
      <div class="formula mb-2">
          <div class="box"><div class="label">Sales</div><div class="sw">Mauzo (cash + invoices)</div><div class="value"><?php echo e($m($totals['sales'])); ?></div></div>
          <div class="op">−</div>
          <div class="box"><div class="label">Cost of goods</div><div class="sw">Bei ya kununua bidhaa zilizouzwa</div><div class="value"><?php echo e($m($totals['cost'])); ?></div></div>
          <div class="op">−</div>
          <div class="box"><div class="label">Daily expenses</div><div class="sw">Matumizi ya kila siku</div><div class="value"><?php echo e($m($totals['expenses'])); ?></div></div>
          <div class="op">=</div>
          <div class="box result <?php echo e($totals['net'] < 0 ? 'neg' : ''); ?>"><div class="label">Net profit</div><div class="sw">Faida halisi</div><div class="value <?php echo e($cls($totals['net'])); ?>"><?php echo e($m($totals['net'])); ?></div></div>
      </div>
      <p class="text-muted small mb-3">
          Profit before expenses (faida kabla ya matumizi): <strong class="<?php echo e($cls($totals['gross'])); ?>"><?php echo e($m($totals['gross'])); ?></strong>.
          <?php if($totals['margin'] !== null): ?>
              Out of every <strong>100 TZS</strong> sold, you kept <strong class="<?php echo e($cls($totals['net'])); ?>"><?php echo e(number_format($totals['margin'], 0)); ?> TZS</strong> as profit
              <span class="text-muted">(kati ya kila 100 TZS ya mauzo, faida ni <?php echo e(number_format($totals['margin'], 0)); ?> TZS)</span>.
          <?php endif; ?>
      </p>

      <!-- Highlights -->
      <?php if($active->isNotEmpty()): ?>
      <div class="row g-3 mb-3">
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Best day</div><div class="sw">Siku bora</div>
              <div class="value pos"><?php echo e($m($best['net'])); ?></div><small class="text-muted"><?php echo e(\Carbon\Carbon::parse($best['date'])->format('D d M')); ?></small>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Weakest day</div><div class="sw">Siku dhaifu</div>
              <div class="value <?php echo e($cls($worst['net'])); ?>"><?php echo e($m($worst['net'])); ?></div><small class="text-muted"><?php echo e(\Carbon\Carbon::parse($worst['date'])->format('D d M')); ?></small>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Average profit per day</div><div class="sw">Wastani wa faida kwa siku (<?php echo e($active->count()); ?> working days)</div>
              <div class="value <?php echo e($cls($totals['net'])); ?>"><?php echo e($m($totals['net'] / $active->count())); ?></div>
          </div></div></div>
          <div class="col-xl-3 col-6"><div class="card hl"><div class="card-body p-3">
              <div class="label">Profit days / Loss days</div><div class="sw">Siku za faida / siku za hasara</div>
              <div class="value"><span class="pos"><?php echo e($profitDays); ?></span> <span class="text-muted">/</span> <span class="neg"><?php echo e($lossDays); ?></span></div>
          </div></div></div>
      </div>
      <?php endif; ?>

      <!-- Period -->
      <div class="card">
          <div class="card-body">
              <div class="pf-section-title"><i class="icofont icofont-calendar"></i> Choose dates <small class="text-muted fw-normal">· Chagua tarehe</small></div>
              <div class="quick-chips d-flex flex-wrap gap-2 my-2">
                  <?php $__currentLoopData = $quick; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => [$qf, $qt]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <a class="btn btn-sm <?php echo e($from === $qf && $to === $qt ? 'btn-primary' : 'btn-outline-secondary'); ?>" href="<?php echo e(route($route, ['from' => $qf, 'to' => $qt] + ($qf === $qt ? ['day' => $qf] : []))); ?>"><?php echo e($label); ?></a>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </div>
              <form method="get" action="<?php echo e(route($route)); ?>" class="row g-2 align-items-end">
                  <div class="col-sm-4 col-6">
                      <label class="form-label mb-1">From <small class="text-muted">· Kuanzia</small></label>
                      <input type="date" name="from" value="<?php echo e($from); ?>" class="form-control" max="<?php echo e(date('Y-m-d')); ?>">
                  </div>
                  <div class="col-sm-4 col-6">
                      <label class="form-label mb-1">To <small class="text-muted">· Hadi</small></label>
                      <input type="date" name="to" value="<?php echo e($to); ?>" class="form-control" max="<?php echo e(date('Y-m-d')); ?>">
                  </div>
                  <div class="col-sm-4">
                      <button class="btn btn-primary w-100" type="submit"><i class="icofont icofont-search-1"></i> Show · Onyesha</button>
                  </div>
              </form>
              <small class="text-muted d-block mt-2">For one date, put the same day in From and To. · Kwa siku moja, weka tarehe ile ile kwenye Kuanzia na Hadi.</small>
          </div>
      </div>

      <?php if($day): ?>
      <!-- One day opened -->
      <div class="card border-primary">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                  <h5 class="mb-0"><?php echo e(\Carbon\Carbon::parse($day)->format('l, d M Y')); ?></h5>
                  <?php if($dayRow): ?>
                      <small class="text-muted">Sales <?php echo e($m($dayRow['sales'])); ?> − Cost <?php echo e($m($dayRow['cost'])); ?> − Expenses <?php echo e($m($dayRow['expenses'])); ?> =
                          <strong class="<?php echo e($cls($dayRow['net'])); ?>"><?php echo e($m($dayRow['net'])); ?> <?php echo e($dayRow['net'] < 0 ? '(Hasara)' : '(Faida)'); ?></strong></small>
                  <?php endif; ?>
              </div>
              <a class="btn btn-light btn-sm" href="<?php echo e(route($route, ['from' => $from, 'to' => $to])); ?>">✕ Close</a>
          </div>
          <div class="card-body">
              <div class="row g-4">
                  <div class="col-lg-8">
                      <h6>What was sold <small class="text-muted">· Bidhaa zilizouzwa</small></h6>
                      <?php if($dayProducts->isEmpty()): ?>
                          <p class="text-muted">No sales on this day. · Hakuna mauzo siku hii.</p>
                      <?php else: ?>
                      <div class="table-responsive">
                          <table class="table table-sm profit-table">
                              <thead><tr><th>Product <span class="sw">Bidhaa</span></th><th class="text-end">Qty <span class="sw">Idadi</span></th><th class="text-end">Sold for <span class="sw">Mauzo</span></th><th class="text-end">Bought for <span class="sw">Gharama</span></th><th class="text-end">Profit <span class="sw">Faida</span></th></tr></thead>
                              <tbody>
                              <?php $__currentLoopData = $dayProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                  <?php $pp = $p->sales - $p->cost; ?>
                                  <tr>
                                      <td><?php echo e(strtoupper($p->product_name)); ?></td>
                                      <td class="text-end"><?php echo e(rtrim(rtrim(number_format($p->qty, 2), '0'), '.')); ?> <?php echo e($p->unit_of_measuer); ?></td>
                                      <td class="text-end"><?php echo e($m($p->sales)); ?></td>
                                      <td class="text-end"><?php echo e($m($p->cost)); ?></td>
                                      <td class="text-end fw-bold <?php echo e($cls($pp)); ?>"><?php echo e($m($pp)); ?></td>
                                  </tr>
                              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                              </tbody>
                              <tfoot class="fw-bold"><tr><td>Total</td><td></td><td class="text-end"><?php echo e($m($dayProducts->sum('sales'))); ?></td><td class="text-end"><?php echo e($m($dayProducts->sum('cost'))); ?></td><td class="text-end"><?php echo e($m($dayProducts->sum('sales') - $dayProducts->sum('cost'))); ?></td></tr></tfoot>
                          </table>
                      </div>
                      <?php endif; ?>
                  </div>
                  <div class="col-lg-4">
                      <h6>Money spent <small class="text-muted">· Matumizi</small></h6>
                      <?php if($dayExpenses->isEmpty()): ?>
                          <p class="text-muted">No expenses on this day. · Hakuna matumizi siku hii.</p>
                      <?php else: ?>
                      <table class="table table-sm">
                          <tbody>
                          <?php $__currentLoopData = $dayExpenses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                              <tr><td><?php echo e(strtoupper($e->name)); ?><?php if($e->description && $e->description !== 'na'): ?><br><small class="text-muted"><?php echo e($e->description); ?></small><?php endif; ?></td><td class="text-end"><?php echo e($m($e->amount)); ?></td></tr>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                          </tbody>
                          <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end"><?php echo e($m($dayExpenses->sum('amount'))); ?></td></tr></tfoot>
                      </table>
                      <?php endif; ?>
                  </div>
              </div>
          </div>
      </div>
      <?php endif; ?>

      <!-- Day by day -->
      <div class="card">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                  <div class="pf-section-title">Profit for each day <small class="text-muted fw-normal">· Faida ya kila siku</small></div>
                  <div class="pf-section-sub">Click a date to see what was sold and spent that day. · Bofya tarehe kuona ilichouza na matumizi.</div>
              </div>
              <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox" id="showEmpty">
                  <label class="form-check-label small" for="showEmpty">Show days with no sales</label>
              </div>
          </div>
          <div class="card-body pt-0">
              <div class="table-responsive">
                  <table class="table table-hover profit-table">
                      <thead>
                          <tr>
                              <th>Date <span class="sw">Tarehe</span></th>
                              <th class="text-end">Sales <span class="sw">Mauzo</span></th>
                              <th class="text-end">Cost of goods <span class="sw">Gharama ya bidhaa</span></th>
                              <th class="text-end">Expenses <span class="sw">Matumizi</span></th>
                              <th class="text-end">Net profit <span class="sw">Faida halisi</span></th>
                              <th></th>
                          </tr>
                      </thead>
                      <tbody>
                      <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                          <?php $empty = $r['sales'] == 0 && $r['expenses'] == 0; ?>
                          <tr class="<?php echo e($empty ? 'empty' : ''); ?> <?php echo e($day === $r['date'] ? 'active-day' : ''); ?>" <?php if($empty): ?> style="display:none" <?php endif; ?>>
                              <td>
                                  <?php if($empty): ?>
                                      <?php echo e(\Carbon\Carbon::parse($r['date'])->format('D d M Y')); ?>

                                  <?php else: ?>
                                      <a class="day-link" href="<?php echo e(route($route, ['from' => $from, 'to' => $to, 'day' => $r['date']])); ?>"><?php echo e(\Carbon\Carbon::parse($r['date'])->format('D d M Y')); ?></a>
                                  <?php endif; ?>
                              </td>
                              <td class="text-end"><?php echo e($m($r['sales'])); ?></td>
                              <td class="text-end"><?php echo e($m($r['cost'])); ?></td>
                              <td class="text-end"><?php echo e($m($r['expenses'])); ?></td>
                              <td class="text-end fw-bold <?php echo e($cls($r['net'])); ?>">
                                  <?php echo e($m($r['net'])); ?>

                                  <?php if (! ($empty)): ?><span class="net-bar"><span class="<?php echo e($r['net'] < 0 ? 'neg' : 'pos'); ?>" style="width: <?php echo e(max(3, abs($r['net']) / $maxAbs * 100)); ?>%"></span></span><?php endif; ?>
                              </td>
                              <td>
                                  <?php if (! ($empty)): ?>
                                      <?php if($r['net'] < 0): ?><span class="verdict neg">Loss · Hasara</span><?php else: ?><span class="verdict pos">Profit · Faida</span><?php endif; ?>
                                  <?php endif; ?>
                              </td>
                          </tr>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      <?php if($active->isEmpty()): ?>
                          <tr><td colspan="6" class="text-center text-muted py-4">No sales or expenses in this period. · Hakuna mauzo wala matumizi kwa kipindi hiki.</td></tr>
                      <?php endif; ?>
                      </tbody>
                      <tfoot class="fw-bold">
                          <tr>
                              <td>Total · Jumla</td>
                              <td class="text-end"><?php echo e($m($totals['sales'])); ?></td>
                              <td class="text-end"><?php echo e($m($totals['cost'])); ?></td>
                              <td class="text-end"><?php echo e($m($totals['expenses'])); ?></td>
                              <td class="text-end <?php echo e($cls($totals['net'])); ?>"><?php echo e($m($totals['net'])); ?></td>
                              <td></td>
                          </tr>
                      </tfoot>
                  </table>
              </div>
              <small class="text-muted d-block">
                  <strong>How it is worked out · Jinsi inavyohesabiwa:</strong>
                  Sales = goods sold or invoiced that day, paid or not (items still in a cart are not counted).
                  Cost of goods = quantity sold × the product's current buying price.
                  Expenses = what was recorded in <?php echo e($moduleLabel); ?> Daily Expenses.<?php echo e($storeNote); ?>

              </small>
          </div>
      </div>
  </div>

  <script>
      document.getElementById('showEmpty').addEventListener('change', function () {
          var show = this.checked;
          document.querySelectorAll('.profit-table tr.empty').forEach(function (tr) { tr.style.display = show ? '' : 'none'; });
      });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/profit-report.blade.php ENDPATH**/ ?>