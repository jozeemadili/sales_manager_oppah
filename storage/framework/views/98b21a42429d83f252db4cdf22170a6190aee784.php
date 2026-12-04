<?php $__env->startSection('title'); ?>Typeahead
 <?php echo e($title); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startPush('css'); ?>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
	<?php $__env->startComponent('components.breadcrumb'); ?>
		<?php $__env->slot('breadcrumb_title'); ?>
			<h3>Typeahead</h3>
		<?php $__env->endSlot(); ?>
		<li class="breadcrumb-item">Forms</li>
		<li class="breadcrumb-item">Form Widgets</li>
		<li class="breadcrumb-item active">Typeahead</li>
	<?php echo $__env->renderComponent(); ?>

    <div class="container-fluid">
        <div class="typeahead">
            <div class="row">
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Basic Demo</h5>
                            <span>This is the simple demo for Typeahead.</span>
                        </div>
                        <div class="card-body">
                            <div id="the-basics">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="States of USA" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Prefetch</h5>
                            <span>Prefetched data is fetched and processed on initialization</span>
                        </div>
                        <div class="card-body">
                            <div id="prefetch">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="Countries" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Bloodhound (Suggestion Engine)</h5>
                            <span>Bloodhound offers advanced functionalities such as prefetching and backfilling with remote data.</span>
                        </div>
                        <div class="card-body">
                            <div id="bloodhound">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="States of USA" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Remote</h5>
                            <span>Remote data is only used when the data provided by local and prefetch is insufficient</span>
                        </div>
                        <div class="card-body">
                            <div id="remote">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="Choose Option" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Custom Templates</h5>
                            <span>Custom templates give you full control over how suggestions get rendered</span>
                        </div>
                        <div class="card-body">
                            <div id="custom-templates">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="Oscar winners" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Multiple Sections with Headers</h5>
                            <span>Two datasets that are prefetched, stored, and searched on the client. Highlighting is enabled.</span>
                        </div>
                        <div class="card-body">
                            <div id="multiple-datasets">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="NBA and NHL teams" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Default Suggestions</h5>
                            <span>Default suggestions can be shown for empty queries.</span>
                        </div>
                        <div class="card-body">
                            <div id="default-suggestions">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="NFL Teams" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12 col-md-6">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>Scrollable Dropdown Menu</h5>
                            <span>Dataset shows in scrollable dropdown menu.</span>
                        </div>
                        <div class="card-body">
                            <div id="scrollable-dropdown-menu">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" placeholder="Countries" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header pb-0">
                            <h5>RTL Support</h5>
                            <span>Dataset shows in Right Side.</span>
                        </div>
                        <div class="card-body">
                            <div id="rtl-support">
                                <form class="theme-form">
                                    <div class="form-group">
                                        <input class="form-control typeahead form-control" type="text" dir="rtl" placeholder="Countries" />
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

	<?php $__env->startPush('scripts'); ?>
    <script src="<?php echo e(asset('assets/js/typeahead/handlebars.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/typeahead/typeahead.bundle.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/typeahead/typeahead.custom.js')); ?>"></script>
	<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /Users/josephatwilliammadili/Desktop/new3/PROJECTS/New LARAVEL PROJECTS/sales_manager_portal/resources/views/admin/forms/typeahead.blade.php ENDPATH**/ ?>