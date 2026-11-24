<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAccountActive;
use Modules\Vehicles\Http\Controllers\VehicleController;
use Modules\Vehicles\Http\Controllers\VehicleEnquiryController;
use Modules\Vehicles\Http\Controllers\VehicleInspectionController;
use Modules\Vehicles\Http\Controllers\VehicleRepairController;
use Modules\Vehicles\Http\Controllers\VehicleSparePartController;

Route::prefix('api')->group(function () {
    // Public vehicle catalogue
    Route::get('/vehicles', [VehicleController::class, 'index']);
    Route::get('/vehicles/{id}', [VehicleController::class, 'show']);

    // Public vehicle types taxonomy
    Route::get('/vehicle-types', [VehicleController::class, 'vehicleTypes']);

    // Public spare parts catalogue
    Route::get('/vehicle-spare-parts', [VehicleSparePartController::class, 'index']);
    Route::get('/vehicle-spare-parts/{id}', [VehicleSparePartController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        // Customer vehicle listings
        Route::post('/vehicles', [VehicleController::class, 'store'])
            ->middleware('permission:vehicles.listings.create');
        Route::put('/vehicles/{id}', [VehicleController::class, 'update'])
            ->middleware('permission:vehicles.listings.update');
        Route::delete('/vehicles/{id}', [VehicleController::class, 'destroy'])
            ->middleware('permission:vehicles.listings.delete');

        // Spare parts vendor management
        Route::post('/vehicle-spare-parts', [VehicleSparePartController::class, 'store'])
            ->middleware('permission:vehicles.listings.create');
        Route::put('/vehicle-spare-parts/{id}', [VehicleSparePartController::class, 'update'])
            ->middleware('permission:vehicles.listings.update');
        Route::delete('/vehicle-spare-parts/{id}', [VehicleSparePartController::class, 'destroy'])
            ->middleware('permission:vehicles.listings.delete');

        // Enquiries
        Route::post('/vehicle-enquiries', [VehicleEnquiryController::class, 'store'])
            ->middleware('permission:vehicles.enquiries.create');
        Route::get('/vehicle-enquiries', [VehicleEnquiryController::class, 'index'])
            ->middleware('permission:vehicles.enquiries.view');
        Route::put('/vehicle-enquiries/{id}', [VehicleEnquiryController::class, 'update'])
            ->middleware('permission:vehicles.enquiries.manage');
        Route::delete('/vehicle-enquiries/{id}', [VehicleEnquiryController::class, 'destroy'])
            ->middleware('permission:vehicles.enquiries.delete');

        // Inspections
        Route::post('/vehicle-inspections', [VehicleInspectionController::class, 'store'])
            ->middleware('permission:vehicles.inspections.create');
        Route::get('/vehicle-inspections', [VehicleInspectionController::class, 'index'])
            ->middleware('permission:vehicles.inspections.view');
        Route::put('/vehicle-inspections/{id}', [VehicleInspectionController::class, 'update'])
            ->middleware('permission:vehicles.inspections.manage');
        Route::delete('/vehicle-inspections/{id}', [VehicleInspectionController::class, 'destroy'])
            ->middleware('permission:vehicles.inspections.delete');

        // Repairs
        Route::post('/vehicle-repairs', [VehicleRepairController::class, 'store'])
            ->middleware('permission:vehicles.repairs.create');
        Route::get('/vehicle-repairs', [VehicleRepairController::class, 'index'])
            ->middleware('permission:vehicles.repairs.view');
        Route::get('/vehicle-repairs/{id}', [VehicleRepairController::class, 'show'])
            ->middleware('permission:vehicles.repairs.view');
        Route::put('/vehicle-repairs/{id}', [VehicleRepairController::class, 'update'])
            ->middleware('permission:vehicles.repairs.manage');
        Route::post('/vehicle-repairs/{id}/quote', [VehicleRepairController::class, 'submitQuote'])
            ->middleware('permission:vehicles.repairs.manage');
        Route::post('/vehicle-repairs/{id}/accept-quote', [VehicleRepairController::class, 'acceptQuote'])
            ->middleware('permission:vehicles.repairs.create');
        Route::delete('/vehicle-repairs/{id}', [VehicleRepairController::class, 'destroy'])
            ->middleware('permission:vehicles.repairs.delete');
    });

    // Admin console
    Route::middleware(['auth:sanctum', EnsureAccountActive::class])->group(function () {
        Route::get('/admin/vehicles', [VehicleController::class, 'adminIndex'])
            ->middleware('permission:vehicles.admin.view');
        Route::put('/admin/vehicles/{id}/approve', [VehicleController::class, 'approve'])
            ->middleware('permission:vehicles.admin.approve');
        Route::put('/admin/vehicles/{id}/reject', [VehicleController::class, 'reject'])
            ->middleware('permission:vehicles.admin.approve');
        Route::post('/admin/vehicle-repairs/{id}/assign', [VehicleRepairController::class, 'assignProvider'])
            ->middleware('permission:vehicles.admin.approve');

        // Admin spare parts
        Route::get('/admin/vehicle-spare-parts', [VehicleSparePartController::class, 'adminIndex'])
            ->middleware('permission:vehicles.admin.view');
        Route::put('/admin/vehicle-spare-parts/{id}/approve', [VehicleSparePartController::class, 'approve'])
            ->middleware('permission:vehicles.admin.approve');
        Route::put('/admin/vehicle-spare-parts/{id}/reject', [VehicleSparePartController::class, 'reject'])
            ->middleware('permission:vehicles.admin.approve');
    });
});
