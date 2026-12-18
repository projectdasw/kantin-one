<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantOrderController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->to(filament()->getLoginUrl());
    }

    return match (Auth::user()->role) {
        'super_admin', 'administrator' => redirect()->route('filament.admin.pages.dashboard'),
        'canteen_manager' => redirect()->route('dashboard.canteen_manager'),
        'tenant', 'tenant_employee' => redirect()->route('dashboard.tenant'),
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

    // Route::post('/checkout/details', [CustomerOrderController::class, 'storeCheckoutDetails'])
    //     ->name('checkout.details');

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

// Route::get('/orders/payment', function () {
//     return view('customer.pay');
// })->name('customer.pay');

// Route::get('/orders/payment_status', function () {
//     return view('customer.paycomplete');
// })->name('customer.paycomplete');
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

    /* Tenant Management */
    /* -------------------------------------------------------------------------- */
    /* Index & Search */
    /* -------------------------------------------------------------------------- */
    Route::post('/tenants/search', [TenantController::class, 'index'])
        ->name('tenants.search');

    Route::post('/tenants/inactive/search', [TenantController::class, 'inactive'])
        ->name('tenants.inactive.search');

    Route::post('/tenants/trash/search', [TenantController::class, 'trash'])
        ->name('tenants.trash.search');

    Route::get('/tenants', [TenantController::class, 'index'])
        ->name('tenants.index');

    Route::get('/tenants/inactive', [TenantController::class, 'inactive'])
        ->name('tenants.inactive');

    Route::get('/tenants/trash', [TenantController::class, 'trash'])
        ->name('tenants.trash');

    Route::post('/tenants/restore', [TenantController::class, 'restore'])
        ->name('tenants.restore');

    Route::post('/tenants/force-delete', [TenantController::class, 'forceDelete'])
        ->name('tenants.force-delete');
    /* -------------------------------------------------------------------------- */

    /* Create */
    /* -------------------------------------------------------------------------- */
    Route::get('/tenants/create', [TenantController::class, 'create'])
        ->name('tenants.create');

    Route::post('/tenants', [TenantController::class, 'store'])
        ->name('tenants.store');
    /* -------------------------------------------------------------------------- */

    /* Detail */
    /* -------------------------------------------------------------------------- */
    Route::post('/tenants/detail', [TenantController::class, 'selectDetail'])
        ->name('tenants.select-detail');

    Route::get('/tenants/detail', [TenantController::class, 'show'])
        ->name('tenants.show');
    /* -------------------------------------------------------------------------- */

    /* Edit */
    /* -------------------------------------------------------------------------- */
    Route::post('/tenants/edit', [TenantController::class, 'selectEdit'])
        ->name('tenants.select-edit');

    Route::get('/tenants/edit', [TenantController::class, 'edit'])
        ->name('tenants.edit');

    Route::put('/tenants/edit', [TenantController::class, 'update'])
        ->name('tenants.update');
    /* -------------------------------------------------------------------------- */

    /* Status & Delete */
    /* -------------------------------------------------------------------------- */
    Route::post('/tenants/status', [TenantController::class, 'toggleStatus'])
        ->name('tenants.toggle-status');

    Route::post('/tenants/delete', [TenantController::class, 'destroy'])
        ->name('tenants.destroy');
    /* -------------------------------------------------------------------------- */

    /* Outlet Management */
    Route::prefix('outlets')->name('outlets.')->controller(OutletController::class)->group(function () {
        Route::post('/search', 'index')->name('search');
        Route::post('/inactive/search', 'inactive')->name('inactive.search');
        Route::post('/trash/search', 'trash')->name('trash.search');
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/detail', 'selectDetail')->name('select-detail');
        Route::get('/detail', 'show')->name('show');
        Route::post('/edit', 'selectEdit')->name('select-edit');
        Route::get('/edit', 'edit')->name('edit');
        Route::put('/edit', 'update')->name('update');
        Route::post('/status', 'toggleStatus')->name('toggle-status');
        Route::post('/delete', 'destroy')->name('destroy');
        Route::get('/inactive', 'inactive')->name('inactive');
        Route::get('/trash', 'trash')->name('trash');
        Route::post('/restore', 'restore')->name('restore');
        Route::post('/force-delete', 'forceDelete')->name('force-delete');
    });

    /* -------------------------------------------------------------------------- */

    /* Product Management */
    /* -------------------------------------------------------------------------- */

    /* Index & Search */
    Route::post('/products/search', [ProductController::class, 'index'])
        ->name('products.search');

    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');

    Route::post('/products/inactive/search', [ProductController::class, 'inactive'])
        ->name('products.inactive.search');

    Route::get('/products/inactive', [ProductController::class, 'inactive'])
        ->name('products.inactive');

    /* Create */
    Route::get('/products/create', [ProductController::class, 'create'])
        ->name('products.create');

    Route::post('/products', [ProductController::class, 'store'])
        ->name('products.store');

    /* Detail */
    Route::post('/products/detail', [ProductController::class, 'selectDetail'])
        ->name('products.select-detail');

    Route::get('/products/detail', [ProductController::class, 'show'])
        ->name('products.show');

    /* Edit */
    Route::post('/products/edit', [ProductController::class, 'selectEdit'])
        ->name('products.select-edit');

    Route::get('/products/edit', [ProductController::class, 'edit'])
        ->name('products.edit');

    Route::put('/products/edit', [ProductController::class, 'update'])
        ->name('products.update');

    /* Availability & Delete */
    Route::post('/products/status', [ProductController::class, 'toggleStatus'])
        ->name('products.toggle-status');

    Route::post('/products/delete', [ProductController::class, 'destroy'])
        ->name('products.destroy');

    Route::get('/products/trash', [ProductController::class, 'trash'])
        ->name('products.trash');

    Route::post('/products/trash/search', [ProductController::class, 'trash'])
        ->name('products.trash.search');

    Route::post('/products/restore', [ProductController::class, 'restore'])
        ->name('products.restore');

    Route::post('/products/force-delete', [ProductController::class, 'forceDelete'])
        ->name('products.force-delete');
});
/* -------------------------------------------------------------------------- */

