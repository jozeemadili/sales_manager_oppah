<?php $__env->startSection('title'); ?>
<?php echo e(ucfirst(str_replace('-', ' ', Route::currentRouteName()))); ?>


<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<style>
    .info-card {
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        margin-bottom: 1rem;
        transition: 0.3s;
    }
    .info-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .info-title {
        font-weight: 600;
        color: #0d6efd;
    }
    .info-value {
        font-size: 1rem;
        color: #333;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
        <h3><?php echo e(ucfirst(str_replace('-', ' ', Route::currentRouteName()))); ?></h3>
    <?php $__env->endSlot(); ?>
    
    
    <?php $__env->slot('breadcrumb_action_buttons'); ?>

    <?php if($TrucksRoute->status == 'Pending'): ?>
    <li><a href='<?php echo Route('send-approve', ['id' => $TrucksRoute->id]); ?>' class='btn btn-outline-primary' data-geo-link data-geo-url="<?php echo e(route('trip-location-store', $TrucksRoute->id)); ?>">Send To Stock</a> </li>

   
    <li>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal_expense">
            Record Expense <i class="icofont icofont-plus-circle"></i>
        </button>
    </li>
    <li>
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newModal_route_plan">
            Route Plan <i class="icofont icofont-plus-circle"></i>
        </button>
    </li>
    <?php else: ?>
    <li><a href='#' class='btn btn-outline-danger'>Request submitted —  cannot be Edited</a> </li>
    <li><a href="https://wa.me/?text=<?php echo e(urlencode(route('free-ledger-download', $TrucksRoute->id))); ?>" target="_blank" class="btn btn-info">
        Share via WhatsApp
    </a></li>
    <li><a href="<?php echo e(route('invoice-download-ledger', ['id' => $TrucksRoute->id])); ?>" class="btn btn-outline-primary ">Print</a></li>
    <?php endif; ?>

        
    <?php $__env->endSlot(); ?>

    <li class="breadcrumb-item"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[0])); ?></li>
    <li class="breadcrumb-item active"><?php echo e(ucfirst(explode('-', Route::currentRouteName())[1])); ?></li>
<?php echo $__env->renderComponent(); ?>

