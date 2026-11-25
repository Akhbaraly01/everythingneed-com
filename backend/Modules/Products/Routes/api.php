<?php

use Illuminate\Support\Facades\Route;
use Modules\Products\Http\Controllers\ProductController;

Route::prefix('api')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    // The public home feed lives in routes/api.php (HomePageController@feed).
    // It is intentionally not declared here: the first paint and every
    // continuation page must share one implementation and one contract.
    // Ranked recommendations for a product (declared before /products/{id}
    // so "related" never resolves as a product id).
    Route::get('/products/{id}/related', [ProductController::class, 'related']);
    Route::get('/products/comparison', [ProductController::class, 'comparison'])
        ->middleware('auth:sanctum');
    Route::get('/products/{id}', [ProductController::class, 'show']);

    // G2 + G3: fire-and-forget product view tracking (no auth required —
    // guests are tracked by session fingerprint).
    Route::post('/products/{id}/view', [ProductController::class, 'recordView']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/products', [ProductController::class, 'store']);
        Route::post('/vendor/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::put('/vendor/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    });
});