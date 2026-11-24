<?php

use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAccountActive;
use Modules\Rides\Http\Controllers\DriverController;
use Modules\Rides\Http\Controllers\DriverEarningsController;
use Modules\Rides\Http\Controllers\RideController;
use Modules\Rides\Http\Controllers\FlightController;
use Modules\Rides\Http\Controllers\TransportAdminController;
use Modules\Rides\Http\Controllers\TransportBookingController;
use Modules\Rides\Http\Controllers\FlightSearchController;
use Modules\Rides\Http\Controllers\FlightOrderController;
use Modules\Rides\Http\Controllers\FlightAdminController;

// ── Flight Services (modern retailing API) ───────────────────────────────
// Registered under its own prefix so the legacy /api/flights endpoints used
// by the original booking flow and FlightBookingTest remain untouched.
Route::prefix('api/flight-services')->group(function () {
    // Reference data + discovery
    Route::get('/reference-data', [FlightSearchController::class, 'referenceData']);
    Route::get('/airports', [FlightSearchController::class, 'airports']);
    Route::get('/airlines', [FlightSearchController::class, 'airlines']);
    Route::get('/search', [FlightSearchController::class, 'search']);
    Route::get('/fare-calendar', [FlightSearchController::class, 'fareCalendar']);
    Route::get('/insights', [FlightSearchController::class, 'insights']);
    Route::get('/flight-status', [FlightSearchController::class, 'flightStatus']);
    Route::get('/flights/{id}', [FlightSearchController::class, 'detail']);
    Route::get('/flights/{id}/seat-map', [FlightSearchController::class, 'seatMap']);
    // PNR + email lookup for guests who booked without an account. This is
    // intentionally public (industry-standard "Manage Booking"), but it must
    // be throttled: an unbounded PNR/email oracle is an enumeration risk.
    Route::post('/manage/lookup', [FlightOrderController::class, 'lookup'])
        ->middleware('throttle:10,1');
});

Route::prefix('api/flight-services')->middleware('auth:sanctum')->group(function () {
    // Orders / PNR lifecycle
    Route::get('/orders', [FlightOrderController::class, 'index']);
    Route::post('/orders', [FlightOrderController::class, 'store']);
    Route::get('/orders/{pnr}', [FlightOrderController::class, 'show']);
    Route::post('/orders/{pnr}/confirm', [FlightOrderController::class, 'confirm']);
    Route::post('/orders/{pnr}/cancel', [FlightOrderController::class, 'cancel']);
    Route::post('/orders/{pnr}/seats', [FlightOrderController::class, 'selectSeats']);
    Route::post('/orders/{pnr}/ancillaries', [FlightOrderController::class, 'addAncillaries']);
    Route::post('/orders/{pnr}/change', [FlightOrderController::class, 'changeSegment']);
    Route::post('/orders/{pnr}/check-in', [FlightOrderController::class, 'checkIn']);
    Route::get('/orders/{pnr}/boarding-passes', [FlightOrderController::class, 'boardingPasses']);

    // Price alerts
    Route::get('/price-alerts', [FlightOrderController::class, 'alerts']);
    Route::post('/price-alerts', [FlightOrderController::class, 'storeAlert']);
    Route::put('/price-alerts/{id}', [FlightOrderController::class, 'updateAlert']);
    Route::delete('/price-alerts/{id}', [FlightOrderController::class, 'destroyAlert']);

    // Sold-out waitlist
    Route::get('/waitlists', [FlightOrderController::class, 'waitlists']);
    Route::post('/waitlists', [FlightOrderController::class, 'storeWaitlist']);
    Route::delete('/waitlists/{id}', [FlightOrderController::class, 'destroyWaitlist']);

    // Loyalty
    Route::get('/loyalty', [FlightOrderController::class, 'loyalty']);
});

// N-38 fare estimate: registered BEFORE the auth group so GET /rides/{id}
// (same verb+prefix) cannot swallow it as a ride identifier.
Route::get('/api/rides/estimate', [RideController::class, 'estimate']);