<div class="container-fluid">

    
    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="icon-info-alt txt-danger"></i> <?php echo e($error); ?>

            <button class="btn-close" type="button" data-bs-dismiss="alert"></button>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <?php if($message = Session::get('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="icofont icofont-check-circled"></i> <?php echo $message; ?>

            <button class="btn-close" type="button" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    
    <div class="card shadow-lg border-0 mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="icofont icofont-truck"></i> Truck Route Details & Summary</h5>
            <span class="badge bg-light text-primary">#<?php echo e($TrucksRoute->id); ?></span>
        </div>

        <div class="card-body">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="info-card p-3 bg-light">
                        <p class="info-title mb-1">Trip Number</p>
                        <p class="info-value mb-0"><?php echo e($TrucksRoute->trip_no); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-card p-3 bg-light">
                        <p class="info-title mb-1">Trip Date</p>
                        <p class="info-value mb-0"><?php echo e(\Carbon\Carbon::parse($TrucksRoute->route_date)->format('d M Y')); ?></p>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-md-6">
                    <div class="info-card p-3">
                        <p class="info-title mb-1">Going Customer</p>
                        <p class="info-value mb-0"><?php echo e(ucfirst($TrucksRoute->going_customer)); ?></p>
                        <p class="info-title mb-1">Going Fee</p>
                        <p class="info-value mb-0"><?php echo e(number_format($TrucksRoute->going_transport_fee ?? 0, 2)); ?> TZS</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-card p-3">
                        <p class="info-title mb-1">Return Customer</p>
                        <p class="info-value mb-0"><?php echo e(ucfirst($TrucksRoute->return_customer)); ?></p>
                        <p class="info-title mb-1">Return Fee</p>
                        <p class="info-value mb-0"><?php echo e(number_format($TrucksRoute->return_transport_fee ?? 0, 2)); ?> TZS</p>
                    </div>
                </div>
            </div>

            
            <?php
                $total_transport_fee = $TrucksRoute->total_fee;
                $total_expenses = $ExpensesRecord->sum('amount_used');
                $total_route_plan = $RoutePlan->sum('amount_tsh');
                $total_costs = $total_expenses + $total_route_plan;
                $balance = $total_transport_fee - $total_costs;
            ?>

            <div class="row">
                <div class="col-md-2">
                    <div class="info-card p-3 text-center bg-light">
                        <h6 class="text-primary mb-1">Total Transport Fee</h6>
                        <h5 class="mb-0 text-success"><?php echo e(number_format($total_transport_fee, 2)); ?> TZS</h5>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="info-card p-3 text-center bg-light">
                        <h6 class="text-primary mb-1">Total Route Fuel</h6>
                        <h5 class="mb-0 text-info"><?php echo e(number_format($total_route_plan, 2)); ?> TZS</h5>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="info-card p-3 text-center bg-light">
                        <h6 class="text-primary mb-1">Total Expenses</h6>
                        <h5 class="mb-0 text-warning"><?php echo e(number_format($total_expenses, 2)); ?> TZS</h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-card p-3 text-center <?php echo e($balance >= 0 ? 'bg-primary text-white' : 'bg-danger text-white'); ?>">
                        <h6 class="mb-1">Balance Remaining (Trip)</h6>
                        <h5 class="mb-0"><?php echo e(number_format($balance, 2)); ?> TZS</h5>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-card p-3 text-center <?php echo e($balance >= 0 ? 'bg-success text-white' : 'bg-danger text-white'); ?>">
                        <h6 class="mb-1">Balance Remaining (Month)</h6>
                        <h5 class="mb-0"><?php echo e(number_format($balanceRemainingMonth, 2)); ?> TZS</h5>
                    </div>
                </div>
            </div>

            
            <div class="row mt-3">
                <div class="col-md-6">
                    <div class="info-card p-3">
                        <p class="info-title mb-1">Truck Details</p>
                        <p class="info-value mb-0">Plate No: <?php echo e($TrucksRoute->our_truck->plate_no ?? 'N/A'); ?></p>
                        <p class="info-value mb-0">Driver: <?php echo e($TrucksRoute->our_truck->driver->first_name ?? 'Unassigned'); ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-card p-3">
                        <p class="info-title mb-1">Created Info</p>
                        <p class="info-value mb-0">By: <?php echo e($TrucksRoute->user->first_name); ?></p>
                        <p class="info-value mb-0">On: <?php echo e(\Carbon\Carbon::parse($TrucksRoute->created_date)->format('d M Y, h:i A')); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="card shadow-sm">
        <div class="card-header bg-light">
            <ul class="nav nav-tabs card-header-tabs" id="routeTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="route-tab" data-bs-toggle="tab" data-bs-target="#routePlans" type="button" role="tab">Route Plans</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="expense-tab" data-bs-toggle="tab" data-bs-target="#expenses" type="button" role="tab">Expenses</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="map-tab" data-bs-toggle="tab" data-bs-target="#tripMap" type="button" role="tab">&#128205; Map</button>
                </li>
            </ul>
        </div>

        <div class="card-body tab-content" id="routeTabsContent">
            
            <div class="tab-pane fade show active" id="routePlans" role="tabpanel">
                <div class="d-flex justify-content-end mb-3">
                    <?php if($TrucksRoute->status == 'Pending'): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newModal_route_plan">
                        + Add Route Plan
                    </button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th>#</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Distance (KM)</th>
                                <th>Fuel (Litres)</th>
                                <th>Amount (TZS)</th>
                                <th>Description</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $RoutePlan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($index + 1); ?></td>
                                    <td><?php echo e(ucfirst($plan->from_location)); ?></td>
                                    <td><?php echo e(ucfirst($plan->to_location)); ?></td>
                                    <td><?php echo e(number_format($plan->distance_km, 0)); ?></td>
                                    <td><?php echo e(number_format($plan->fuel_litres, 0)); ?></td>
                                    <td><?php echo e(number_format($plan->amount_tsh, 2)); ?></td>
                                    <td><?php echo e($plan->description); ?></td>
                                    <td><?php echo e($plan->user->first_name ?? 'N/A'); ?></td>
                                    <td><?php echo e(\Carbon\Carbon::parse($plan->created_at)->format('d M Y H:i')); ?></td>
                                    <td>
                                        <?php if($TrucksRoute->status == 'Pending'): ?>
                                        <div class="pull-right">
                                            <a href="<?php echo Route('delete-unsubmited-plam', ['id' => $plan->id, 'status' => 'Inactive']); ?>" 
                                               class="btn btn-outline-danger btn-xs"
                                               onclick="return confirm('Are you sure you want to delete all inventory data?')">
                                               Delete <i class="icofont icofont-ui-delete"></i>
                                            </a>
                                          </div>

                                          <?php endif; ?>
                                        </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="9" class="text-center text-muted">No route plans found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            
            <div class="tab-pane fade" id="expenses" role="tabpanel">
                <div class="d-flex justify-content-end mb-3">
                    <?php if($TrucksRoute->status == 'Pending'): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newModal_expense">
                        + Record Expense
                    </button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="bg-primary text-white">
                            <tr>
                                <th>#</th>
                                <th>Expense Name</th>
                                <th>Amount Used</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $ExpensesRecord; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($loop->index + 1); ?></td>
                                    <td><?php echo e(strtoupper($b->expense->e_name)); ?></td>
                                    <td><?php echo e(number_format($b->amount_used, 2)); ?></td>
                                    <td><?php echo e(strtoupper($b->desr)); ?></td>
                                    <td><?php echo e($b->status); ?></td>
                                    <td><?php echo e($b->user->first_name); ?></td>

                                    <td> 
                                        <?php if($TrucksRoute->status == 'Pending'): ?>
                                        <div class="pull-right">
                                        <a href="<?php echo Route('delete-unsubmited-expense', ['id' => $b->id, 'status' => 'Inactive']); ?>" 
                                           class="btn btn-outline-danger btn-xs"
                                           onclick="return confirm('Are you sure you want to delete all inventory data?')">
                                           Delete <i class="icofont icofont-ui-delete"></i>
                                        </a>
                                      </div>
                                      <?php endif; ?>
                                    
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No expenses found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        
            <?php
                $tripLocations = \App\Models\TripLocation::with('user')->where('route_id', $TrucksRoute->id)->orderByRaw('COALESCE(recorded_at, created_at)')->get();
                $tripPoints = $tripLocations->filter->hasPosition()->map(fn ($l) => ['lat' => $l->latitude, 'lng' => $l->longitude, 'accuracy' => $l->accuracy_m, 'event' => $l->eventLabel(), 'tracking' => $l->event === 'tracking', 'by' => optional($l->user)->first_name, 'time' => $l->takenAt()->format('d M Y H:i')])->values();
                $tripActions = $tripLocations->where('event', '!=', 'tracking');
                $tripTrackPoints = $tripLocations->where('event', 'tracking')->count();
            ?>
            <div class="tab-pane fade" id="tripMap" role="tabpanel">
                <?php $tripSilentSince = \App\Models\TripLocation::silentTrips()->get($TrucksRoute->id); ?>
                <?php if($tripSilentSince): ?>
                    <div class="alert alert-danger py-2">
                        <strong>No signal</strong> from the driver's phone since <?php echo e($tripSilentSince->format('d M H:i')); ?> (<?php echo e($tripSilentSince->diffForHumans()); ?>).
                    </div>
                <?php endif; ?>
                <?php if($tripPoints->count()): ?>
                    <?php if($tripTrackPoints): ?>
                        <div class="small text-muted mb-1">&#128241; <?php echo e($tripTrackPoints); ?> tracking points from the driver app (blue line).</div>
                    <?php endif; ?>
                    <div id="tripMapCanvas" style="height: 420px; border-radius: 6px;"></div>
                <?php else: ?>
                    <div class="alert alert-light border">No location recorded for this trip yet.</div>
                <?php endif; ?>
                <div class="table-responsive mt-3">
                    <table class="table table-sm">
                        <thead><tr><th>Time</th><th>Action</th><th>By</th><th>Location</th></tr></thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $tripActions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($loc->takenAt()->format('d M Y H:i')); ?></td>
                                <td><?php echo e($loc->eventLabel()); ?></td>
                                <td><?php echo e(optional($loc->user)->first_name); ?></td>
                                <td>
                                    <?php if($loc->hasPosition()): ?>
                                        <a href="https://www.openstreetmap.org/?mlat=<?php echo e($loc->latitude); ?>&mlon=<?php echo e($loc->longitude); ?>#map=16/<?php echo e($loc->latitude); ?>/<?php echo e($loc->longitude); ?>" target="_blank"><?php echo e($loc->latitude); ?>, <?php echo e($loc->longitude); ?></a>
                                        <small class="text-muted">(&plusmn;<?php echo e($loc->accuracy_m); ?> m)</small>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark" title="<?php echo e($loc->status); ?>">No location: <?php echo e($loc->reason()); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="4" class="text-center text-muted">Nothing recorded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>




<?php echo $__env->make('admin.sales_management.partials.geo-capture', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
<?php if($tripPoints->count()): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
    var points = <?php echo json_encode($tripPoints, 15, 512) ?>;
    var map = null;
    function draw() {
        if (map) { map.invalidateSize(); return; }
        map = L.map('tripMapCanvas');
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
        var n = 0;
        var latlngs = points.map(function (p) {
            if (p.tracking) {
                L.circleMarker([p.lat, p.lng], { radius: 3, color: '#1565c0', fillOpacity: 0.8 }).addTo(map).bindPopup(p.time);
            } else {
                n++;
                L.marker([p.lat, p.lng]).addTo(map).bindPopup('<b>' + n + '. ' + p.event + '</b><br>' + p.time + '<br>' + (p.by || '') + '<br>&plusmn;' + p.accuracy + ' m');
            }
            return [p.lat, p.lng];
        });
        if (latlngs.length > 1) { L.polyline(latlngs, { color: '#1565c0', weight: 3, opacity: 0.7 }).addTo(map); }
        map.fitBounds(L.latLngBounds(latlngs).pad(0.3), { maxZoom: 15 });
    }
    // The map lives in a hidden tab: draw it the first time the tab is shown.
    document.getElementById('map-tab').addEventListener('shown.bs.tab', draw);
})();
</script>
<?php endif; ?>
<?php $__env->stopSection(); ?>

    <!-- NEW MODAL START -->
    <div class="modal fade" id="newModal_expense" tabindex="-1" aria-hidden="true" style="display: none;">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Expense Registration</h5>
                    <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close" ></button>
                </div>
                <div class="modal-body">
                    <form method="post" action="<?php echo e(Route('record-expense-truck')); ?>" data-geo-event="expense">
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
                       <input type="text" hidden value="<?php echo e($TrucksRoute->id); ?>" name="inventory_id">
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
    <div class="modal fade" id="newModal_route_plan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Route Plan</h5>
                    <button class="btn-close btn-close-white" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
    
                <div class="modal-body">
                    <form method="post" action="<?php echo e(Route('record-route-plan')); ?>" data-geo-event="route_plan">
                        <?php echo csrf_field(); ?>
                        <div class="row">
                            <!-- FROM -->
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label class="col-form-label">From</label>
                                    <input class="form-control" type="text" name="from_location" required placeholder="Enter starting point">
                                </div>
                            </div>
    
                            <!-- TO -->
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label class="col-form-label">To</label>
                                    <input class="form-control" type="text" name="to_location" required placeholder="Enter destination">
                                </div>
                            </div>
                        </div>
    
                        <div class="row mt-3">
                            <!-- Distance -->
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label class="col-form-label">Distance (KM)</label>
                                    <input class="form-control" type="number" name="distance_km" required placeholder="e.g. 350">
                                </div>
                            </div>
    
                            <!-- Fuel -->
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label class="col-form-label">Fuel (Litres)</label>
                                    <input class="form-control" type="number" name="fuel_litres" step="0.01" required placeholder="e.g. 120">
                                </div>
                            </div>
    
                            <!-- Amount -->
                            <div class="col-lg-4">
                                <div class="form-group">
                                    <label class="col-form-label">Amount (Tsh)</label>
                                    <input class="form-control" type="number" name="amount_tsh" required placeholder="e.g. 250000">
                                </div>
                            </div>
                        </div>
    
                        <div class="row mt-3">
                            <!-- Description -->
                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label class="col-form-label">Remarks / Details</label>
                                    <textarea class="form-control" name="description" rows="3" placeholder="Briefly describe route purpose..."></textarea>
                                </div>
                            </div>
    
                            <!-- Hidden Truck Route ID -->
                            <input type="hidden" value="<?php echo e($TrucksRoute->id); ?>" name="inventory_id">
                        </div>
    
                        <div class="modal-footer mt-4">
                            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                            <button class="btn btn-primary" type="submit">Confirm & Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- END MODAL -->

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/routes-preview.blade.php ENDPATH**/ ?>