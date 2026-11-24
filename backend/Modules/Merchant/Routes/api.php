<?php

use Illuminate\Support\Facades\Route;
use Modules\Merchant\Http\Controllers\Admin\AdminDeliveryController;
use Modules\Merchant\Http\Controllers\Admin\AdminMerchantController;
use Modules\Merchant\Http\Controllers\Admin\AdminOrderController;
use Modules\Merchant\Http\Controllers\Admin\AdminQuoteController;
use Modules\Merchant\Http\Controllers\Admin\AdminSupplierController;
use Modules\Merchant\Http\Controllers\MerchantCartController;
use Modules\Merchant\Http\Controllers\MerchantCatalogController;
use Modules\Merchant\Http\Controllers\MerchantDeliveryController;
use Modules\Merchant\Http\Controllers\MerchantOrderController;
use Modules\Merchant\Http\Controllers\MerchantProcurementController;
use Modules\Merchant\Http\Controllers\MerchantProfileController;
use Modules\Merchant\Http\Controllers\MerchantQuoteController;

Route::prefix('api')->middleware('auth:sanctum')->group(function () {
    // ── Merchant catalogue (reuses the central Products catalogue with
    //    wholesale/quantity-tier pricing overlaid server-side) ──────────
    Route::get('/merchant/catalog', [MerchantCatalogController::class, 'index'])
        ->middleware('permission:merchants.catalog.view');
    Route::get('/merchant/catalog/{product}', [MerchantCatalogController::class, 'show'])
        ->middleware('permission:merchants.catalog.view');

    // ── Bulk cart (server-owned; prices always computed server-side) ────
    Route::get('/merchant/cart', [MerchantCartController::class, 'index'])
        ->middleware('permission:merchants.orders.view');
    Route::post('/merchant/cart', [MerchantCartController::class, 'store'])
        ->middleware('permission:merchants.orders.manage');
    Route::put('/merchant/cart/{item}', [MerchantCartController::class, 'update'])
        ->middleware('permission:merchants.orders.manage');
    Route::delete('/merchant/cart/{item}', [MerchantCartController::class, 'destroy'])
        ->middleware('permission:merchants.orders.manage');
    Route::delete('/merchant/cart', [MerchantCartController::class, 'clear'])
        ->middleware('permission:merchants.orders.manage');

    // ── Merchant orders ─────────────────────────────────────────────────
    Route::get('/merchant/orders', [MerchantOrderController::class, 'index'])
        ->middleware('permission:merchants.orders.view');
    Route::post('/merchant/orders', [MerchantOrderController::class, 'store'])
        ->middleware('permission:merchants.orders.manage');
    Route::get('/merchant/orders/{order}', [MerchantOrderController::class, 'show'])
        ->middleware('permission:merchants.orders.view');

    // ── Supplier quotations / RFQ ───────────────────────────────────────
    Route::get('/merchant/quotes', [MerchantQuoteController::class, 'index'])
        ->middleware('permission:procurement.quotes.view');
    Route::post('/merchant/quotes', [MerchantQuoteController::class, 'store'])
        ->middleware('permission:procurement.quotes.manage');
    Route::get('/merchant/quotes/{quote}', [MerchantQuoteController::class, 'show'])
        ->middleware('permission:procurement.quotes.view');
    Route::post('/merchant/quotes/{quote}/respond', [MerchantQuoteController::class, 'respond'])
        ->middleware('permission:suppliers.quotes.manage');
    Route::post('/merchant/quotes/{quote}/accept', [MerchantQuoteController::class, 'accept'])
        ->middleware('permission:procurement.quotes.manage');
    Route::post('/merchant/quotes/{quote}/reject', [MerchantQuoteController::class, 'reject'])
        ->middleware('permission:procurement.quotes.manage');

    // ── Procurement list (manual entry / spreadsheet-style match) ───────
    Route::get('/merchant/procurement', [MerchantProcurementController::class, 'index'])
        ->middleware('permission:procurement.requests.view');
    Route::post('/merchant/procurement', [MerchantProcurementController::class, 'store'])
        ->middleware('permission:procurement.requests.manage');
    Route::get('/merchant/procurement/{request}', [MerchantProcurementController::class, 'show'])
        ->middleware('permission:procurement.requests.view');
    Route::get('/merchant/procurement/{request}/matches', [MerchantProcurementController::class, 'matches'])
        ->middleware('permission:procurement.requests.view');

    // ── Merchant profile / business account ─────────────────────────────
    Route::get('/merchant/profile', [MerchantProfileController::class, 'show'])
        ->middleware('permission:merchants.accounts.view');
    Route::post('/merchant/profile', [MerchantProfileController::class, 'store']);

    // ── Delivery (reuses the Delivery module; merchant-owned tracking) ─
    Route::get('/merchant/deliveries', [MerchantDeliveryController::class, 'index'])
        ->middleware('permission:delivery.deliveries.view');
    Route::get('/merchant/deliveries/{delivery}', [MerchantDeliveryController::class, 'show'])
        ->middleware('permission:delivery.deliveries.view');
});

// ── Admin merchant management (permission-controlled, audited) ─────────
Route::prefix('api/admin/merchant')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/profiles', [AdminMerchantController::class, 'index'])
        ->middleware('permission:merchants.accounts.view');
    Route::get('/profiles/{profile}', [AdminMerchantController::class, 'show'])
        ->middleware('permission:merchants.accounts.view');
    Route::put('/profiles/{profile}', [AdminMerchantController::class, 'update'])
        ->middleware('permission:merchants.accounts.manage');
    Route::post('/profiles/{profile}/verify', [AdminMerchantController::class, 'verify'])
        ->middleware('permission:merchants.accounts.manage');
    Route::post('/profiles/{profile}/suspend', [AdminMerchantController::class, 'suspend'])
        ->middleware('permission:merchants.accounts.manage');

    Route::get('/suppliers', [AdminSupplierController::class, 'index'])
        ->middleware('permission:suppliers.manage');
    Route::post('/suppliers', [AdminSupplierController::class, 'store'])
        ->middleware('permission:suppliers.manage');
    Route::put('/suppliers/{supplier}', [AdminSupplierController::class, 'update'])
        ->middleware('permission:suppliers.manage');
    Route::delete('/suppliers/{supplier}', [AdminSupplierController::class, 'destroy'])
        ->middleware('permission:suppliers.manage');

    Route::get('/quotes', [AdminQuoteController::class, 'index'])
        ->middleware('permission:procurement.quotes.view');
    Route::put('/quotes/{quote}', [AdminQuoteController::class, 'update'])
        ->middleware('permission:procurement.quotes.manage');

    Route::get('/orders', [AdminOrderController::class, 'index'])
        ->middleware('permission:merchants.orders.view');
    Route::put('/orders/{order}', [AdminOrderController::class, 'update'])
        ->middleware('permission:merchants.orders.manage');

    Route::get('/deliveries', [AdminDeliveryController::class, 'index'])
        ->middleware('permission:delivery.deliveries.view');
    Route::put('/deliveries/{delivery}/assign', [AdminDeliveryController::class, 'assign'])
        ->middleware('permission:delivery.deliveries.manage');
    Route::post('/deliveries/{delivery}/deliver', [AdminDeliveryController::class, 'deliver'])
        ->middleware('permission:delivery.deliveries.manage');
    Route::post('/deliveries/{delivery}/fail', [AdminDeliveryController::class, 'fail'])
        ->middleware('permission:delivery.deliveries.manage');
});