// The transport verticals a customer may book. Public so the booking page
// can show the lanes and their real listing counts before signing in.
Route::get('/api/transport/verticals', [TransportBookingController::class, 'verticals']);
Route::post('/api/transport/quote', [TransportBookingController::class, 'quote']);

Route::prefix('api')->middleware('auth:sanctum')->group(function () {
    Route::post('/rides/request', [RideController::class, 'requestRide']);
    // Compat aliases for deep pages
    Route::post('/rides', [RideController::class, 'requestRide']);
    Route::get('/rides/available', [RideController::class, 'available']);
    Route::get('/rides', [RideController::class, 'myRides']);
    Route::post('/transport/requests', [RideController::class, 'requestRide']);
    Route::post('/rides/{id}/accept', [RideController::class, 'acceptRide']);
    Route::post('/rides/{id}/complete', [RideController::class, 'completeRide']);
    Route::post('/rides/{id}/cancel', [RideController::class, 'cancelRide']);

    // ── Transportation vertical bookings ─────────────────────────────────
    // Scheduled, cargo and freight transport: quote, accept, track. The
    // routes are registered before /rides/{id} so a booking id can never
    // be mistaken for a ride id (and the other way round).
    Route::get('/transport/bookings', [TransportBookingController::class, 'index']);
    Route::post('/transport/bookings', [TransportBookingController::class, 'store']);
    Route::get('/transport/bookings/{id}', [TransportBookingController::class, 'show']);
    Route::get('/transport/bookings/{id}/quotes', [TransportBookingController::class, 'quotes']);
    Route::post('/transport/bookings/{id}/quote', [TransportBookingController::class, 'sendQuote']);
    Route::post('/transport/bookings/{id}/quote/accept', [TransportBookingController::class, 'acceptQuote']);
    Route::post('/transport/bookings/{id}/quote/decline', [TransportBookingController::class, 'declineQuote']);
    Route::post('/transport/bookings/{id}/start', [TransportBookingController::class, 'start']);
    Route::post('/transport/bookings/{id}/complete', [TransportBookingController::class, 'complete']);
    Route::post('/transport/bookings/{id}/cancel', [TransportBookingController::class, 'cancel']);

    // Driver self-service: profile, fleet, availability.
    Route::post('/drivers', [DriverController::class, 'register']);
    Route::get('/drivers/me', [DriverController::class, 'me']);
    Route::put('/drivers/me', [DriverController::class, 'updateProfile']);
    Route::put('/drivers/me/availability', [DriverController::class, 'setAvailability']);
    Route::get('/drivers/me/vehicles', [DriverController::class, 'vehicles']);
    Route::post('/drivers/me/vehicles', [DriverController::class, 'storeVehicle']);
    Route::put('/drivers/me/vehicles/{id}', [DriverController::class, 'updateVehicle']);
    Route::delete('/drivers/me/vehicles/{id}', [DriverController::class, 'destroyVehicle']);
    // N-39 driver earnings view + driver-scoped ride history
    Route::get('/drivers/earnings', [DriverEarningsController::class, 'earnings']);
    // Open-request feed: unassigned, immediately-actionable ride requests that
    // any online driver can browse and accept (RIDE-002). Placed before
    // /drivers/rides so it can never be shadowed by a future {id} segment.
    Route::get('/drivers/rides/open', [DriverEarningsController::class, 'openRequests']);
    Route::get('/drivers/rides', [DriverEarningsController::class, 'rides']);
    Route::get('/drivers/transport/open', [DriverEarningsController::class, 'openTransportRequests']);
    Route::get('/drivers/transport', [DriverEarningsController::class, 'transportBookings']);
    Route::get('/my-rides', [RideController::class, 'myRides']);
    Route::get('/rides/{id}', [RideController::class, 'show']);

    // Flight booking (auth)
    Route::post('/flights/{id}/book', [FlightController::class, 'book']);
});

