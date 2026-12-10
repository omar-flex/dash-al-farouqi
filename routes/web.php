<?php

use App\Http\Controllers\Apps\PermissionManagementController;
use App\Http\Controllers\Apps\RoleManagementController;
use App\Http\Controllers\Apps\UserManagementController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ManifestAuthorization\InboundsController;
use App\Http\Controllers\OperationManagement\EnterRequestController;
use App\Http\Controllers\OperationManagement\OutboundsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WarehouseManagement\LocationController;
use App\Http\Controllers\WarehouseManagement\ProductTraceabilityController;
use App\Http\Controllers\WarehouseManagement\WarehouseController;
use App\Http\Controllers\WarehouseManagement\WarehouseMapController;
use App\Http\Controllers\WarehouseManagement\WarehouseReportTemplateController;
use App\Models\EnterRequest;
use App\Services\Inventory\InventoryAuditor;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware(['auth'])->group(function () {

    Route::get('/upload-limits', function () {
        return [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_file_uploads' => ini_get('max_file_uploads'),
        ];
    });

    Route::post('/check-remaining-quantity', function (InventoryAuditor $auditor) {
        $report = $auditor->run();

        return response()->json([
            'message' => __('Read-only inventory audit completed. No quantities were changed.'),
            'summary' => $report['summary'] ?? null,
        ]);
    })->middleware('role:administrator')->name('check.remaining.quantity');

    Route::get('/', [DashboardController::class, 'index']);

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::name('dashboard.warehouse-map.')
        ->prefix('dashboard/warehouse-map')
        ->group(function () {
            Route::get('/', [WarehouseMapController::class, 'data'])->name('data');
            Route::get('products', [WarehouseMapController::class, 'products'])->name('products');
            Route::get('lines/{line}', [WarehouseMapController::class, 'line'])->name('line');
        });

    Route::resource('customers', CustomerController::class);
    Route::resource('companies', CompanyController::class);

    Route::get('products-search', [ProductController::class, 'search'])->name('products.search');
    Route::resource('products', ProductController::class);

    Route::name('warehouse-management.')
        ->prefix('warehouse-management/')
        ->group(function () {
            Route::resource('warehouses', WarehouseController::class);
            Route::resource('locations', LocationController::class);
            Route::get('/locations-line/{id}/edit', [LocationController::class, 'locationsLine'])->name('line-locations');
            Route::post('/locations-line/{id}/update', [LocationController::class, 'locationsLineUpdate'])->name('line-locations-update');
        });

    Route::get('warehouses-report', [WarehouseController::class, 'report'])->name('warehouses.report');
    Route::get('warehouses-report/products', [WarehouseController::class, 'reportDisclosure'])->name('warehouses.report.products');
    Route::post('warehouses-report/templates', [WarehouseReportTemplateController::class, 'store'])->name('warehouses.report.templates.store');
    Route::delete('warehouses-report/templates/{template}', [WarehouseReportTemplateController::class, 'destroy'])->name('warehouses.report.templates.destroy');
    Route::get('warehouses-report/product-traceability', ProductTraceabilityController::class)->name('warehouses.traceability');
    Route::get('warehouses-report/product-traceability/products', [ProductTraceabilityController::class, 'products'])->name('warehouses.traceability.products');

    Route::name('manifest-authorizations.')
        ->prefix('manifest-authorizations')
        ->middleware('role:administrator')
        ->group(function () {
            Route::get('inbounds/matching', [InboundsController::class, 'matching'])->name('inbounds.matching');
            Route::post('inbounds/approve-matching', [InboundsController::class, 'approveMatching'])->name('inbounds.approve-matching');
            Route::resource('inbounds', InboundsController::class)->only(['index', 'edit', 'update']);
            Route::get('outbounds/matching', [\App\Http\Controllers\ManifestAuthorization\OutboundsController::class, 'matching'])->name('outbounds.matching');
            Route::post('outbounds/approve-matching', [\App\Http\Controllers\ManifestAuthorization\OutboundsController::class, 'approveMatching'])->name('outbounds.approve-matching');
            Route::resource('outbounds', \App\Http\Controllers\ManifestAuthorization\OutboundsController::class)->only(['index', 'edit', 'update']);
        });

    Route::name('operation-management.')
        ->prefix('operation-management/')
        ->group(function () {
            // enter_requests
            Route::resource('enter_requests', EnterRequestController::class);
            Route::post('/enter_requests/{id}/cars/store', [EnterRequestController::class, 'cars'])->name('enter_requests.cars.store');
            Route::post('/enter_requests/{id}/products/store', [EnterRequestController::class, 'products'])->name('enter_requests.products.store');
            Route::delete('enter_requests/files/{id}', [EnterRequestController::class, 'fileDelete'])->name('enter_requests.files.delete');
            Route::get('enter_requests/{id}/pdf', [EnterRequestController::class, 'pdf'])->name('enter_requests.pdf');
            Route::get('inbounds/{id}/receipt-delivery-commitment-form/pdf', [EnterRequestController::class, 'pdfForm'])->name('receipt-delivery-commitment-form.pdf');
            Route::get('enter_requests/{id}/deposit-card', [EnterRequestController::class, 'depositCard'])->name('enter_requests.deposit-card');
            Route::post('/enter_requests/{id}/validations/store', [EnterRequestController::class, 'validations'])->name('enter_requests.validations.store');

            // outbound
            Route::resource('outbounds', OutboundsController::class);
            Route::post('/outbounds/{id}/cars/store', [OutboundsController::class, 'cars'])->name('outbounds.cars.store');
            Route::post('/outbounds/{id}/products/store', [OutboundsController::class, 'products'])->name('outbounds.products.store');
            Route::delete('outbounds/files/{id}', [OutboundsController::class, 'fileDelete'])->name('outbounds.files.delete');
            Route::get('outbounds/{id}/pdf', [OutboundsController::class, 'pdf'])->name('outbounds.pdf');
            Route::get('outbounds/{id}/receipt-delivery-commitment-form/pdf', [OutboundsController::class, 'pdfForm'])->name('outbounds.receipt-delivery-commitment-form.pdf');
            Route::post('/outbounds/{id}/validations/store', [OutboundsController::class, 'validations'])->name('outbounds.validations.store');
            Route::get('outbounds/{id}/output-products', [OutboundsController::class, 'outputProducts'])->name('outputProducts');
            Route::get('outbounds/{id}/output-products/pdf/{car_id}', [OutboundsController::class, 'pdfOutputProducts'])->name('pdfOutputProducts.pdf');
        });

    Route::name('user-management.')
        ->middleware('role:administrator')
        ->group(function () {
            Route::resource('/user-management/users', UserManagementController::class);
            Route::resource('/user-management/roles', RoleManagementController::class);
            Route::resource('/user-management/permissions', PermissionManagementController::class);
        });

    Route::get('/check-vars', function () {
        return [
            'max_input_vars' => ini_get('max_input_vars'),
            'post_max_size' => ini_get('post_max_size'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
        ];
    });

});

Route::get('/error', function () {
    abort(500);
    $outbounds = EnterRequest::where('customer_id', 19)
        ->join('outbounds', 'outbounds.enter_request_id', '=', 'enter_requests.id')
        ->join('outbound_warehouse_items', 'outbounds.id', '=', 'outbound_warehouse_items.outbound_id')
        ->join('warehouse_items', 'warehouse_items.id', '=', 'outbound_warehouse_items.warehouse_item_id')
        ->join('products', 'products.id', '=', 'warehouse_items.product_id')
        ->whereBetween('outbounds.date', ['2025-09-01', '2025-09-30'])
        ->select('outbounds.outbound_number', 'outbounds.date', 'products.name')
        ->toRawSql();

    dd($outbounds);
});

Route::get('/auth/redirect/{provider}', [SocialiteController::class, 'redirect']);

// Available to guests too, so the sign-in page can switch language.
Route::get('/language/{locale}', LanguageController::class)->name('language.switch');

require __DIR__.'/auth.php';
