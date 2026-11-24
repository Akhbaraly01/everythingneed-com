<?php

namespace Modules\Rides\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Rides\Entities\Driver;
use Modules\Rides\Entities\Ride;
use Modules\Rides\Entities\TransportEvent;

/**
 * The transportation booking lifecycle.
 *
 * Every status change goes through here so that three things always hold:
 *
 * 1. the transition is legal (the state machine below is the only source
 *    of truth about what may follow what);
 * 2. the change is recorded in the server-owned event trail;
 * 3. the row is locked while it changes, so two drivers accepting the same
 *    booking at the same time cannot both win.
 */
class TransportBookingService
{
    /**
     * Which statuses may follow which.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        Ride::STATUS_REQUESTED => [Ride::STATUS_QUOTED, Ride::STATUS_ACCEPTED, Ride::STATUS_CANCELLED],
        Ride::STATUS_QUOTED => [Ride::STATUS_ACCEPTED, Ride::STATUS_REQUESTED, Ride::STATUS_CANCELLED],
        // A driver may finish straight from "accepted" - the job may have
        // been a single short hop.
        Ride::STATUS_ACCEPTED => [Ride::STATUS_IN_PROGRESS, Ride::STATUS_COMPLETED, Ride::STATUS_CANCELLED],
        Ride::STATUS_IN_PROGRESS => [Ride::STATUS_COMPLETED, Ride::STATUS_CANCELLED],
        Ride::STATUS_COMPLETED => [],
        Ride::STATUS_CANCELLED => [],
    ];

    /**
     * Can a booking move from one status to another?
     */
    public static function canTransition(?string $from, string $to): bool
    {
        if ($from === null || $to === $from) {
            return false;
        }

        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /**
     * Apply a status change to a locked booking and write the audit event.
     *
     * @param  array<string, mixed>  $attributes  extra columns to write
     * @param  array<string, mixed>  $metadata  event metadata
     */
    public static function transition(
        Ride $ride,
        string $to,
        ?string $actorId,
        string $action,
        array $attributes = [],
        array $metadata = [],
    ): Ride {
        $from = $ride->status;

        if (! self::canTransition($from, $to)) {
            throw new \RuntimeException("Illegal transport booking transition from '{$from}' to '{$to}'.");
        }

        $ride->fill(array_merge($attributes, ['status' => $to]));
        $ride->save();

        self::recordEvent($ride, $actorId, $action, $from, $to, $metadata);

        return $ride;
    }

    /**
     * Write one audit row for a booking.
     */
    public static function recordEvent(
        Ride $ride,
        ?string $actorId,
        string $action,
        ?string $from = null,
        ?string $to = null,
        array $metadata = [],
    ): TransportEvent {
        return TransportEvent::create([
            'id' => (string) Str::uuid(),
            'ride_id' => $ride->id,
            'actor_id' => $actorId,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    /**
     * Find an existing booking for an idempotency key.
     *
     * The key is scoped to the requesting user so two different customers
     * can never collide on the same key.
     */
    public static function findByIdempotencyKey(string $userId, ?string $key): ?Ride
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        return Ride::where('user_id', $userId)
            ->where('idempotency_key', trim($key))
            ->first();
    }

    /**
     * Lock a booking row for update and return it.
     */
    public static function lockForUpdate(string $rideId): ?Ride
    {
        return Ride::where('id', $rideId)->lockForUpdate()->first();
    }

    /**
     * The driver profile of the signed-in user, if they have one.
     */
    public static function driverFor(string $userId): ?Driver
    {
        return Driver::where('user_id', $userId)->first();
    }

    /**
     * Book a booking's earnings onto the driver that served it.
     *
     * The driver totals are derived from the completed bookings, so they
     * can never drift away from the bookings themselves.
     */
    public static function creditDriver(Driver $driver, float $fare): void
    {
        $driver->increment('total_earnings', round($fare, 2));
        $driver->increment('completed_transports');
        $driver->increment('total_rides');
    }

    /**
     * Run a callback inside a transaction with the booking locked.
     *
     * @template T
     *
     * @param  callable(Ride): T  $callback
     * @return T
     */
    public static function withLockedBooking(string $rideId, callable $callback)
    {
        return DB::transaction(function () use ($rideId, $callback) {
            $ride = self::lockForUpdate($rideId);

            if (! $ride) {
                return null;
            }

            return $callback($ride);
        });
    }
}
