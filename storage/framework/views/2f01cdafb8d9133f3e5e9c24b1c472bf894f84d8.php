<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3><?php echo e(ucfirst(str_replace('-',' ',Route::currentRouteName()))); ?></h3>
    <?php $__env->endSlot(); ?>

    
    <?php $__env->slot('breadcrumb_action_buttons'); ?>
   <?php if($Inventory->status === 'Active'): ?>
         <li><a href='<?php echo Route('send-stock', ['id' => $Inventory->id]); ?>' class='btn btn-outline-primary' onclick="return confirm('Send <?php echo e(count($AllProducts)); ?> product(s) into the stock of <?php echo e(strtoupper(optional($Inventory->store)->name)); ?>?')">Send To Stock</a> </li>
         <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal">New Product <i class="icofont icofont-plus-circle"></i></button></li>
         <?php else: ?>
         <li><a href='#' class='btn btn-outline-danger'>Request submitted to stock — product cannot be added</a> </li>
         <?php endif; ?>
    
        <li><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal_expense">Record Expense  <i class="icofont icofont-plus-circle"></i></button></li>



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
                    </div>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  
                  <?php if($message = Session::get('success')): ?>
                    <div class="alert alert-success outline alert-dismissible fade show" role="alert">
                    <i class="icofont icofont-check-circled"></i>
                        <?php echo $message; ?>

                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" data-bs-original-title="" title=""></button>
                    </div>
                    <br />
					<?php endif; ?>
                  <?php if($message = Session::get('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert"><?php echo $message; ?>

                    <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close"></button></div>
                  <?php endif; ?>
                  <?php $storeName = strtoupper(optional($Inventory->store)->name ?? 'No store'); ?>
                  <div class="alert alert-primary d-flex align-items-center gap-2 mb-3">
                      <i class="icofont icofont-building-alt fs-4"></i>
                      <div>Receiving store: <b class="fs-6"><?php echo e($storeName); ?></b>
                          <div class="small">Everything on this delivery goes into the stock of <?php echo e($storeName); ?><?php echo e($Inventory->status === 'Active' ? ' when you press Send To Stock' : ''); ?>.</div>
                      </div>
                  </div>
      <div class="row">
      <div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header bg-primary text-white">Inventory Summary</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between">
                    <span>From / Company / Suplier</span>
                    <strong> <?php echo e($Inventory->company_name); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Vihecle</span>
                    <strong> <?php echo e($Inventory->vihecle_no); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Store</span>
                    <strong><?php echo e($storeName); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Date Received</span>
                    <strong> <?php echo e($Inventory->inventory_date); ?></strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Total Expenses</span>
                    <strong>
                        <?php echo e(number_format($ExpensesRecord->sum(fn($p) => $p->amount_used), 2)); ?>

                    </strong>
                </li>

                <!-- <li class="list-group-item d-flex justify-content-between">
                    <span>Registered By</span>
                    <strong> <?php echo e($Inventory->reg_by); ?></strong>
                </li> -->
                
            </ul>
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <div class="card">
        <div class="card-header bg-primary text-white">Inventory Summary</div>
            <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between">
                    <span>Total  Product</span>
                    <strong><?php echo e(count($AllProducts)); ?></strong>
                </li>
            <li class="list-group-item d-flex justify-content-between">
                    <span>Inventory Value As Of Today</span>
                    <strong>
                        <?php echo e(number_format($AllProducts->sum(fn($p) => $p->qty_remained * $p->purchasing_price), 2)); ?>

                    </strong>
                </li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Inventory Expected Profit Before expenses</span>
                    <strong>
                        <?php echo e(number_format($AllProducts->sum(fn($p) => ($p->qty * $p->selling_price) - ($p->qty * $p->purchasing_price)), 2)); ?>

                    </strong>
                </li>
                <?php
    $totalProfitBeforeExpenses = $AllProducts->sum(fn($p) => ($p->qty * $p->selling_price) - ($p->qty * $p->purchasing_price));
    $totalExpenses = $ExpensesRecord->sum(fn($e) => $e->amount_used);
    $netProfitAfterExpenses = $totalProfitBeforeExpenses - $totalExpenses;
?>

<li class="list-group-item d-flex justify-content-between">
    <span>Inventory Expected Profit After All Expenses</span>
    <strong><?php echo e(number_format($netProfitAfterExpenses, 2)); ?></strong>
</li>
              
               
            </ul>
        </div>
    </div>
</div>

          <div class="col-sm-12">
              <div class="card">
                  <div class="card-body">
                    <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                        <li class="nav-item"><a class="nav-link active" id="vehicles-tab" data-bs-toggle="tab" href="#vehicles" role="tab" aria-controls="vehicles" aria-selected="true"><i class="icofont icofont-user-alt-3"></i>Inventories</a></li>
                        <li class="nav-item"><a class="nav-link" id="contact-top-tab" data-bs-toggle="tab" href="#policies" role="tab" aria-controls="policies" aria-selected="false"><i class="icofont icofont-shield"></i>Expenses</a></li>
                    </ul>
                    <div class="tab-content" id="top-tabContent">
                        <div class="tab-pane fade active show" id="vehicles" role="tabpanel" aria-labelledby="vehicles-tab"> 
                        <div class="table-responsive">
                        <?php if(count($Branch)>0): ?>
						<table class="table table-xs">
							<thead>
								<tr>
									<th scope="col">#</th>
									<th scope="col">product Name</th>
                                    <th scope="col">category</th>
                                    <th scope="col">store</th>
                                    <th scope="col">barcode</th>
                                    <th scope="col">quantity Recorded</th>
                                    <th scope="col">quantity Remained</th>
                                    <?php if(Auth::user()->hasFullAccess()): ?>
                                    <th scope="col">purchasing price</th>
                                    <?php endif; ?>
                                    <th scope="col">selling price</th>
                                    <?php if(Auth::user()->hasFullAccess()): ?>
                                    <th scope="col"> Expected profit/loss</th>
                                    <?php endif; ?>
                                    
                                    <th scope="col">Status</th>
                                    <th scope="col">Created By</th>
                                    <!-- <th scope="col">Action</th> -->
								</tr>
							</thead>
							<tbody>
                                <?php $__currentLoopData = $Branch; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
			<tr>
									<th scope="row"><?php echo e($loop->index + 1); ?>.</th>
									<td><small><?php echo e(strtoupper($user->product_name)); ?></small>
                                        <?php if($user->status == 'Waiting' && !in_array(mb_strtolower(trim($user->product_name)), $inStoreNames, true)): ?>
                                            <br><span class="badge bg-warning text-dark">New to <?php echo e($storeName); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a href=""><small><?php echo e(strtoupper($user->Category->name)); ?></small></a></td>
                                    <td><small><?php echo e(strtoupper(optional($user->store)->name ?? '—')); ?></small></td>
                                    <td><?php echo e($user->barcode); ?></td>
                                    <td><?php echo e(number_format($user->qty, 2)); ?></td>
                                    <td><?php echo e(number_format($user->qty_remained, 2)); ?></td>
                                    <?php if(Auth::user()->hasFullAccess()): ?>
                                    <td><?php echo e(number_format($user->purchasing_price, 2)); ?></td>
                                    <?php endif; ?>
                                    <td><?php echo e(number_format($user->selling_price, 2)); ?></td>
                                    <?php if(Auth::user()->hasFullAccess()): ?>
                                    <td style="color: <?php echo e(($user->qty * $user->selling_price) - ($user->qty * $user->purchasing_price)   < 0 ? 'red' : 'green'); ?>;">
                                        <?php echo e(number_format(($user->qty * $user->selling_price) - ($user->qty * $user->purchasing_price), 2)); ?>

                                    </td>
                                    <?php endif; ?>

                                    <td><?php echo e($user->status); ?></td>
                                    
                                    <td><?php echo e($user->user->first_name); ?></td>
                                    <td>
                                    <?php if($user->status == 'Waiting'): ?>
                                    <div class="pull-right">
                                        <a href="<?php echo Route('delete-unsubmited-product', ['id' => $user->id, 'status' => 'Inactive']); ?>" 
                                           class="btn btn-outline-danger btn-xs"
                                           onclick="return confirm('Are you sure you want to delete Thi Product ?')">
                                           Delete <i class="icofont icofont-ui-delete"></i>
                                        </a>
                                      </div> 
                                    <?php else: ?>
                                    <i>can not be edited !!</i>
                                    <?php endif; ?>
                                    
							</td>
                                   	</tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</tbody>
						</table>
                        <br />
                        <?php echo e($Branch->links()); ?>


                        <?php else: ?> 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
								No Records Found yet
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                       	</div>
                        <?php endif; ?>
					</div>
                        </div>
                        <div class="tab-pane fade" id="policies" role="tabpanel" aria-labelledby="policies-tab"> 
                        
                    
                       <div class="table-responsive">
                        <?php if(count($ExpensesRecord)>0): ?>
						<table class="table table-xs">
							<thead>
								<tr>
									<th scope="col">#</th>
									<th scope="col">Expense Name</th>
                                    <th scope="col">Amount Used</th>
                                    <th scope="col">Descr</th>                                    
                                    <th scope="col">Status</th>
                                    <th scope="col">Created By</th>
                                  
								</tr>
							</thead>
							<tbody>
                                <?php $__currentLoopData = $ExpensesRecord; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
			            <tr>
         						<th scope="row"><?php echo e($loop->index + 1); ?>.</th>
									<td><a href=""><small><?php echo e(strtoupper($b->expense->e_name)); ?></small></a></td>
                                    <td><?php echo e(number_format($b->amount_used, 2)); ?></td>
                                    <td><a href=""><small><?php echo e(strtoupper($b->desr)); ?></small></a></td>
                                    <td><?php echo e($b->status); ?></td>
                                    <td><?php echo e($b->user->first_name); ?></td>
                            </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
							</tbody>
						</table>
                        <br />
                       

                        <?php else: ?> 
                        <div class="alert alert-danger outline alert-dismissible fade show" role="alert">
                            <i class="icon-info-alt txt-danger"></i>
								No Records Found yet
                            <button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close" ></button>
                       	</div>
                        <?php endif; ?>
					</div>

                        </div>
                      </div>
                  </div>
              </div>
          </div>
         
      </div>
  </div>




  <?php $__env->startPush('scripts'); ?>
  <script>
    function pickInvProduct(sel) {
        var o = sel.options[sel.selectedIndex], hint = document.getElementById('invProductHint');
        if (!o || !o.value) { hint.classList.add('d-none'); return; }
        var store = <?php echo json_encode($storeName, 15, 512) ?>;
        if (o.dataset.in === '1') {
            hint.className = 'alert alert-success py-2';
            hint.innerHTML = '<b>' + o.value.toUpperCase() + '</b> is already in ' + store + ' (' + o.dataset.remained + ' remained). The quantity you enter will be added to it.';
        } else {
            hint.className = 'alert alert-warning py-2';
            hint.innerHTML = '<b>' + o.value.toUpperCase() + '</b> is not yet in ' + store + ' (found in ' + o.dataset.stores.toUpperCase() + '). It will be created as a new product in ' + store + ' when you Send To Stock.';
        }
        var set = function (id, v) { var el = document.getElementById(id); if (el && v !== undefined && v !== '') el.value = v; };
        set('invCategory', o.dataset.category);
        set('invUnit', o.dataset.unit);
        set('invBuy', o.dataset.buy);
        set('invSell', o.dataset.sell);
    }
  </script>
  <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

 <!-- NEW MODAL START -->
 <div class="modal fade" id="newModal" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Add Product — <?php echo e($storeName); ?></h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="<?php echo e(Route('add-product-inventory')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="alert alert-primary py-2"><i class="icofont icofont-building-alt"></i> You are adding stock to <b><?php echo e($storeName); ?></b>.</div>
                    <div id="invProductHint" class="alert py-2 d-none"></div>
                    <div class="row">
                    <div class="col-lg-4">
                    <div class="form-group">
                            <label class="col-form-label"> Choose Product</label>
                            <select class="form-select" required name="product_name" id="invProduct" onchange="pickInvProduct(this)">
                            <option value="">--- Choose Product ---</option>
                                <optgroup label="Already in <?php echo e($storeName); ?>">
                                    <?php $__currentLoopData = $Products->where('in_store', true); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($st->name); ?>" data-in="1" data-stores="<?php echo e(implode(', ', $st->stores)); ?>" data-remained="<?php echo e(number_format($st->remained, 0)); ?>" data-category="<?php echo e($st->category); ?>" data-unit="<?php echo e($st->unit); ?>" data-buy="<?php echo e($st->buy); ?>" data-sell="<?php echo e($st->sell); ?>"><?php echo e(strtoupper($st->name)); ?> — remained <?php echo e(number_format($st->remained, 0)); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </optgroup>
                                <?php if($Products->where('in_store', false)->count()): ?>
                                <optgroup label="Not yet in <?php echo e($storeName); ?> (from other stores)">
                                    <?php $__currentLoopData = $Products->where('in_store', false); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($st->name); ?>" data-in="0" data-stores="<?php echo e(implode(', ', $st->stores)); ?>" data-category="<?php echo e($st->category); ?>" data-unit="<?php echo e($st->unit); ?>" data-buy="<?php echo e($st->buy); ?>" data-sell="<?php echo e($st->sell); ?>"><?php echo e(strtoupper($st->name)); ?> — NEW here (in <?php echo e(strtoupper(implode(', ', $st->stores))); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </optgroup>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Qnty Receiced</label>
                            <input class="form-control" type="number" required name="qty" value="1">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Unit Of Measure</label>
                            <input class="form-control" type="text" required name="unit_of_measuer" id="invUnit" value="">
                        </div>
                    </div>
                   
                    
                </div>

                <div class="row">
                    

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Purchasing Price</label>
                            <input class="form-control" type="text" required name="purchasing_price" id="invBuy" placeholder="Purchasing Price...">
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Selling Price</label>
                            <input class="form-control" type="text" required name="selling_price" id="invSell" placeholder="Selling Price...">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        
                    </div>
                    
                </div>

                <div class="row">
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Details</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Briefly describe the product...">na</textarea>
                        </div>
                        
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Barcode</label>
                            <input class="form-control" type="text" required name="barcode" value="<?php echo e($barcodeValue); ?>">
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            <label class="col-form-label">Category</label>
                            <select class="form-control" required name="category" id="invCategory">
                            <option value="">--- Choose Category ---</option>  
                                        <?php $__currentLoopData = $Categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value='<?php echo e($cat->id); ?>'><?php echo e(strtoupper($cat->name)); ?> </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                   <input type="text" hidden value="<?php echo e($Inventory->id); ?>" name="inventory_id">
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Confirm & Register</button>
                </form>
            </div>
        </div>
    </div>
    </div>

     <!-- NEW MODAL START -->
 <div class="modal fade" id="newModal_expense" tabindex="-1" aria-hidden="true" style="display: none;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Expense Registration</h5>
                <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form method="post" action="<?php echo e(Route('record-expense')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="col-form-label">Expenses</label>
                            <select class="form-control" required name="expense_id">
                            <option value="">--- Choose Expense ---</option>  
                                        <?php $__currentLoopData = $Expense; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value='<?php echo e($st->id); ?>'><?php echo e(strtoupper($st->e_name)); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="form-group">
                            <label class="col-form-label">Amount Used</label>
                            <input class="form-control" type="number" required name="amount_used" >
                        </div>
                    </div>
                   
                    
                </div>

                <div class="row">
                <div class="col-lg-12">
                        <div class="form-group">
                            <label class="col-form-label">Details</label>
                            <textarea class="form-control" name="desr" rows="3" placeholder="Briefly describe ...">na</textarea>
                        </div>
                        
                    </div>
                   <input type="text" hidden value="<?php echo e($Inventory->id); ?>" name="inventory_id">
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-bs-dismiss="modal" >Close</button>
                <button class="btn btn-primary" type="submit" >Confirm & Register</button>
                </form>
            </div>
        </div>
    </div>
    </div>


<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/inventory-preview.blade.php ENDPATH**/ ?>