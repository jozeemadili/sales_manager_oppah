<?php $__env->startSection('title'); ?>
<?php echo e(strtoupper($store->name)); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<style>
    .store-hero { border-radius: 18px; background: linear-gradient(120deg, #2f4f7f, #4c73aa); color: #fff; padding: 26px 28px; box-shadow: 0 10px 30px rgba(47,79,127,.25); }
    .store-hero.inactive { background: linear-gradient(120deg, #5c636a, #8f979e); }
    .store-hero h2 { color: #fff; margin: 0 0 6px; font-weight: 800; letter-spacing: .02em; }
    .store-hero .meta { color: rgba(255,255,255,.88); font-size: 14px; }
    .store-hero .meta span { margin-right: 18px; white-space: nowrap; }
    .kpi { border: 0; border-radius: 14px; box-shadow: 0 3px 14px rgba(15,26,40,.06); height: 100%; }
    .kpi .card-body { padding: 16px 18px; }
    .kpi .label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
    .kpi .value { font-size: 22px; font-weight: 800; color: #1d2733; line-height: 1.25; }
    .kpi .sub { font-size: 12px; color: #6c757d; }
    .kpi .ic { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; font-size: 19px; flex: none; }
    .ic.blue { background: #e8eef7; color: #2f4f7f; } .ic.green { background: #e6f4ea; color: #2e7d32; }
    .ic.orange { background: #fff3e0; color: #ef6c00; } .ic.red { background: #fdecea; color: #c62828; } .ic.purple { background: #f1ecf8; color: #6a4a9a; }
    .section-title { font-weight: 700; color: #1d2733; margin: 6px 0 12px; }
    .nav-tabs .nav-link { font-weight: 600; }
    .stock-bar { height: 8px; border-radius: 4px; background: #eef1f5; overflow: hidden; }
    .stock-bar > div { height: 100%; background: linear-gradient(90deg, #3f8f3a, #4c73aa); }
    .table td, .table th { vertical-align: middle; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Store Details</h3>
    <?php $__env->endSlot(); ?>
    <?php $__env->slot('breadcrumb_action_buttons'); ?>
      <li><a class="btn btn-outline-primary" href="<?php echo e(route('stores-management')); ?>"><i class="icofont icofont-arrow-left"></i> All stores</a></li>
    <?php $__env->endSlot(); ?>
    <li class="breadcrumb-item"><a href="<?php echo e(route('stores-management')); ?>">Stores</a></li>
    <li class="breadcrumb-item active"><?php echo e(strtoupper($store->name)); ?></li>
  <?php echo $__env->renderComponent(); ?>

  <div class="container-fluid">
      <?php if($message = Session::get('success')): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
              <i class="icofont icofont-check-circled"></i> <?php echo $message; ?>

              <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
      <?php endif; ?>

      
      <div class="store-hero mb-4 <?php echo e($store->status === 'Active' ? '' : 'inactive'); ?>">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
              <div>
                  <h2><i class="icofont icofont-building-alt"></i> <?php echo e(strtoupper($store->name)); ?></h2>
                  <div class="meta">
                      <span><i class="icofont icofont-location-pin"></i> <?php echo e($store->physica_addres ?: 'No address'); ?></span>
                      <span><i class="icofont icofont-users-alt-4"></i> <?php echo e($stats['staff']); ?> active staff</span>
                      <span><i class="icofont icofont-calendar"></i> Since <?php echo e($store->reg_at ? $store->reg_at->format('d M Y') : '—'); ?></span>
                  </div>
              </div>
              <div class="d-flex flex-wrap gap-2 align-items-center">
                  <span class="badge <?php echo e($store->status === 'Active' ? 'bg-success' : 'bg-dark'); ?> p-2"><?php echo e($store->status); ?></span>
                  <?php if($stats['day_closed']): ?>
                      <span class="badge bg-warning text-dark p-2">Day closed at <?php echo e($stats['day_closed']['at']); ?> &middot; unlocks <?php echo e($stats['day_closed']['until']); ?></span>
                  <?php else: ?>
                      <span class="badge bg-light text-dark p-2">Day open</span>
                  <?php endif; ?>
                  <?php if(Auth::user()->hasFullAccess()): ?>
                      <?php if($store->status === 'Active'): ?>
                          <a href="<?php echo e(route('store-status-update', ['id' => $store->id, 'status' => 'Inactive'])); ?>" class="btn btn-sm btn-light" onclick="return confirm('Deactivate <?php echo e(strtoupper($store->name)); ?>?')">Deactivate</a>
                      <?php else: ?>
                          <a href="<?php echo e(route('store-status-update', ['id' => $store->id, 'status' => 'Active'])); ?>" class="btn btn-sm btn-light">Activate</a>
                      <?php endif; ?>
                  <?php endif; ?>
              </div>
          </div>
      </div>

      
      <h5 class="section-title">Stock position</h5>
      <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
              <div class="card kpi mb-0"><div class="card-body d-flex gap-3">
                  <div class="ic blue"><i class="icofont icofont-money-bag"></i></div>
                  <div><div class="label">Stock value (selling)</div><div class="value"><?php echo e(number_format($stats['stock_value'], 0)); ?></div><div class="sub">TZS</div></div>
              </div></div>
          </div>
          <div class="col-6 col-lg-3">
              <div class="card kpi mb-0"><div class="card-body d-flex gap-3">
                  <div class="ic purple"><i class="icofont icofont-price"></i></div>
                  <div><div class="label">Stock cost</div><div class="value"><?php echo e(number_format($stats['stock_cost'], 0)); ?></div><div class="sub">Expected profit <?php echo e(number_format($stats['stock_value'] - $stats['stock_cost'], 0)); ?></div></div>
              </div></div>
          </div>
          <div class="col-6 col-lg-3">
              <div class="card kpi mb-0"><div class="card-body d-flex gap-3">
                  <div class="ic green"><i class="icofont icofont-box"></i></div>
                  <div><div class="label">Pieces in stock</div><div class="value"><?php echo e(number_format($stats['stock_qty'])); ?></div><div class="sub"><?php echo e(number_format($stats['products'])); ?> active products</div></div>
              </div></div>
          </div>
          <div class="col-6 col-lg-3">
              <div class="card kpi mb-0"><div class="card-body d-flex gap-3">
                  <div class="ic orange"><i class="icofont icofont-warning-alt"></i></div>
                  <div>
                      <div class="label">Stock alerts</div>
                      <div class="value"><?php echo e($stats['low_stock']); ?> <small class="fs-6 text-muted">low</small> &middot; <?php echo e($stats['out_of_stock']); ?> <small class="fs-6 text-muted">out</small></div>
                      <div class="sub">Low = <?php echo e($lowStock); ?> pieces or fewer</div>
                  </div>
              </div></div>
          </div>
      </div>

      
      <h5 class="section-title">Sales &amp; money</h5>
      <div class="row g-3 mb-4">
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Sales today</div><div class="value"><?php echo e(number_format($stats['sales_today'], 0)); ?></div><div class="sub">Invoices + quick sales</div></div></div>
          </div>
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Sales this month</div><div class="value"><?php echo e(number_format($stats['sales_month'], 0)); ?></div><div class="sub">Quick sales <?php echo e(number_format($stats['quick_month'], 0)); ?></div></div></div>
          </div>
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Unpaid invoices</div><div class="value text-danger"><?php echo e(number_format($stats['unpaid'], 0)); ?></div><div class="sub"><?php echo e($stats['unpaid_count']); ?> invoices</div></div></div>
          </div>
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Customers</div><div class="value"><?php echo e(number_format($stats['customers'])); ?></div><div class="sub">Registered here</div></div></div>
          </div>
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Expenses this month</div><div class="value"><?php echo e(number_format($stats['expenses_month'], 0)); ?></div><div class="sub">Daily expenses</div></div></div>
          </div>
          <div class="col-6 col-lg-2">
              <div class="card kpi mb-0"><div class="card-body"><div class="label">Banked this month</div><div class="value"><?php echo e(number_format($stats['deposits_month'], 0)); ?></div><div class="sub">Bank deposits</div></div></div>
          </div>
      </div>

      
      <div class="card kpi">
          <div class="card-body">
              <ul class="nav nav-tabs mb-3" role="tablist">
                  <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-products" role="tab">Products (<?php echo e($products->total()); ?>)</a></li>
                  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-categories" role="tab">Stock by category</a></li>
                  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-received" role="tab">Stock received</a></li>
                  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-transfers" role="tab">Transfers</a></li>
                  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-invoices" role="tab">Recent invoices</a></li>
                  <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-staff" role="tab">Staff (<?php echo e($staff->count()); ?>)</a></li>
              </ul>

              <div class="tab-content">
                  
                  <div class="tab-pane fade show active" id="tab-products" role="tabpanel">
                      <form method="get" class="row g-2 align-items-end mb-3">
                          <div class="col-md-4">
                              <label class="small text-muted mb-0">Search</label>
                              <input type="text" name="q" class="form-control" value="<?php echo e(request('q')); ?>" placeholder="Product name or barcode">
                          </div>
                          <div class="col-md-3">
                              <label class="small text-muted mb-0">Category</label>
                              <select name="category" class="form-select">
                                  <option value="">All categories</option>
                                  <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                      <option value="<?php echo e($cat->id); ?>" <?php if((string) request('category') === (string) $cat->id): echo 'selected'; endif; ?>><?php echo e($cat->name); ?></option>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                              </select>
                          </div>
                          <div class="col-md-2">
                              <label class="small text-muted mb-0">Stock</label>
                              <select name="stock" class="form-select">
                                  <option value="">All</option>
                                  <option value="in" <?php if(request('stock') === 'in'): echo 'selected'; endif; ?>>In stock</option>
                                  <option value="low" <?php if(request('stock') === 'low'): echo 'selected'; endif; ?>>Low stock</option>
                                  <option value="out" <?php if(request('stock') === 'out'): echo 'selected'; endif; ?>>Out of stock</option>
                              </select>
                          </div>
                          <div class="col-md-1">
                              <label class="small text-muted mb-0">Status</label>
                              <select name="status" class="form-select">
                                  <option value="">All</option>
                                  <?php $__currentLoopData = ['Active', 'Inactive', 'Waiting']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                      <option value="<?php echo e($st); ?>" <?php if(request('status') === $st): echo 'selected'; endif; ?>><?php echo e($st); ?></option>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                              </select>
                          </div>
                          <div class="col-md-2 d-flex gap-1">
                              <button class="btn btn-primary w-100" type="submit">Filter</button>
                              <a class="btn btn-outline-secondary" href="<?php echo e(route('store-details', $store->id)); ?>">Clear</a>
                          </div>
                      </form>

                      <div class="table-responsive">
                          <table class="table table-sm table-hover">
                              <thead class="table-light">
                                  <tr>
                                      <th>#</th><th>Product</th><th>Category</th><th class="text-end">In stock</th><th class="text-end">Buying price</th><th class="text-end">Selling price</th><th class="text-end">Stock value</th><th>Status</th>
                                  </tr>
                              </thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <?php ($qty = (float) $p->qty_remained); ?>
                                      <tr>
                                          <td><?php echo e($products->firstItem() + $loop->index); ?></td>
                                          <td><strong><?php echo e($p->product_name); ?></strong><?php if($p->barcode): ?><br><small class="text-muted"><?php echo e($p->barcode); ?></small><?php endif; ?></td>
                                          <td><?php echo e($p->category_name ?? '—'); ?></td>
                                          <td class="text-end">
                                              <?php echo e(number_format($qty)); ?> <small class="text-muted"><?php echo e($p->unit_of_measuer); ?></small>
                                              <?php if($qty <= 0): ?>
                                                  <span class="badge bg-secondary">Out</span>
                                              <?php elseif($qty <= $lowStock): ?>
                                                  <span class="badge bg-warning text-dark">Low</span>
                                              <?php endif; ?>
                                          </td>
                                          <td class="text-end"><?php echo e(number_format($p->purchasing_price, 0)); ?></td>
                                          <td class="text-end"><?php echo e(number_format($p->selling_price, 0)); ?></td>
                                          <td class="text-end"><strong><?php echo e(number_format($qty * $p->selling_price, 0)); ?></strong></td>
                                          <td><span class="badge <?php echo e($p->status === 'Active' ? 'bg-light-success text-success' : 'bg-light text-secondary'); ?> border"><?php echo e($p->status); ?></span></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="8" class="text-center text-muted py-4">No products match.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                      <?php echo e($products->links()); ?>

                  </div>

                  
                  <div class="tab-pane fade" id="tab-categories" role="tabpanel">
                      <?php ($maxCat = max(1, (float) $byCategory->max('value'))); ?>
                      <div class="table-responsive">
                          <table class="table table-sm">
                              <thead class="table-light"><tr><th>Category</th><th class="text-end">Products</th><th class="text-end">Pieces</th><th class="text-end">Value (selling)</th><th style="width:30%"></th></tr></thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $byCategory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <tr>
                                          <td><strong><?php echo e($c->name); ?></strong></td>
                                          <td class="text-end"><?php echo e($c->products); ?></td>
                                          <td class="text-end"><?php echo e(number_format($c->qty)); ?></td>
                                          <td class="text-end"><?php echo e(number_format($c->value, 0)); ?></td>
                                          <td><div class="stock-bar"><div style="width: <?php echo e(round($c->value / $maxCat * 100)); ?>%"></div></div></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="5" class="text-center text-muted py-4">No active products.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>

                  
                  <div class="tab-pane fade" id="tab-received" role="tabpanel">
                      <p class="text-muted small mb-2">Latest 15 deliveries into this store.</p>
                      <div class="table-responsive">
                          <table class="table table-sm table-hover">
                              <thead class="table-light"><tr><th>Date</th><th>Supplier</th><th>Vehicle</th><th class="text-end">Items</th><th class="text-end">Pieces</th><th class="text-end">Cost</th><th>Status</th><th>By</th><th></th></tr></thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $inventories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <tr>
                                          <td><?php echo e($inv->inventory_date ? \Carbon\Carbon::parse($inv->inventory_date)->format('d M Y') : ''); ?></td>
                                          <td><?php echo e($inv->company_name); ?></td>
                                          <td><?php echo e($inv->vihecle_no); ?></td>
                                          <td class="text-end"><?php echo e($inv->items_count); ?></td>
                                          <td class="text-end"><?php echo e(number_format((float) $inv->items_sum_qty)); ?></td>
                                          <td class="text-end"><?php echo e(number_format((float) $inv->items_cost, 0)); ?></td>
                                          <td><?php echo e($inv->status); ?></td>
                                          <td><?php echo e(optional($inv->user)->first_name); ?></td>
                                          <td><a class="btn btn-outline-primary btn-xs" href="<?php echo e(route('inventory-preview', $inv->id)); ?>">Open</a></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="9" class="text-center text-muted py-4">No stock received yet.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>

                  
                  <div class="tab-pane fade" id="tab-transfers" role="tabpanel">
                      <p class="text-muted small mb-2">Latest 20 transfers into or out of this store.</p>
                      <div class="table-responsive">
                          <table class="table table-sm table-hover">
                              <thead class="table-light"><tr><th>Date</th><th>Direction</th><th>Product</th><th class="text-end">Quantity</th><th>Status</th><th>By</th></tr></thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <?php ($out = (int) $t->from_store === (int) $store->id); ?>
                                      <tr>
                                          <td><?php echo e(\Carbon\Carbon::parse($t->date_transfared)->format('d M Y H:i')); ?></td>
                                          <td>
                                              <?php if($out): ?>
                                                  <span class="badge bg-light-danger text-danger border">Out</span> to <?php echo e(strtoupper(optional($t->store)->name)); ?>

                                              <?php else: ?>
                                                  <span class="badge bg-light-success text-success border">In</span> from <?php echo e(strtoupper(optional($t->store_from)->name)); ?>

                                              <?php endif; ?>
                                          </td>
                                          <td><?php echo e(optional($t->product)->product_name); ?></td>
                                          <td class="text-end"><?php echo e(number_format($t->quantity_transfered)); ?></td>
                                          <td><?php echo e($t->status); ?></td>
                                          <td><?php echo e(optional($t->user)->first_name); ?></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="6" class="text-center text-muted py-4">No transfers.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>

                  
                  <div class="tab-pane fade" id="tab-invoices" role="tabpanel">
                      <p class="text-muted small mb-2">Latest 10 invoices from this store. Full list in Reports &rarr; Sales.</p>
                      <div class="table-responsive">
                          <table class="table table-sm table-hover">
                              <thead class="table-light"><tr><th>Invoice</th><th>Date</th><th>Customer</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Remaining</th><th>Status</th><th></th></tr></thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $recentInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <tr>
                                          <td>#<?php echo e($inv->id); ?></td>
                                          <td><?php echo e(\Carbon\Carbon::parse($inv->invoice_date)->format('d M Y')); ?></td>
                                          <td><?php echo e(optional($inv->customer)->name); ?></td>
                                          <td class="text-end"><?php echo e(number_format($inv->total_invoice_amount, 0)); ?></td>
                                          <td class="text-end"><?php echo e(number_format($inv->amount_paid, 0)); ?></td>
                                          <td class="text-end <?php echo e($inv->amount_remained > 0 ? 'text-danger fw-bold' : ''); ?>"><?php echo e(number_format($inv->amount_remained, 0)); ?></td>
                                          <td><?php echo e($inv->status); ?></td>
                                          <td><a class="btn btn-outline-primary btn-xs" href="<?php echo e(route('invoice-preview', $inv->id)); ?>">Open</a></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="8" class="text-center text-muted py-4">No invoices yet.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>

                  
                  <div class="tab-pane fade" id="tab-staff" role="tabpanel">
                      <p class="text-muted small mb-2">Users assigned to this store. Change in Security &rarr; Users &rarr; Assign Store.</p>
                      <div class="table-responsive">
                          <table class="table table-sm">
                              <thead class="table-light"><tr><th>Name</th><th>Role</th><th>Phone</th><th>Status</th></tr></thead>
                              <tbody>
                                  <?php $__empty_1 = true; $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                      <tr>
                                          <td><?php echo e(trim($u->first_name.' '.$u->last_name)); ?></td>
                                          <td><?php echo e($u->role); ?></td>
                                          <td><?php echo e($u->mobile ? '+255'.$u->mobile : ''); ?></td>
                                          <td><span class="badge <?php echo e($u->status === 'Active' ? 'bg-success' : 'bg-secondary'); ?>"><?php echo e($u->status); ?></span></td>
                                      </tr>
                                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                      <tr><td colspan="4" class="text-center text-muted py-4">No staff assigned.</td></tr>
                                  <?php endif; ?>
                              </tbody>
                          </table>
                      </div>
                  </div>
              </div>
          </div>
      </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/store-details.blade.php ENDPATH**/ ?>