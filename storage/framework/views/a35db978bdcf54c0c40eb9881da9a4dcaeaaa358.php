<?php $__env->startSection('title'); ?>
Daily Expenses (<?php echo e($moduleLabel); ?>)
<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<style>
    .xp-hero { background: linear-gradient(120deg, #2f4f7f, #4c73aa); color: #fff; border-radius: 16px; padding: 18px 22px; }
    .xp-hero h4 { color: #fff; margin: 0; font-weight: 700; }
    .xp-hero .sw { color: rgba(255,255,255,.8); font-size: 13px; }
    .xp-hero .store-chip { background: rgba(255,255,255,.18); border-radius: 30px; padding: 4px 12px; font-size: 13px; display: inline-block; margin-top: 6px; }
    .xp-kpi { border: 0; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.07); height: 100%; margin: 0; }
    .xp-kpi .card-body { padding: 16px 18px; }
    .xp-kpi .label { font-size: 12px; font-weight: 600; color: #495057; }
    .xp-kpi .sw { font-size: 11px; color: #8a94a0; }
    .xp-kpi .value { font-size: 24px; font-weight: 800; color: #1d2733; line-height: 1.2; margin-top: 4px; }
    .xp-kpi .value small { font-size: 12px; font-weight: 600; color: #8a94a0; }
    .xp-kpi.main { background: #fff4f4; }
    .xp-kpi.main .value { color: #c0392b; }
    .xp-section-title { font-weight: 700; margin-bottom: 2px; }
    .xp-section-sub { font-size: 12px; color: #8a94a0; margin-bottom: 12px; }
    .quick-chips .btn { border-radius: 30px; }
    .type-row { display: block; text-decoration: none; color: inherit; padding: 8px 10px; border-radius: 10px; }
    .type-row:hover { background: #f4f7fb; color: inherit; }
    .type-row .bar { height: 8px; background: #eef1f5; border-radius: 6px; overflow: hidden; margin-top: 5px; }
    .type-row .bar span { display: block; height: 100%; background: #e67e22; border-radius: 6px; }
    .type-row.picked { background: #fff6ec; }
    .day-card { border: 1px solid #e6eaf0; border-radius: 12px; transition: box-shadow .15s, transform .15s; cursor: pointer; height: 100%; margin: 0; }
    .day-card:hover { box-shadow: 0 6px 16px rgba(0,0,0,.08); transform: translateY(-2px); }
    .day-card.today { border: 2px solid #4c73aa; }
    .day-card .dname { font-size: 12px; color: #6c757d; font-weight: 600; }
    .day-card .amount { font-size: 18px; font-weight: 800; color: #1d2733; }
    .day-card .bar { height: 5px; background: #eef1f5; border-radius: 4px; overflow: hidden; }
    .day-card .bar span { display: block; height: 100%; background: #4c73aa; }
    .entries-table th { font-size: 12px; white-space: nowrap; }
    .entries-table th .sw { display: block; font-weight: 400; color: #8a94a0; font-size: 11px; text-transform: none; }
    .type-pill { background: #f1f4f8; border-radius: 30px; padding: 3px 10px; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .type-picker { position: relative; }
    .type-picker summary { list-style: none; cursor: pointer; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .type-picker summary::-webkit-details-marker { display: none; }
    .type-picker .type-list { position: absolute; z-index: 1050; left: 0; right: 0; top: 100%; background: #fff; border: 1px solid #dee2e6; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,.12); max-height: 300px; overflow-y: auto; padding: 6px 0; }
    .type-picker .type-list label { display: flex; align-items: center; gap: 8px; padding: 5px 12px; margin: 0; cursor: pointer; font-size: 13px; }
    .type-picker .type-list label:hover { background: #f1f5fb; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Daily Expenses <small class="text-muted">— <?php echo e($moduleLabel); ?></small></h3>
    <?php $__env->endSlot(); ?>

    <?php $__env->slot('breadcrumb_action_buttons'); ?>
      <li><button class="btn btn-outline-primary me-2" data-bs-toggle="modal" data-bs-target="#typeModal"><i class="icofont icofont-tags"></i> Expense Types</button></li>
      <li><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newModal"><i class="icofont icofont-plus-circle"></i> Record Expense</button></li>
    <?php $__env->endSlot(); ?>

    <li class="breadcrumb-item">Expenses</li>
    <li class="breadcrumb-item active">Daily</li>
  <?php echo $__env->renderComponent(); ?>

  <?php
    $m = fn ($v) => number_format($v, 0);
    $periodLabel = \Carbon\Carbon::parse($from)->format('d M Y').($from === $to ? '' : ' – '.\Carbon\Carbon::parse($to)->format('d M Y'));
    $entryCount = $days->sum(fn ($e) => $e->count());
    $avg = $periodDays > 0 ? $total / $periodDays : 0;
    $maxDay = $days->map(fn ($e) => $e->sum('amount'))->max() ?: 1;
    $maxType = $byType->max('total') ?: 1;
    $quick = [
        'Today · Leo' => [date('Y-m-d'), date('Y-m-d')],
        'Yesterday · Jana' => [now()->subDay()->toDateString(), now()->subDay()->toDateString()],
        'This week · Wiki hii' => [now()->startOfWeek()->toDateString(), date('Y-m-d')],
        'This month · Mwezi huu' => [now()->startOfMonth()->toDateString(), date('Y-m-d')],
        'Last month · Mwezi uliopita' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
  ?>

  <div class="container-fluid">
      <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
          <i class="icon-info-alt txt-danger"></i> <?php echo e($error); ?>

          <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

      <?php if($message = Session::get('success')): ?>
      <div class="alert alert-success outline alert-dismissible fade show" role="alert">
          <i class="icofont icofont-check-circled"></i> <?php echo $message; ?>

          <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      <?php endif; ?>

      <!-- Intro: what this page is -->
      <div class="xp-hero mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
              <h4><i class="icofont icofont-money"></i> Money spent on running the shop</h4>
              <div class="sw">Matumizi ya kila siku: umeme, posho, usafiri, n.k. (sio manunuzi ya mzigo)</div>
              <span class="store-chip"><i class="icofont icofont-building-alt"></i> <?php echo e(strtoupper($store->name)); ?></span>
          </div>
          <button class="btn btn-light btn-lg" data-bs-toggle="modal" data-bs-target="#newModal"><i class="icofont icofont-plus-circle"></i> Record expense <small class="text-muted">· Ongeza matumizi</small></button>
      </div>

      <!-- Headline numbers -->
      <div class="row g-3 mb-3">
          <div class="col-xl-3 col-6">
              <div class="card xp-kpi main"><div class="card-body">
                  <div class="label">Total spent</div><div class="sw">Jumla ya matumizi · <?php echo e($periodLabel); ?></div>
                  <div class="value"><?php echo e($m($total)); ?> <small>TZS</small></div>
              </div></div>
          </div>
          <div class="col-xl-3 col-6">
              <div class="card xp-kpi"><div class="card-body">
                  <div class="label">Spent today</div><div class="sw">Matumizi ya leo · <?php echo e(now()->format('d M')); ?></div>
                  <div class="value"><?php echo e($m($todayTotal)); ?> <small>TZS</small></div>
              </div></div>
          </div>
          <div class="col-xl-3 col-6">
              <div class="card xp-kpi"><div class="card-body">
                  <div class="label">Average per day</div><div class="sw">Wastani kwa siku (<?php echo e($periodDays); ?> <?php echo e($periodDays == 1 ? 'day' : 'days'); ?>)</div>
                  <div class="value"><?php echo e($m($avg)); ?> <small>TZS</small></div>
              </div></div>
          </div>
          <div class="col-xl-3 col-6">
              <div class="card xp-kpi"><div class="card-body">
                  <div class="label">Number of expenses</div><div class="sw">Idadi ya matumizi yaliyoandikwa</div>
                  <div class="value"><?php echo e(number_format($entryCount)); ?></div>
              </div></div>
          </div>
      </div>

      <!-- Filters -->
      <div class="card">
          <div class="card-body">
              <div class="xp-section-title"><i class="icofont icofont-filter"></i> Choose period and expense <small class="text-muted fw-normal">· Chagua kipindi na aina ya matumizi</small></div>
              <div class="quick-chips d-flex flex-wrap gap-2 my-2">
                  <?php $__currentLoopData = $quick; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => [$qf, $qt]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <a class="btn btn-sm <?php echo e($from === $qf && $to === $qt ? 'btn-primary' : 'btn-outline-secondary'); ?>" href="<?php echo e(route($r['index'], ['from' => $qf, 'to' => $qt, 'type_id' => $typeIds])); ?>"><?php echo e($label); ?></a>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </div>
              <form method="get" action="<?php echo e(route($r['index'])); ?>" class="row g-2 align-items-end">
                  <div class="col-md-3 col-6">
                      <label class="col-form-label pb-1">From <small class="text-muted">· Kuanzia</small></label>
                      <input class="form-control" type="date" name="from" value="<?php echo e($from); ?>">
                  </div>
                  <div class="col-md-3 col-6">
                      <label class="col-form-label pb-1">To <small class="text-muted">· Hadi</small></label>
                      <input class="form-control" type="date" name="to" value="<?php echo e($to); ?>">
                  </div>
                  <div class="col-md-4">
                      <label class="col-form-label pb-1">Expense type <small class="text-muted">· Aina (unaweza kuchagua zaidi ya moja)</small></label>
                      <details class="type-picker" id="typePicker">
                          <summary class="form-select" id="typePickerLabel"><?php echo e(count($typeIds) ? count($typeIds).' selected' : 'All expenses'); ?></summary>
                          <div class="type-list">
                              <label class="border-bottom pb-2 mb-1"><input type="checkbox" class="form-check-input mt-0" id="typeAll" <?php if(!count($typeIds)): echo 'checked'; endif; ?>> <strong>All expenses · Yote</strong></label>
                              <?php $__currentLoopData = $filterTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                  <label><input type="checkbox" class="form-check-input mt-0 type-box" name="type_id[]" value="<?php echo e($type->id); ?>" <?php if(in_array((string) $type->id, $typeIds, true)): echo 'checked'; endif; ?>> <?php echo e(strtoupper($type->name)); ?></label>
                              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                          </div>
                      </details>
                      <script>
                          (function () {
                              var picker = document.getElementById('typePicker');
                              var all = document.getElementById('typeAll');
                              var boxes = picker.querySelectorAll('.type-box');
                              var label = document.getElementById('typePickerLabel');
                              function refresh() {
                                  var picked = Array.prototype.filter.call(boxes, function (b) { return b.checked; });
                                  all.checked = picked.length === 0;
                                  label.textContent = picked.length === 0 ? 'All expenses'
                                      : picked.length <= 2 ? picked.map(function (b) { return b.parentNode.textContent.trim(); }).join(', ')
                                      : picked.length + ' selected';
                              }
                              all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = false; }); refresh(); });
                              boxes.forEach(function (b) { b.addEventListener('change', refresh); });
                              document.addEventListener('click', function (e) { if (!picker.contains(e.target)) picker.removeAttribute('open'); });
                              refresh();
                          })();
                      </script>
                  </div>
                  <div class="col-md-2 d-flex gap-2">
                      <button class="btn btn-primary flex-fill" type="submit"><i class="icofont icofont-search-1"></i> Show</button>
                      <?php if(count($typeIds)): ?>
                          <a class="btn btn-outline-secondary" href="<?php echo e(route($r['index'], ['from' => $from, 'to' => $to])); ?>" title="Clear expense filter">✕</a>
                      <?php endif; ?>
                  </div>
              </form>
          </div>
      </div>

      <?php if($total > 0): ?>
      <div class="row g-3">
          <!-- Where the money went -->
          <div class="col-lg-5">
              <div class="card h-100 mb-0">
                  <div class="card-body">
                      <div class="xp-section-title">Where the money went</div>
                      <div class="xp-section-sub">Pesa imeenda wapi · click a type to see only it</div>
                      <?php $__currentLoopData = $byType; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                          <a class="type-row <?php echo e(in_array((string) $t->id, $typeIds, true) ? 'picked' : ''); ?>" href="<?php echo e(route($r['index'], ['from' => $from, 'to' => $to, 'type_id' => [$t->id]])); ?>">
                              <div class="d-flex justify-content-between">
                                  <span class="fw-semibold"><?php echo e(strtoupper($t->name)); ?> <small class="text-muted fw-normal">(<?php echo e($t->entries); ?>)</small></span>
                                  <span><strong><?php echo e($m($t->total)); ?></strong> <small class="text-muted"><?php echo e(number_format($t->total / $total * 100, 0)); ?>%</small></span>
                              </div>
                              <div class="bar"><span style="width: <?php echo e(max(2, $t->total / $maxType * 100)); ?>%"></span></div>
                          </a>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </div>
              </div>
          </div>

          <!-- Per day -->
          <div class="col-lg-7">
              <div class="card h-100 mb-0">
                  <div class="card-body">
                      <div class="xp-section-title">Spent each day</div>
                      <div class="xp-section-sub">Matumizi kwa kila siku · click a day to see its list</div>
                      <div class="row g-2">
                          <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $date => $entries): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                              <?php $dayTotal = $entries->sum('amount'); $isToday = $date === now()->toDateString(); ?>
                              <div class="col-6 col-md-4">
                                  <div class="card day-card <?php echo e($isToday ? 'today' : ''); ?>" data-bs-toggle="modal" data-bs-target="#dayModal<?php echo e(str_replace('-', '', $date)); ?>">
                                      <div class="card-body p-2 px-3">
                                          <div class="dname"><?php echo e($isToday ? 'TODAY · LEO' : \Carbon\Carbon::parse($date)->format('D, d M Y')); ?></div>
                                          <div class="amount"><?php echo e($m($dayTotal)); ?></div>
                                          <div class="bar mb-1"><span style="width: <?php echo e(max(3, $dayTotal / $maxDay * 100)); ?>%"></span></div>
                                          <small class="text-muted"><?php echo e($entries->count()); ?> <?php echo e($entries->count() == 1 ? 'expense' : 'expenses'); ?></small>
                                      </div>
                                  </div>
                              </div>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      </div>
                  </div>
              </div>
          </div>
      </div>
      <?php endif; ?>

      <!-- Full list -->
      <div class="card mt-3">
          <div class="card-body">
              <div class="xp-section-title">All expenses recorded</div>
              <div class="xp-section-sub">Orodha ya matumizi yote · newest first</div>
              <div class="table-responsive">
                  <?php if($expenses->count()): ?>
                  <table class="table table-hover align-middle entries-table">
                      <thead>
                          <tr>
                              <th>Date <span class="sw">Tarehe</span></th>
                              <th>Expense <span class="sw">Aina</span></th>
                              <th>Description <span class="sw">Maelezo</span></th>
                              <th class="text-end">Amount (TZS) <span class="sw">Kiasi</span></th>
                              <th>Recorded by <span class="sw">Aliyeandika</span></th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php $__currentLoopData = $expenses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $expense): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                          <tr>
                              <td class="text-nowrap"><?php echo e($expense->expense_date->format('D d M Y')); ?></td>
                              <td><span class="type-pill"><?php echo e(strtoupper(optional($expense->type)->name)); ?></span></td>
                              <td><small><?php echo e($expense->description && $expense->description !== 'na' ? $expense->description : '—'); ?></small></td>
                              <td class="text-end fw-bold"><?php echo e($m($expense->amount)); ?></td>
                              <td><small><?php echo e(optional($expense->user)->first_name); ?></small></td>
                          </tr>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      </tbody>
                  </table>
                  <?php echo e($expenses->links()); ?>

                  <?php else: ?>
                  <div class="text-center py-5">
                      <div class="fs-1">🧾</div>
                      <h6 class="mb-1">No expenses for <?php echo e($periodLabel); ?></h6>
                      <p class="text-muted mb-3">Hakuna matumizi yaliyoandikwa kwa kipindi hiki.</p>
                      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newModal"><i class="icofont icofont-plus-circle"></i> Record expense</button>
                  </div>
                  <?php endif; ?>
              </div>
          </div>
      </div>
  </div>

  <!-- NEW EXPENSE MODAL -->
  <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Record expense <small>· Ongeza matumizi</small></h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?php echo e(route($r['store'])); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <?php echo $__env->make('admin.sales_management.partials.daily-expense-fields', ['expense' => null], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                    <button class="btn btn-primary" type="submit">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
  </div>

  <!-- EDIT MODALS -->
  <?php $__currentLoopData = $expenses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $expense): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($expense->canBeChangedBy(Auth::user())): ?>
    <div class="modal fade" id="editModal<?php echo e($expense->id); ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Edit Daily Expense</h5>
                    <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?php echo e(route($r['update'], $expense->id)); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body">
                        <?php echo $__env->make('admin.sales_management.partials.daily-expense-fields', ['expense' => $expense], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-primary" type="submit">Update Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

  <!-- DAY DETAIL MODALS -->
  <?php $__currentLoopData = $days; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $date => $entries): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
  <div class="modal fade" id="dayModal<?php echo e(str_replace('-', '', $date)); ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Expenses for <?php echo e(\Carbon\Carbon::parse($date)->format('l, d M Y')); ?></h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Expense</th>
                                <th>Store</th>
                                <th>Description</th>
                                <th class="text-end">Amount (TZS)</th>
                                <th>Recorded By</th>
                                <th>Time Recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__currentLoopData = $entries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e(strtoupper(optional($entry->type)->name)); ?></td>
                                <td><small><?php echo e(strtoupper(optional($entry->store)->name)); ?></small></td>
                                <td><small><?php echo e($entry->description); ?></small></td>
                                <td class="text-end"><?php echo e(number_format($entry->amount, 0)); ?></td>
                                <td><?php echo e(optional($entry->user)->first_name); ?></td>
                                <td><small><?php echo e(\Carbon\Carbon::parse($entry->created_at)->format('d/m/Y H:i')); ?></small></td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3">Total</td>
                                <td class="text-end"><?php echo e(number_format($entries->sum('amount'), 0)); ?></td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
  </div>
  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

  <!-- EXPENSE TYPES MODAL -->
  <div class="modal fade" id="typeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Daily Expense Types</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if($types->count()): ?>
                <ul class="list-group mb-3">
                    <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li class="list-group-item py-1"><?php echo e(strtoupper($type->name)); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">No types yet. Add the first one below (e.g. UMEME, CHAKULA, VIBARUA).</p>
                <?php endif; ?>
                <form method="post" action="<?php echo e(route($r['types'])); ?>">
                    <?php echo csrf_field(); ?>
                    <label class="col-form-label">New Type</label>
                    <div class="input-group">
                        <input class="form-control" type="text" name="name" required maxlength="200" placeholder="e.g. UMEME">
                        <button class="btn btn-primary" type="submit">Add</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/daily-expenses.blade.php ENDPATH**/ ?>