<?php

namespace Modules\BuildingServices\Routes;

use Illuminate\Support\Facades\Route;
use Modules\BuildingServices\Http\Controllers\BuildingServiceController;

/*
 * Specific paths must be declared before the public `{id}` catch-all,
 * otherwise `/my-bookings`, `/bookings` and `/worker/jobs` are interpreted
 * as booking ids and return 404.
 */
Route::prefix('api')->group(function () {
    Route::get('/building-services', [BuildingServiceController::class, 'index']);
    Route::get('/building-services/workers', [BuildingServiceController::class, 'workers']);
    Route::get('/building-services/workers/{id}', [BuildingServiceController::class, 'worker']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/building-services/workers/register', [BuildingServiceController::class, 'registerWorker']);
        Route::get('/building-services/admin/stats', [BuildingServiceController::class, 'adminStats']);
        Route::get('/building-services/admin/workers', [BuildingServiceController::class, 'adminWorkers']);
        Route::post('/building-services/admin/workers/{id}/verification', [BuildingServiceController::class, 'verifyWorker']);

        Route::get('/building-services/my-bookings', [BuildingServiceController::class, 'myBookings']);
        Route::get('/building-services/worker/jobs', [BuildingServiceController::class, 'myJobs']);
        Route::get('/building-services/worker/profile', [BuildingServiceController::class, 'workerProfile']);
        Route::patch('/building-services/worker/availability', [BuildingServiceController::class, 'updateAvailability']);
        Route::post('/building-services/worker/document', [BuildingServiceController::class, 'uploadVerificationDocument']);
        Route::get('/building-services/bookings', [BuildingServiceController::class, 'bookings']);

        // Canonical create endpoint. `/bookings` is the legacy alias kept for
        // deployed clients and the existing booking form.
        Route::post('/building-services/book', [BuildingServiceController::class, 'store']);
        Route::post('/building-services/bookings', [BuildingServiceController::class, 'store']);

        Route::get('/building-services/bookings/{id}', [BuildingServiceController::class, 'booking']);
        Route::post('/building-services/bookings/{id}/assign', [BuildingServiceController::class, 'assignWorker']);
        Route::post('/building-services/bookings/{id}/transition', [BuildingServiceController::class, 'transition']);
        Route::post('/building-services/bookings/{id}/accept', [BuildingServiceController::class, 'acceptCompletion']);

        // Equipment rental catalogue and reservations.
        Route::get('/building-services/equipment', [BuildingServiceController::class, 'equipmentIndex']);
        Route::get('/building-services/equipment/{id}', [BuildingServiceController::class, 'equipmentShow']);
        Route::post('/building-services/equipment/rent', [BuildingServiceController::class, 'rentEquipment']);
        Route::get('/building-services/my-rentals', [BuildingServiceController::class, 'myRentals']);
        Route::post('/building-services/rentals/{id}/transition', [BuildingServiceController::class, 'rentalTransition']);

        // Admin equipment moderation.
        Route::get('/building-services/admin/equipment', [BuildingServiceController::class, 'adminEquipment']);
        Route::post('/building-services/admin/equipment/{id}/transition', [BuildingServiceController::class, 'adminEquipmentTransition']);
    });

    Route::get('/building-services/{id}', [BuildingServiceController::class, 'show'])
        ->middleware('auth:sanctum');
});
