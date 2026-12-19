<?php
use App\Http\Controllers\API\Auth\CustomersController;
use App\Http\Controllers\API\Auth\PortalUsersController;
use App\Http\Controllers\API\Companies\BranchesController;
use App\Http\Controllers\API\Places\PlacesController;
use App\Http\Controllers\API\Products\ProductsController;
use App\Http\Controllers\API\Products\RisksController as ProductsRisksController;
use App\Http\Controllers\API\Quotations\QuotationsController;
use App\Http\Controllers\Payments\PaymentsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Tests\OpenAIs\DalleControllers;

use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\WhatsAppGatewayController;
use App\Http\Controllers\API\Driver\DriverAppController;
use App\Http\Controllers\API\App\AppAuthController;

Route::post('/send-whatsapp', [WhatsAppController::class, 'send']);
Route::post('/call-back-whatsapp', [WhatsAppController::class, 'send']);

Route::post('v1/whatsapp/callback', [WhatsAppGatewayController::class, 'replyCustomer']);
Route::get('v1/whatsapp/callback', [WhatsAppGatewayController::class, 'returnChallenge']);

Route::get("/Test/Dalle/Test", [DalleControllers::class, 'test']);

// Oppah mobile app (mobile/oppah_app) - all staff roles
Route::prefix('app/v1')->group(function () {
    Route::post('login', [AppAuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'app.user'])->group(function () {
        Route::get('me', [AppAuthController::class, 'me']);
        Route::post('logout', [AppAuthController::class, 'logout']);

        // Arifa (notifications) for every role
        Route::controller(\App\Http\Controllers\API\App\NotificationsController::class)->group(function () {
            Route::post('devices', 'register');
            Route::post('devices/remove', 'unregister');
            Route::get('notifications', 'index');
            Route::get('notifications/unread', 'unreadCount');
            Route::post('notifications/read', 'read');
            Route::post('notifications/test', 'test')->middleware('throttle:5,1');
        });

        // Phase 2: Mbao cashier
        Route::prefix('mbao')->controller(\App\Http\Controllers\API\App\MbaoController::class)->group(function () {
            Route::get('dashboard', 'dashboard');
            Route::get('products', 'products');
            Route::post('cash-sales', 'cashSale');
            Route::get('cash-sales/today', 'cashSalesToday');
            Route::get('cash-sales/{id}', 'cashReceipt')->whereNumber('id');
            Route::get('customers', 'customers');
            Route::post('customers', 'addCustomer');
            Route::get('invoices', 'invoices');
            Route::post('invoices', 'createInvoice');
            Route::get('invoices/{id}', 'invoiceShow')->whereNumber('id');
            Route::post('invoices/{id}/items', 'updateInvoice')->whereNumber('id');
            Route::post('invoices/{id}/confirm', 'confirmInvoice')->whereNumber('id');
            Route::post('invoices/{id}/pay', 'payInvoice')->whereNumber('id');
            Route::post('invoices/{id}/goods', 'invoiceGoods')->whereNumber('id');
            Route::get('excess', 'excess');
            Route::get('expenses', 'expenses');
            Route::post('expenses', 'addExpense');
            Route::post('expenses/types', 'addExpenseType');
            Route::post('expenses/{id}/delete', 'deleteExpense')->whereNumber('id');
            Route::get('day', 'day');
            Route::post('day/end', 'endDay');
            Route::post('day/reopen', 'reopenDay');
            Route::post('deposits', 'deposit');
            Route::get('top-products', 'topProducts');
        });

        // Hardware cashier (same answers as mbao/, no End Day; Daily Profit instead)
        Route::prefix('hardware')->controller(\App\Http\Controllers\API\App\HardwareController::class)->group(function () {
            Route::get('dashboard', 'dashboard');
            Route::get('products', 'products');
            Route::post('cash-sales', 'cashSale');
            Route::get('cash-sales/today', 'cashSalesToday');
            Route::get('cash-sales/{id}', 'cashReceipt')->whereNumber('id');
            Route::get('customers', 'customers');
            Route::post('customers', 'addCustomer');
            Route::get('invoices', 'invoices');
            Route::post('invoices', 'createInvoice');
            Route::get('invoices/{id}', 'invoiceShow')->whereNumber('id');
            Route::post('invoices/{id}/items', 'updateInvoice')->whereNumber('id');
            Route::post('invoices/{id}/confirm', 'confirmInvoice')->whereNumber('id');
            Route::post('invoices/{id}/pay', 'payInvoice')->whereNumber('id');
            Route::get('expenses', 'expenses');
            Route::post('expenses', 'addExpense');
            Route::post('expenses/types', 'addExpenseType');
            Route::post('expenses/{id}/delete', 'deleteExpense')->whereNumber('id');
            Route::get('profit', 'profit');
            Route::get('top-products', 'topProducts');
        });

        // Phase 4: owner (admin) 360° view
        Route::prefix('admin')->controller(\App\Http\Controllers\API\App\AdminController::class)->group(function () {
            Route::get('overview', 'overview');
            Route::get('excess', 'excess');
            Route::get('dashboard', 'dashboard');
            Route::get('stores', 'stores');
            Route::get('stores/today', 'storesToday');
            Route::get('stores/{id}', 'store')->whereNumber('id');
            Route::post('stores/{id}/reopen', 'reopenDay')->whereNumber('id');
            Route::get('slips/{id}', 'slip')->whereNumber('id');
            Route::get('deposits/{id}', 'deposit')->whereNumber('id');
            Route::get('debts', 'debts');
            Route::get('debts/{module}/{id}', 'debtor')->whereNumber('id');
            Route::get('profit', 'profit');
            Route::get('top-products', 'topProducts');
            Route::get('reports', 'reports');
            Route::get('trucks', 'trucks')->middleware('module:trucks_app');
            Route::get('trucks/map', 'trucksMap')->middleware('module:trucks_app');
            Route::get('trucks/trips/{id}', 'trip')->whereNumber('id')->middleware('module:trucks_app');
            Route::get('approvals', 'approvals');
            Route::post('approvals/{type}/{id}/{action}', 'decide')->whereIn('type', ['edit', 'transfer', 'edit_old', 'transfer_old'])->whereIn('action', ['approve', 'reject'])->whereNumber('id');
        });
    });
});