/* Dashboard - Kepala Pengelola Tenant */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:canteen_manager'])->group(function () {
    Route::get('/pengelola-tenant/dashboard', function () {
        return view('dashboard.canteen_manager.index');
    })->name('dashboard.canteen_manager');

    Route::get('/pengelola-tenant/meja', [TableController::class, 'monitor'])
        ->name('tables.monitor');

    Route::get('/tenant/pesanan', function () {
        return view('orders.tenant.index');
    })->name('tenant.orders.index');

    Route::get('/tenant/penjualan', function () {
        return view('orders.tenant.sales');
    })->name('tenant.sales.index');

    Route::get('/tenant/dashboard', function () {
        return view('orders.tenant.dashboard');
    })->name('tenant.dashboard');

    Route::get('/tenant/produk', function () {
        return view('orders.tenant.products');
    })->name('tenant.products.index');
});
/* -------------------------------------------------------------------------- */

/* Dashboard - Kepala Tenant & Pegawai Tenant */
/* -------------------------------------------------------------------------- */
Route::middleware(['auth', 'auth.session', 'prevent.back', 'role:tenant,tenant_employee'])->group(function () {
    Route::get('/tenant/orders', [TenantOrderController::class, 'index'])
        ->name('tenant.orders.data');

    Route::post('/tenant/orders/update-status', [TenantOrderController::class, 'updateStatus'])
        ->name('tenant.orders.update-status');

    Route::get('/tenant/dashboard', function () {
        return view('dashboard.tenant.index');
    })->name('dashboard.tenant');

    Route::get('/tenant/produk_tenant', function () {
        return view('dashboard.tenant.products');
    })->name('tenant.produk_tenant');

    Route::get('/tenant/penjualan_tenant', function () {
        return view('dashboard.tenant.sales');
    })->name('tenant.penjualan_tenant');

    Route::get('/tenant/products', function () {
        return view('dashboard.tenant.products.index');
    })->name('tenant.products');

    Route::get('/tenant/sales', function () {
        return view('dashboard.tenant.sales.index');
    })->name('tenant.sales');
});
