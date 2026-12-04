<?php $__env->startSection('title'); ?>
Top Products (<?php echo e($moduleLabel); ?>)
<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<style>
    .tp-hero { border-radius: 16px; padding: 18px 24px; color: #fff; background: linear-gradient(120deg, #1f4e8c, #3a7bd5); }
    .tp-hero h4 { color: #fff; margin: 0; }
    .tp-hero .sw { color: rgba(255,255,255,.85); font-size: 13px; }
    .tp-hero .chip { background: rgba(255,255,255,.2); border-radius: 30px; padding: 4px 12px; font-size: 13px; display: inline-block; }
    .tp-hero .stat { text-align: right; }
    .tp-hero .stat .v { font-size: 22px; font-weight: 800; line-height: 1.1; }
    .tp-card { border: 0; border-radius: 16px; box-shadow: 0 3px 14px rgba(15,26,40,.07); height: 100%; margin: 0; }
    .tp-card .card-header { background: transparent; border-bottom: 1px solid #eef1f5; padding: 14px 18px; }
    .tp-card h5 { margin: 0; font-weight: 800; }
    .tp-card .sub { font-size: 12px; color: #8a94a0; }
    .tp-row { display: flex; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px dashed #eef1f5; }
    .tp-row:last-child { border-bottom: 0; }
    .tp-rank { width: 28px; height: 28px; border-radius: 50%; background: #eef1f5; color: #495057; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; flex: none; }
    .tp-rank.r1 { background: #f6c343; color: #5c4400; } .tp-rank.r2 { background: #d5dbe1; color: #39424c; } .tp-rank.r3 { background: #e8b48a; color: #5a3110; }
    .tp-main { flex: 1; min-width: 0; }
    .tp-name { font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tp-meta { font-size: 12px; color: #8a94a0; }
    .tp-bar { height: 6px; background: #eef1f5; border-radius: 4px; overflow: hidden; margin-top: 4px; }
    .tp-bar span { display: block; height: 100%; }
    .tp-bar .move { background: #3a7bd5; } .tp-bar .gain { background: #2fae6e; } .tp-bar .loss { background: #d9534f; } .tp-bar .idle { background: #f0a04b; }
    .tp-val { text-align: right; font-weight: 800; white-space: nowrap; }
    .tp-val small { display: block; font-weight: 400; color: #8a94a0; font-size: 11px; }
    .pos { color: #1e7a4c; } .neg { color: #c0392b; }
    .quick-chips .btn { border-radius: 30px; }
    .top-table th { font-size: 12px; white-space: nowrap; vertical-align: bottom; }
    .top-table th .sw { display: block; font-weight: 400; color: #8a94a0; font-size: 11px; }
    .top-table th a { color: inherit; text-decoration: none; }
    .top-table th.sorted a { color: #3a7bd5; }
    .top-table td { white-space: nowrap; vertical-align: middle; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $m = fn ($v) => number_format($v, 0);
    $q = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.');
    $cls = fn ($v) => $v < 0 ? 'neg' : ($v > 0 ? 'pos' : '');
    $periodLabel = \Carbon\Carbon::parse($from)->format('d M Y').($from === $to ? '' : ' – '.\Carbon\Carbon::parse($to)->format('d M Y'));
    $quick = [
        'Today · Leo' => [date('Y-m-d'), date('Y-m-d')],
        'Last 7 days · Siku 7' => [now()->subDays(6)->toDateString(), date('Y-m-d')],
        'This month · Mwezi huu' => [now()->startOfMonth()->toDateString(), date('Y-m-d')],
        'Last month · Mwezi uliopita' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        'Last 3 months · Miezi 3' => [now()->subMonthsNoOverflow(3)->startOfMonth()->toDateString(), date('Y-m-d')],
    ];
    $maxQty = $moving->max('qty') ?: 1;
    $maxProfit = $profitable->map(fn ($r) => abs($r['profit']))->max() ?: 1;
    $maxIdle = $notMoving->max('value') ?: 1;
    $sortLink = fn ($key) => route($route, ['from' => $from, 'to' => $to, 'sort' => $key]);
  ?>

  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Top Products <small class="text-muted">— <?php echo e($moduleLabel); ?></small></h3>
    <?php $__env->endSlot(); ?>
    <?php $__env->slot('breadcrumb_action_buttons'); ?>
      <li><a class="btn btn-outline-success" href="<?php echo e(route($route, ['from' => $from, 'to' => $to, 'sort' => $sort, 'export' => 'csv'])); ?>"><i class="icofont icofont-download"></i> Download Excel (CSV)</a></li>
    <?php $__env->endSlot(); ?>
    <li class="breadcrumb-item"><?php echo e($breadcrumb); ?></li>
    <li class="breadcrumb-item active">Top Products</li>
  <?php echo $__env->renderComponent(); ?>

  <div class="container-fluid">
      <div class="tp-hero mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
              <h4>Which products work best? <span class="sw">· Bidhaa zipi zinafanya vizuri?</span></h4>
              <div class="mt-1"><span class="chip"><i class="icofont icofont-calendar"></i> <?php echo e($periodLabel); ?></span>
                  <?php if($storeName): ?><span class="chip ms-1"><i class="icofont icofont-building-alt"></i> <?php echo e($storeName); ?></span><?php endif; ?></div>
          </div>
          <div class="d-flex gap-4">
              <div class="stat"><div class="sw">Products sold · Bidhaa zilizouzwa</div><div class="v"><?php echo e($totals['products']); ?></div></div>
              <div class="stat"><div class="sw">Sales · Mauzo</div><div class="v"><?php echo e($m($totals['sales'])); ?></div></div>
              <div class="stat"><div class="sw">Profit · Faida (kabla ya matumizi)</div><div class="v"><?php echo e($m($totals['profit'])); ?></div></div>
          </div>
      </div>

      <div class="card">
          <div class="card-body">
              <div class="quick-chips d-flex flex-wrap gap-2 mb-2">
                  <?php $__currentLoopData = $quick; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => [$qf, $qt]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <a class="btn btn-sm <?php echo e($from === $qf && $to === $qt ? 'btn-primary' : 'btn-outline-secondary'); ?>" href="<?php echo e(route($route, ['from' => $qf, 'to' => $qt, 'sort' => $sort])); ?>"><?php echo e($label); ?></a>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </div>
              <form method="get" action="<?php echo e(route($route)); ?>" class="row g-2 align-items-end">
                  <input type="hidden" name="sort" value="<?php echo e($sort); ?>">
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
          </div>
      </div>

      <div class="row g-3 mb-3">
          <!-- Moves most -->
          <div class="col-xl-4 col-lg-6">
              <div class="card tp-card">
                  <div class="card-header">
                      <h5><i class="icofont icofont-flash"></i> Sells the most</h5>
                      <div class="sub">Bidhaa zinazotoka sana · by quantity sold</div>
                  </div>
                  <div class="card-body pt-1">
                      <?php $__empty_1 = true; $__currentLoopData = $moving; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                          <div class="tp-row">
                              <div class="tp-rank r<?php echo e($i + 1); ?>"><?php echo e($i + 1); ?></div>
                              <div class="tp-main">
                                  <div class="tp-name"><?php echo e(strtoupper($r['name'])); ?></div>
                                  <div class="tp-meta">Sold <?php echo e($r['lines']); ?> times on <?php echo e($r['days']); ?> <?php echo e($r['days'] == 1 ? 'day' : 'days'); ?> · Stock <?php echo e($q($r['stock'])); ?></div>
                                  <div class="tp-bar"><span class="move" style="width: <?php echo e(max(3, $r['qty'] / $maxQty * 100)); ?>%"></span></div>
                              </div>
                              <div class="tp-val"><?php echo e($q($r['qty'])); ?> <small><?php echo e($r['unit']); ?></small></div>
                          </div>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                          <p class="text-muted py-4 text-center mb-0">No sales in this period. · Hakuna mauzo kwa kipindi hiki.</p>
                      <?php endif; ?>
                  </div>
              </div>
          </div>

          <!-- Earns most -->
          <div class="col-xl-4 col-lg-6">
              <div class="card tp-card">
                  <div class="card-header">
                      <h5><i class="icofont icofont-money-bag"></i> Earns the most</h5>
                      <div class="sub">Bidhaa zinazoleta faida zaidi · sales − buying price</div>
                  </div>
                  <div class="card-body pt-1">
                      <?php $__empty_1 = true; $__currentLoopData = $profitable; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                          <div class="tp-row">
                              <div class="tp-rank r<?php echo e($i + 1); ?>"><?php echo e($i + 1); ?></div>
                              <div class="tp-main">
                                  <div class="tp-name"><?php echo e(strtoupper($r['name'])); ?></div>
                                  <div class="tp-meta"><?php echo e($q($r['qty'])); ?> <?php echo e($r['unit']); ?> · Sales <?php echo e($m($r['sales'])); ?><?php if($r['margin'] !== null): ?> · <?php echo e(number_format($r['margin'], 0)); ?>% margin <?php endif; ?></div>
                                  <div class="tp-bar"><span class="<?php echo e($r['profit'] < 0 ? 'loss' : 'gain'); ?>" style="width: <?php echo e(max(3, abs($r['profit']) / $maxProfit * 100)); ?>%"></span></div>
                              </div>
                              <div class="tp-val <?php echo e($cls($r['profit'])); ?>"><?php echo e($m($r['profit'])); ?> <small>TZS</small></div>
                          </div>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                          <p class="text-muted py-4 text-center mb-0">No sales in this period. · Hakuna mauzo kwa kipindi hiki.</p>
                      <?php endif; ?>
                  </div>
              </div>
          </div>

          <!-- Not selling -->
          <div class="col-xl-4 col-lg-12">
              <div class="card tp-card">
                  <div class="card-header">
                      <h5><i class="icofont icofont-clock-time"></i> Not selling</h5>
                      <div class="sub">Bidhaa zisizotoka · in stock, nothing sold in this period</div>
                  </div>
                  <div class="card-body pt-1">
                      <?php $__empty_1 = true; $__currentLoopData = $notMoving; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                          <div class="tp-row">
                              <div class="tp-main">
                                  <div class="tp-name"><?php echo e(strtoupper($r['name'])); ?></div>
                                  <div class="tp-meta">Stock <?php echo e($q($r['stock'])); ?> <?php echo e($r['unit']); ?></div>
                                  <div class="tp-bar"><span class="idle" style="width: <?php echo e(max(3, $r['value'] / $maxIdle * 100)); ?>%"></span></div>
                              </div>
                              <div class="tp-val"><?php echo e($m($r['value'])); ?> <small>TZS at buying price</small></div>
                          </div>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                          <p class="text-muted py-4 text-center mb-0">Every product in stock sold something. · Bidhaa zote zilizopo zimeuzwa.</p>
                      <?php endif; ?>
                  </div>
              </div>
          </div>
      </div>

      <!-- All products -->
      <div class="card">
          <div class="card-header">
              <div class="fw-bold">All products sold <small class="text-muted fw-normal">· Bidhaa zote zilizouzwa</small></div>
              <div class="small text-muted">Click a column title to sort by it. · Bofya kichwa cha safu kupanga.</div>
          </div>
          <div class="card-body pt-0">
              <div class="table-responsive">
                  <table class="table table-hover top-table">
                      <thead>
                          <tr>
                              <th>#</th>
                              <th>Product <span class="sw">Bidhaa</span></th>
                              <th class="text-end <?php echo e($sort === 'qty' ? 'sorted' : ''); ?>"><a href="<?php echo e($sortLink('qty')); ?>">Qty sold ▾ <span class="sw">Idadi</span></a></th>
                              <th class="text-end <?php echo e($sort === 'lines' ? 'sorted' : ''); ?>"><a href="<?php echo e($sortLink('lines')); ?>">Times sold ▾ <span class="sw">Mara</span></a></th>
                              <th class="text-end <?php echo e($sort === 'sales' ? 'sorted' : ''); ?>"><a href="<?php echo e($sortLink('sales')); ?>">Sales ▾ <span class="sw">Mauzo</span></a></th>
                              <th class="text-end">Cost <span class="sw">Gharama</span></th>
                              <th class="text-end <?php echo e($sort === 'profit' ? 'sorted' : ''); ?>"><a href="<?php echo e($sortLink('profit')); ?>">Profit ▾ <span class="sw">Faida</span></a></th>
                              <th class="text-end <?php echo e($sort === 'margin' ? 'sorted' : ''); ?>"><a href="<?php echo e($sortLink('margin')); ?>">Margin ▾ <span class="sw">Asilimia</span></a></th>
                              <th class="text-end">Stock left <span class="sw">Iliyobaki</span></th>
                          </tr>
                      </thead>
                      <tbody>
                      <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                          <tr>
                              <td class="text-muted"><?php echo e($i + 1); ?></td>
                              <td class="fw-bold"><?php echo e(strtoupper($r['name'])); ?></td>
                              <td class="text-end"><?php echo e($q($r['qty'])); ?> <?php echo e($r['unit']); ?></td>
                              <td class="text-end"><?php echo e($r['lines']); ?></td>
                              <td class="text-end"><?php echo e($m($r['sales'])); ?></td>
                              <td class="text-end"><?php echo e($m($r['cost'])); ?></td>
                              <td class="text-end fw-bold <?php echo e($cls($r['profit'])); ?>"><?php echo e($m($r['profit'])); ?></td>
                              <td class="text-end"><?php echo e($r['margin'] === null ? '—' : number_format($r['margin'], 1).'%'); ?></td>
                              <td class="text-end"><?php echo e($q($r['stock'])); ?></td>
                          </tr>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                          <tr><td colspan="9" class="text-center text-muted py-4">No sales in this period. · Hakuna mauzo kwa kipindi hiki.</td></tr>
                      <?php endif; ?>
                      </tbody>
                  </table>
              </div>
              <small class="text-muted d-block">
                  <strong>How it is worked out · Jinsi inavyohesabiwa:</strong>
                  Same sales as Daily Profit: goods sold or invoiced in the period, paid or not.
                  Profit = sales − quantity × the product's current buying price (daily expenses are not shared out per product).
                  "Times sold" = how many sale lines (receipts and invoices) included the product.<?php echo e($storeNote); ?>

              </small>
          </div>
      </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/top-products.blade.php ENDPATH**/ ?>