// Driver Android app (mobile/driver_app)
Route::prefix('driver/v1')->middleware('module:trucks')->group(function () {
    Route::post('login', [DriverAppController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [DriverAppController::class, 'logout']);
        Route::get('me', [DriverAppController::class, 'me']);
        Route::get('trips', [DriverAppController::class, 'trips']);
        Route::post('trips', [DriverAppController::class, 'createTrip']);
        Route::get('trips/{id}', [DriverAppController::class, 'trip']);
        Route::post('trips/{id}/route-plans', [DriverAppController::class, 'addRoutePlan']);
        Route::post('trips/{id}/expenses', [DriverAppController::class, 'addExpense']);
        Route::post('trips/{id}/submit', [DriverAppController::class, 'submitTrip']);
        Route::post('locations', [DriverAppController::class, 'locations']);
    });
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});



//Portal Users Auth
Route::post('v1/Auth', [PortalUsersController::class, 'login']);

//Customers Auth
Route::post('v1/Customers/SelfRegistration',[CustomersController::class, 'register']);
Route::post('v1/Customers/Auth', [CustomersController::class, 'login']);
Route::post('v1/Customers/Auth/PasswordReset', [CustomersController::class, 'resetPassword']);

Route::get('v1/policies/quotations/receipt/{id}',[QuotationsController::class, 'streamPdfReceipt'])->name('quotation-stream');




Route::middleware(['auth:sanctum'])->group(function () 
{
        //Customer Quotations
        Route::post('v1/Quotations/CustomersQuotations',[QuotationsController::class, 'CustomersQuotations']);
        Route::post('v1/Quotations/CustomersQuotations/Register',[QuotationsController::class, 'RegisterCustomerQuotation']);

         //Verify OTP
         Route::post('v1/Customers/VerifyOTP',[CustomersController::class, 'VerifyOTP']);

         //Resend OTP
         Route::post('v1/Customers/ResendOTP',[CustomersController::class, 'ResendOTP']);
});


Route::group(['prefix' => 'v1/','middleware' => ['auth:sanctum']], function()
{
    //Portal Users Auth
    Route::post('Register',[PortalUsersController::class, 'register']);
    Route::post('Users',[PortalUsersController::class, 'get']);
    Route::post('Authenticated',[PortalUsersController::class, 'getUser']);
    Route::post('Logout',[PortalUsersController::class, 'logout']);
    Route::post('Update',[PortalUsersController::class, 'update']);

    //Customers Auth
    Route::post('Customers/Register',[CustomersController::class, 'register']);
    Route::post('Customers',[CustomersController::class, 'get']);
    Route::post('Customers/Authenticated',[CustomersController::class, 'getCustomer']);
    Route::post('Customers/Logout',[CustomersController::class, 'logout']);
    Route::post('Customers/Update',[CustomersController::class, 'update']);
    Route::post('Customers/Search',[CustomersController::class, 'search']);

    //Branches
    Route::post('Companies/Branches',[BranchesController::class, 'get']);
    Route::post('Companies/Branches/Search',[BranchesController::class, 'search']);
    Route::post('Companies/Branches/Register',[BranchesController::class, 'register']);
    Route::post('Companies/Branches/Update',[BranchesController::class, 'update']);

    //Places
    Route::post('Places/Regions',[PlacesController::class, 'getRegions']);
    Route::post('Places/Regions/Search',[PlacesController::class, 'searchRegions']);
    Route::post('Places/Districts',[PlacesController::class, 'getDistricts']);
    Route::post('Places/Districts/Search',[PlacesController::class, 'searchDistricts']);
    Route::post('Places/Wards',[PlacesController::class, 'getWards']);
    Route::post('Places/Wards/Search',[PlacesController::class, 'searchWards']);

    //Products
    Route::post('Products',[ProductsController::class, 'get']);
    Route::post('Products/Search',[ProductsController::class, 'search']);
    Route::post('Products/Register',[ProductsController::class, 'register']);
    Route::post('Products/Update',[ProductsController::class, 'update']);
   


});



