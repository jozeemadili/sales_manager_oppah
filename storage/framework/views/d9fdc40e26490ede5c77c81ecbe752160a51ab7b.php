<div class="page-main-header">
  <div class="main-header-right row m-0">
    <div class="main-header-left">
      <div class="logo-wrapper"><a href="<?php echo e(route('home')); ?>"><img class="img-fluid" src="<?php echo e(asset('assets/images/logo/psp.png')); ?>" alt=""></a></div>
      <div class="dark-logo-wrapper"><a href="<?php echo e(route('home')); ?>"><img class="img-fluid" src="<?php echo e(asset('assets/images/logo/pp.png')); ?>" alt=""></a></div>
      <div class="toggle-sidebar"><i class="status_toggle middle" data-feather="align-center" id="sidebar-toggle">    </i></div>
    </div>
    <div class="left-menu-header col">
      <ul>
        <li>
          <div class="form-inline search-form">
            <div class="search-bg">
            <?php if(Auth::user()->role == 'Insurer Admin' || Auth::user()->role == 'Insurer Staff' || Auth::user()->role == 'Agent Admin' || Auth::user()->role == 'Agent Staff' || Auth::user()->role == 'Broker Admin' || Auth::user()->role == 'Broker Staff' || Auth::user()->role == 'Bank Assurance Admin' || Auth::user()->role == 'Bank Assurance Staff'): ?>
             <button class="btn btn-sm btn-outline-primary"  data-bs-toggle="modal" data-bs-target="#newModalMotor">Motor <i class="icofont icofont-plus-circle"></i></button>
                  &nbsp;&nbsp;
                 <button class="btn btn-sm btn-outline-primary"  data-bs-toggle="modal" data-bs-target="#newModalNonMotor">Others <i class="icofont icofont-plus-circle"></i></button>
            <?php endif; ?>
          </div>
          </div>
          
        </li>
      </ul>
    </div>
    <div class="nav-right col pull-right right-menu p-0">
      <ul class="nav-menus">
        <li><a class="text-dark" href="#!" onclick="javascript:toggleFullScreen()"><i data-feather="maximize"></i></a></li>
        
        
        <?php if(auth()->guard()->check()): ?>
          <?php ($currentStore = \App\Models\Store::current()); ?>
          <li class="me-2">
            <?php if(Auth::user()->hasFullAccess()): ?>
              <form method="post" action="<?php echo e(route('switch-store')); ?>" class="d-flex align-items-center mb-0">
                <?php echo csrf_field(); ?>
                <label for="storeSwitcher" class="me-2 mb-0 small text-muted text-nowrap"><i class="fa fa-building-o"></i> Store</label>
                <select id="storeSwitcher" name="store_id" class="form-select form-select-sm" style="min-width: 170px" onchange="this.form.submit()">
                  <?php $__currentLoopData = \App\Models\Store::where('status', 'Active')->orderBy('name')->get(['id', 'name']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $headerStore): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($headerStore->id); ?>" <?php if(optional($currentStore)->id === $headerStore->id): echo 'selected'; endif; ?>><?php echo e(strtoupper($headerStore->name)); ?></option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </form>
            <?php else: ?>
              <span class="badge <?php echo e($currentStore ? 'bg-primary' : 'bg-danger'); ?> p-2"><i class="fa fa-building-o"></i> <?php echo e($currentStore ? strtoupper($currentStore->name) : 'NO STORE ASSIGNED'); ?></span>
            <?php endif; ?>
          </li>
        <?php endif; ?>
        <li class="pwa-install d-none">
          <button type="button" class="btn btn-success btn-sm" onclick="oppahInstall()" title="Install Oppah on this phone or computer"><i class="fa fa-download"></i> Install app</button>
        </li>
        <li class="onhover-dropdown p-0">
          <a class="btn btn-primary-light" href="<?php echo e(route('logout')); ?>"><i data-feather="log-out"></i>Log out</a>
        </li>
      </ul>
    </div>
    <div class="d-lg-none mobile-toggle pull-right w-auto"><i data-feather="more-horizontal"></i></div>
  </div>
</div>


 



<?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/layouts/admin/partials/header.blade.php ENDPATH**/ ?>