<?php

namespace Core\Services\Contracts;

interface BuildingWorkerReviewInterface
{
    /**
     * @return array{id: string, user_id: string, worker_id: ?string, status: string}|null
     */
    public function findBooking(string $bookingId): ?array;

    public function syncWorkerRating(string $workerId): void;
}
