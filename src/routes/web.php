<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TenantOrderController;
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
