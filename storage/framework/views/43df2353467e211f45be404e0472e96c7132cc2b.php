<?php $__env->startSection('title'); ?>
Trips Map
<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
    #tripsMap { height: 560px; border-radius: 6px; }
    .truck-dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 4px; vertical-align: middle; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
  <?php $__env->startComponent('components.breadcrumb'); ?>
    <?php $__env->slot('breadcrumb_title'); ?>
      <h3>Trips Map</h3>
    <?php $__env->endSlot(); ?>
    <li class="breadcrumb-item">Logistics</li>
    <li class="breadcrumb-item active">Trips Map</li>
  <?php echo $__env->renderComponent(); ?>

  <div class="container-fluid">
      <div class="card">
          <div class="card-body">
              <?php if($silentTrips->count()): ?>
              <div class="alert alert-danger">
                  <strong><i class="icofont icofont-warning"></i> No signal from <?php echo e($silentTrips->count()); ?> <?php echo e(\Illuminate\Support\Str::plural('truck', $silentTrips->count())); ?> on an open trip</strong>
                  <small class="d-block mb-2">No location for more than <?php echo e(\App\Models\TripLocation::SILENT_MINUTES); ?> minutes: the phone may be off, GPS turned off, location permission removed or the app closed. Call the driver.</small>
                  <ul class="mb-0">
                      <?php $__currentLoopData = $silentTrips; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <li>
                          <strong><?php echo e($t['truck']); ?></strong> &middot; <a href="<?php echo e(route('route-preview', $t['route_id'])); ?>"><?php echo e($t['trip_no']); ?></a>
                          &middot; <?php echo e($t['driver']); ?> <?php if($t['phone']): ?> (+255<?php echo e($t['phone']); ?>) <?php endif; ?>
                          &middot; last seen <strong><?php echo e($t['last_seen']->format('d M H:i')); ?></strong> (<?php echo e($t['last_seen']->diffForHumans()); ?>)
                      </li>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </ul>
              </div>
              <?php endif; ?>

              <form method="get" action="<?php echo e(route('trips-map')); ?>" class="row g-2 align-items-end mb-3">
                  <div class="col-md-3">
                      <label class="col-form-label">From</label>
                      <input class="form-control" type="date" name="from" value="<?php echo e($from); ?>">
                  </div>
                  <div class="col-md-3">
                      <label class="col-form-label">To</label>
                      <input class="form-control" type="date" name="to" value="<?php echo e($to); ?>">
                  </div>
                  <div class="col-md-3">
                      <label class="col-form-label">Truck</label>
                      <select class="form-select" name="truck_id">
                          <option value="">All trucks</option>
                          <?php $__currentLoopData = $trucks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $truck): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                              <option value="<?php echo e($truck->id); ?>" <?php if((string) $truckId === (string) $truck->id): echo 'selected'; endif; ?>><?php echo e($truck->plate_no); ?></option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      </select>
                  </div>
                  <div class="col-md-3">
                      <button class="btn btn-primary w-100" type="submit">Show</button>
                  </div>
              </form>

              <div class="mb-2 small" id="tripsLegend"></div>

              <?php if($lastSeen->count()): ?>
              <div class="d-flex flex-wrap gap-2 mb-2">
                  <?php $__currentLoopData = $lastSeen; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $seen): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <span class="badge bg-light text-dark border">
                          <strong><?php echo e($seen['truck']); ?></strong> last seen <?php echo e($seen['time']); ?>

                          <?php if($seen['speed'] !== null): ?> &middot; <?php echo e(round($seen['speed'])); ?> km/h <?php endif; ?>
                      </span>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </div>
              <?php endif; ?>

              <?php if($points->count()): ?>
                  <div id="tripsMap"></div>
              <?php else: ?>
                  <div class="alert alert-light border">No locations recorded for this period.</div>
              <?php endif; ?>

              <?php if($noLocation->count()): ?>
              <h6 class="mt-4">Saved without location (<?php echo e($noLocation->count()); ?>)</h6>
              <div class="table-responsive">
                  <table class="table table-sm">
                      <thead><tr><th>Time</th><th>Truck</th><th>Trip</th><th>Action</th><th>By</th><th>Reason</th></tr></thead>
                      <tbody>
                          <?php $__currentLoopData = $noLocation; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                          <tr>
                              <td><?php echo e($loc->created_at->format('d M Y H:i')); ?></td>
                              <td><?php echo e(optional(optional($loc->route)->our_truck)->plate_no); ?></td>
                              <td><a href="<?php echo e(route('route-preview', $loc->route_id)); ?>"><?php echo e(optional($loc->route)->trip_no); ?></a></td>
                              <td><?php echo e($loc->eventLabel()); ?></td>
                              <td><?php echo e(optional($loc->user)->first_name); ?></td>
                              <td><span class="badge bg-warning text-dark" title="<?php echo e($loc->status); ?>"><?php echo e($loc->reason()); ?></span></td>
                          </tr>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                      </tbody>
                  </table>
              </div>
              <?php endif; ?>
          </div>
      </div>
  </div>

  <?php if($points->count()): ?>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
  <script>
  (function () {
      var points = <?php echo json_encode($points, 15, 512) ?>;
      var colors = ['#1565c0', '#2e7d32', '#c62828', '#6a1b9a', '#ef6c00', '#00838f', '#5d4037', '#ad1457'];
      var map = L.map('tripsMap');
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);

      var byTruck = {};
      points.forEach(function (p) { (byTruck[p.truck] = byTruck[p.truck] || []).push(p); });

      var all = [], legend = [];
      Object.keys(byTruck).forEach(function (truck, i) {
          var color = colors[i % colors.length], line = [];
          byTruck[truck].forEach(function (p, j) {
              var last = j === byTruck[truck].length - 1;
              L.circleMarker([p.lat, p.lng], { radius: last ? 9 : (p.tracking ? 3 : 6), color: color, fillColor: color, fillOpacity: last ? 0.9 : 0.5, weight: 2 })
                  .addTo(map)
                  .bindPopup('<b>' + truck + '</b>' + (last ? ' (latest)' : '') + '<br>Trip: <a href="<?php echo e(url('v1/route/preview')); ?>/' + p.route_id + '">' + (p.trip || p.route_id) + '</a><br>' + p.event + '<br>' + p.time + '<br>' + (p.by || '') + ' &middot; &plusmn;' + p.accuracy + ' m' + (p.speed !== null ? ' &middot; ' + Math.round(p.speed) + ' km/h' : ''));
              line.push([p.lat, p.lng]);
              all.push([p.lat, p.lng]);
          });
          if (line.length > 1) { L.polyline(line, { color: color, weight: 2, opacity: 0.6 }).addTo(map); }
          legend.push('<span class="truck-dot" style="background:' + color + '"></span>' + truck + ' (' + line.length + ')');
      });

      document.getElementById('tripsLegend').innerHTML = legend.join(' &nbsp; ') + ' &nbsp; <span class="text-muted">&middot; big dot = latest position</span>';
      map.fitBounds(L.latLngBounds(all).pad(0.2), { maxZoom: 14 });
  })();
  </script>
  <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/sales_management/trips-map.blade.php ENDPATH**/ ?>