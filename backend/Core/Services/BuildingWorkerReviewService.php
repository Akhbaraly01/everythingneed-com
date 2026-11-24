<?php

namespace Core\Services;

use Core\Services\Contracts\BuildingWorkerReviewInterface;
use Illuminate\Support\Facades\DB;

class BuildingWorkerReviewService implements BuildingWorkerReviewInterface
{
    public function findBooking(string $bookingId): ?array
    {
        $booking = DB::table('building_service_bookings')
            ->where('id', $bookingId)
            ->whereNull('deleted_at')
            ->first(['id', 'user_id', 'worker_id', 'status']);

        return $booking ? (array) $booking : null;
    }

    public function syncWorkerRating(string $workerId): void
    {
        $rating = DB::table('reviews')
            ->where('reviewable_type', 'worker')
            ->where('reviewable_id', $workerId)
            ->where('status', 'approved')
            ->whereNull('deleted_at')
            ->avg('rating');

        DB::table('service_workers')
            ->where('id', $workerId)
            ->update(['rating' => $rating !== null ? round((float) $rating, 1) : null]);
    }
}
