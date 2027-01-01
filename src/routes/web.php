<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CanteenManagerDashboardController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OperationalDashboardController;
use App\Http\Controllers\OutletManagerMonitoringController;
use App\Http\Controllers\TenantMonitoringController;
use App\Http\Controllers\TenantOrderController;
use App\Http\Controllers\TenantProductController;
use App\Http\Controllers\TenantSalesController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->name('locale.switch');

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->to(filament()->getLoginUrl());
    }

    return match (Auth::user()->role) {
        'super_admin', 'administrator' => redirect()->route('filament.admin.pages.dashboard'),
        'tenant' => redirect()->route('dashboard.tenant'),
        'canteen_manager' => redirect()->route('dashboard.canteen_manager'),
        'outlet_manager' => redirect()->route('dashboard.outlet_manager'),
        'tenant_employee' => redirect()->route('dashboard.employee'),
        default => abort(403),
    };
});

/* Order Page - Customer */
/* -------------------------------------------------------------------------- */
/*
|--------------------------------------------------------------------------
| Customer Ordering
|--------------------------------------------------------------------------
*/

Route::prefix('orders')->name('customer.')->group(function () {
    Route::post('/simulate-table', [CustomerOrderController::class, 'simulateTableConnection'])
        ->name('table.simulate');

    Route::post('/disconnect-table', [CustomerOrderController::class, 'disconnectSimulatedTable'])
        ->name('table.disconnect');

    Route::get('/', [CustomerOrderController::class, 'index'])
        ->name('index');

    Route::get('/tenant', [CustomerOrderController::class, 'tenants'])
        ->name('tenants');

    Route::post('/tenant', [CustomerOrderController::class, 'storeTenants'])
        ->name('tenants.store');

    Route::get('/products', [CustomerOrderController::class, 'products'])
        ->name('products');

    Route::post('/cart/items/{product}/increase', [CustomerCartController::class, 'increase'])
        ->name('cart.increase');

    Route::post('/cart/items/{product}/decrease', [CustomerCartController::class, 'decrease'])
        ->name('cart.decrease');

    Route::post('/cart/items/{productId}/remove', [CustomerCartController::class, 'remove'])
        ->name('cart.remove');

    Route::post('/service', [CustomerOrderController::class, 'storeService'])
        ->name('service.store');

    Route::post('/checkout/place-order', [CustomerOrderController::class, 'placeOrder'])
        ->name('checkout.place-order');

    Route::get('/payment', [CustomerOrderController::class, 'payment'])
        ->name('payment');

    Route::get('/payment/status', [CustomerOrderController::class, 'paymentStatus'])
        ->name('payment.status');

    Route::post('/payment/simulate', [CustomerOrderController::class, 'simulatePayment'])
        ->name('payment.simulate');

    Route::post('/payment/simulate-failure', [CustomerOrderController::class, 'simulatePaymentFailure'])
        ->name('payment.simulate-failure');

    Route::post('/payment/retry', [CustomerOrderController::class, 'retryPayment'])
        ->name('payment.retry');
});

Route::get('/orders/cart', [CustomerOrderController::class, 'cart'])
    ->name('customer.cart');

Route::get('/orders/checkout', [CustomerOrderController::class, 'checkout'])
    ->name('customer.checkout');

Route::get('/orders/history', [CustomerOrderController::class, 'history'])
    ->name('customer.history');

Route::post('/orders/history/search', [CustomerOrderController::class, 'searchHistory'])
    ->name('customer.history.search');

Route::get('/orders/status', [CustomerOrderController::class, 'status'])
    ->name('customer.status');

Route::get('/orders/status/data', [CustomerOrderController::class, 'trackingData'])
    ->name('customer.status.data');
/* -------------------------------------------------------------------------- */

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:administrator'])->group(function () {

    /* Login Page */
    /* -------------------------------------------------------------------------- */
    Route::get('/dashboard', function () {
        return redirect()->route('filament.admin.pages.dashboard');
    })->name('dashboard');
    /* -------------------------------------------------------------------------- */

    /* Activity Log */
    /* -------------------------------------------------------------------------- */
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->name('activity-logs.index');

    Route::post('/activity-logs/search', [ActivityLogController::class, 'index'])
        ->name('activity-logs.search');
    /* -------------------------------------------------------------------------- */
});
/* -------------------------------------------------------------------------- */