// Public flight search
Route::prefix('api')->group(function () {
    Route::get('/flights', [FlightController::class, 'search']);
    Route::get('/flights/{id}', [FlightController::class, 'show']);
});

// Admin console (all rides/flights incl. inactive)
Route::prefix('api/admin/transport')->middleware(['auth:sanctum', EnsureAccountActive::class])->group(function () {
    Route::get('/rides', [RideController::class, 'adminIndex'])
        ->middleware('permission:rides.overview.view');
    Route::get('/flights', [FlightController::class, 'adminIndex'])
        ->middleware('permission:rides.overview.view');
    Route::put('/flights/{id}', [FlightController::class, 'adminUpdate'])
        ->middleware('permission:rides.flights.manage');
    // The fleet moderation console: approve drivers and vehicles, and read
    // the transport counters.
    Route::get('/drivers', [TransportAdminController::class, 'drivers'])
        ->middleware('permission:rides.overview.view');
    Route::put('/drivers/{id}/verification', [TransportAdminController::class, 'updateDriverVerification'])
        ->middleware('permission:rides.flights.manage');
    Route::put('/vehicles/{id}', [TransportAdminController::class, 'updateVehicle'])
        ->middleware('permission:rides.flights.manage');
    Route::get('/stats', [TransportAdminController::class, 'stats'])
        ->middleware('permission:rides.overview.view');

    // ── Flight Services operations console ───────────────────────────────
    // Uses the existing rides.* permission tokens so no RBAC reseed is
    // required and the existing admin console keeps working.
    Route::prefix('flight-services')->group(function () {
        Route::get('/overview', [FlightAdminController::class, 'overview'])
            ->middleware('permission:rides.overview.view');
        Route::get('/orders', [FlightAdminController::class, 'orders'])
            ->middleware('permission:rides.overview.view');
        Route::get('/refunds', [FlightAdminController::class, 'refunds'])
            ->middleware('permission:rides.overview.view');
        Route::get('/waitlists', [FlightAdminController::class, 'waitlists'])
            ->middleware('permission:rides.overview.view');

        Route::get('/flights', [FlightAdminController::class, 'flights'])
            ->middleware('permission:rides.overview.view');
        Route::post('/flights', [FlightAdminController::class, 'storeFlight'])
            ->middleware('permission:rides.flights.manage');
        Route::put('/flights/{id}', [FlightAdminController::class, 'updateFlight'])
            ->middleware('permission:rides.flights.manage');
        Route::delete('/flights/{id}', [FlightAdminController::class, 'destroyFlight'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/flights/{id}/fares', [FlightAdminController::class, 'storeFare'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/flights/{id}/seats/generate', [FlightAdminController::class, 'generateSeats'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/flights/{id}/status', [FlightAdminController::class, 'updateStatus'])
            ->middleware('permission:rides.flights.manage');
        Route::put('/fares/{id}', [FlightAdminController::class, 'updateFare'])
            ->middleware('permission:rides.flights.manage');
        Route::delete('/fares/{id}', [FlightAdminController::class, 'destroyFare'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/airports', [FlightAdminController::class, 'storeAirport'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/airlines', [FlightAdminController::class, 'storeAirline'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/ancillaries', [FlightAdminController::class, 'storeAncillary'])
            ->middleware('permission:rides.flights.manage');
        Route::put('/refunds/{id}', [FlightAdminController::class, 'updateRefund'])
            ->middleware('permission:rides.flights.manage');
        Route::put('/waitlists/{id}', [FlightAdminController::class, 'updateWaitlist'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/price-history/rebuild', [FlightAdminController::class, 'rebuildPriceHistory'])
            ->middleware('permission:rides.flights.manage');
        Route::post('/price-alerts/evaluate', [FlightOrderController::class, 'evaluateAlerts'])
            ->middleware('permission:rides.overview.view');
    });
});