/* Dashboard - Operasional Outlet & Tenant */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:tenant'])->group(function () {
    Route::get('/tenant/dashboard', [OperationalDashboardController::class, 'tenant'])
        ->name('dashboard.tenant');

    Route::get('/tenant/outlets', [TenantMonitoringController::class, 'outlets'])
        ->name('tenant.outlets');

    Route::post('/tenant/outlets/detail', [TenantMonitoringController::class, 'selectOutletDetail'])
        ->name('tenant.outlets.select');

    Route::get('/tenant/outlets/detail', [TenantMonitoringController::class, 'outletDetail'])
        ->name('tenant.outlets.detail');

    Route::get('/tenant/staff', [TenantMonitoringController::class, 'staff'])
        ->name('tenant.staff');

    Route::post('/tenant/staff', [TenantMonitoringController::class, 'storeStaff'])
        ->name('tenant.staff.store');

    Route::put('/tenant/staff/{staff}', [TenantMonitoringController::class, 'updateStaff'])
        ->name('tenant.staff.update');

    Route::post('/tenant/staff/{staff}/toggle-status', [TenantMonitoringController::class, 'toggleStaffStatus'])
        ->name('tenant.staff.toggle-status');

    Route::delete('/tenant/staff/{staff}', [TenantMonitoringController::class, 'destroyStaff'])
        ->name('tenant.staff.destroy');

    Route::post('/tenant/staff/{staff}/restore', [TenantMonitoringController::class, 'restoreStaff'])
        ->name('tenant.staff.restore');

    Route::delete('/tenant/staff/{staff}/force-delete', [TenantMonitoringController::class, 'forceDeleteStaff'])
        ->name('tenant.staff.force-delete');

    Route::get('/tenant/orders-history', [TenantMonitoringController::class, 'orders'])
        ->name('tenant.orders.history');
});

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:tenant,outlet_manager'])->group(function () {
    Route::post('/tenant/products', [TenantProductController::class, 'store'])
        ->name('tenant.products.store');

    Route::put('/tenant/products/{product}', [TenantProductController::class, 'update'])
        ->name('tenant.products.update');

    Route::delete('/tenant/products/{product}', [TenantProductController::class, 'destroy'])
        ->name('tenant.products.destroy');

    Route::post('/tenant/products/{product}/restore', [TenantProductController::class, 'restore'])
        ->name('tenant.products.restore');

    Route::delete('/tenant/products/{product}/force-delete', [TenantProductController::class, 'forceDelete'])
        ->name('tenant.products.force-delete');
});

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:canteen_manager'])->group(function () {
    Route::get('/canteen-manager/dashboard', [CanteenManagerDashboardController::class, 'index'])
        ->name('dashboard.canteen_manager');

    Route::get('/canteen-manager/outlets', [CanteenManagerDashboardController::class, 'outlets'])
        ->name('canteen_manager.outlets');

    Route::get('/canteen-manager/orders', [CanteenManagerDashboardController::class, 'orders'])
        ->name('canteen_manager.orders');

    Route::get('/canteen-manager/tables', [CanteenManagerDashboardController::class, 'tables'])
        ->name('canteen_manager.tables');

    Route::post('/canteen-manager/tables/{table}/toggle-status', [CanteenManagerDashboardController::class, 'toggleTableStatus'])
        ->name('canteen_manager.tables.toggle-status');

    Route::get('/pengelola-tenant/dashboard', function () {
        return redirect()->route('dashboard.canteen_manager');
    });
});

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:outlet_manager'])->group(function () {
    Route::get('/outlet-manager/dashboard', [OperationalDashboardController::class, 'outletManager'])
        ->name('dashboard.outlet_manager');

    Route::get('/outlet-manager/orders', [OutletManagerMonitoringController::class, 'orders'])
        ->name('outlet_manager.orders');

    Route::get('/outlet-manager/staff', [OutletManagerMonitoringController::class, 'staff'])
        ->name('outlet_manager.staff');

    Route::post('/outlet-manager/staff', [OutletManagerMonitoringController::class, 'storeStaff'])
        ->name('outlet_manager.staff.store');

    Route::put('/outlet-manager/staff/{staff}', [OutletManagerMonitoringController::class, 'updateStaff'])
        ->name('outlet_manager.staff.update');

    Route::post('/outlet-manager/staff/{staff}/toggle-status', [OutletManagerMonitoringController::class, 'toggleStaffStatus'])
        ->name('outlet_manager.staff.toggle-status');
});

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:tenant_employee'])->group(function () {
    Route::get('/pegawai/dashboard', [OperationalDashboardController::class, 'employee'])
        ->name('dashboard.employee');
});

Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:tenant,outlet_manager,tenant_employee'])->group(function () {
    Route::get('/tenant/orders', [TenantOrderController::class, 'index'])
        ->name('tenant.orders.data');

    Route::post('/tenant/orders/update-status', [TenantOrderController::class, 'updateStatus'])
        ->name('tenant.orders.update-status');

    Route::get('/tenant/produk_tenant', [TenantProductController::class, 'index'])
        ->name('tenant.produk_tenant');

    Route::get('/tenant/penjualan_tenant', [TenantSalesController::class, 'index'])
        ->name('tenant.penjualan_tenant');

    Route::get('/tenant/products', [TenantProductController::class, 'index'])
        ->name('tenant.products');

    Route::post('/tenant/products/{product}/toggle', [TenantProductController::class, 'toggleAvailability'])
        ->name('tenant.products.toggle');

    Route::get('/tenant/sales', [TenantSalesController::class, 'index'])
        ->name('tenant.sales');

    Route::post('/tenant/sales/close', [TenantSalesController::class, 'close'])
        ->name('tenant.sales.close');
});
