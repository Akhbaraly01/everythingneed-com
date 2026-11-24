<?php

namespace Modules\Healthcare\Services;

use Carbon\CarbonImmutable;
use Core\Exceptions\ConflictException;
use Core\Exceptions\ValidationException;
use Illuminate\Support\Collection;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\DoctorAvailabilityException;
use Modules\Healthcare\Entities\DoctorAvailabilityRule;
use Modules\Healthcare\Entities\HealthTicket;

/**
 * Authoritative provider availability engine.
 *
 * Availability is never inferred from a request. Slots are generated from
 * published recurring rules plus date-specific exceptions, and existing
 * appointments are subtracted before a slot is offered.
 */
class ProviderAvailabilityService
{
    public const MAX_RANGE_DAYS = 62;
    public const DEFAULT_HORIZON_DAYS = 14;

    public function defaultTimezone(): string
    {
        return (string) config('services.healthcare.timezone', config('app.timezone', 'UTC'));
    }

    /**
     * @return Collection<int, DoctorAvailabilityRule>
     */
    public function rules(Doctor $doctor): Collection
    {
        return $doctor->availabilityRules()
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return Collection<int, DoctorAvailabilityException>
     */
    public function exceptions(Doctor $doctor): Collection
    {
        return $doctor->availabilityExceptions()
            ->where('is_active', true)
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();
    }

    public function timezone(Doctor $doctor): string
    {
        $timezones = $this->rules($doctor)->pluck('timezone')->filter()->unique();

        return $timezones->count() === 1 ? (string) $timezones->first() : $this->defaultTimezone();
    }

    /**
     * Generate the public availability calendar.
     *
     * @return array{
     *     doctor_id: string,
     *     timezone: string,
     *     from: string,
     *     to: string,
     *     days: list<array<string, mixed>>,
     *     next_available_date: string|null
     * }
     */
    public function calendar(Doctor $doctor, ?string $from = null, ?string $to = null, ?string $consultationType = null): array
    {
        [$fromDate, $toDate] = $this->resolveRange($from, $to);
        $type = $this->normalizeConsultationType($consultationType);
        $timezone = $this->timezone($doctor);

        $days = [];
        $cursor = CarbonImmutable::createFromFormat('!Y-m-d', $fromDate, $timezone);
        $last = CarbonImmutable::createFromFormat('!Y-m-d', $toDate, $timezone);

        while ($cursor->lessThanOrEqualTo($last)) {
            $date = $cursor->format('Y-m-d');
            $slots = $this->slotsForDate($doctor, $date, $type);
            $days[] = [
                'date' => $date,
                'weekday' => $cursor->dayOfWeek,
                'is_available' => collect($slots)->contains(fn (array $slot) => $slot['available']),
                'slots' => $slots,
            ];
            $cursor = $cursor->addDay();
        }

        return [
            'doctor_id' => $doctor->id,
            'timezone' => $timezone,
            'from' => $fromDate,
            'to' => $toDate,
            'days' => $days,
            'next_available_date' => $this->nextAvailableDate($doctor, $toDate, $type),
        ];
    }

    /**
     * Slots for one local date, including booked/past states without ever
     * exposing another patient's identity.
     *
     * @return list<array<string, mixed>>
     */
    public function slotsForDate(Doctor $doctor, string $date, ?string $consultationType = null): array
    {
        $type = $this->normalizeConsultationType($consultationType);
        $date = $this->assertDate($date);

        if (!$doctor->is_available) {
            return [];
        }

        $rules = $this->rules($doctor);
        if ($rules->isEmpty()) {
            return [];
        }

        $exceptions = $this->exceptions($doctor)->filter(
            fn (DoctorAvailabilityException $exception) => $exception->date?->format('Y-m-d') === $date
        );

        // A whole-day "unavailable" exception closes the date completely.
        $dayClosed = $exceptions->contains(
            fn (DoctorAvailabilityException $exception) => $exception->type === DoctorAvailabilityException::TYPE_UNAVAILABLE
                && !$exception->start_time
                && !$exception->end_time
        );

        if ($dayClosed) {
            return [];
        }

        $periods = [];

        foreach ($rules as $rule) {
            $period = $this->periodFromRule($rule, $date, $type);
            if ($period !== null) {
                $periods[] = $period;
            }
        }

        foreach ($exceptions as $exception) {
            if ($exception->type !== DoctorAvailabilityException::TYPE_EXTRA_SESSION
                || !$exception->start_time
                || !$exception->end_time) {
                continue;
            }

            $period = $this->periodFromException($exception, $date, $type);
            if ($period !== null) {
                $periods[] = $period;
            }
        }

        $blocked = $exceptions
            ->filter(fn (DoctorAvailabilityException $exception) => $exception->type === DoctorAvailabilityException::TYPE_UNAVAILABLE
                && $exception->start_time
                && $exception->end_time)
            ->map(fn (DoctorAvailabilityException $exception) => [
                'start' => $this->normalizeTime((string) $exception->start_time),
                'end' => $this->normalizeTime((string) $exception->end_time),
            ])
            ->filter(fn (array $window) => $window['start'] !== null && $window['end'] !== null)
            ->values()
            ->all();

        $slots = [];

        foreach ($periods as $period) {
            foreach ($this->generatePeriodSlots($period, $date) as $slot) {
                if ($this->overlapsBlockedWindow($slot, $blocked)) {
                    continue;
                }

                // De-duplicate the same start/type from overlapping rules;
                // keep the larger capacity (never double-count it).
                $key = $slot['time'].'|'.$slot['consultation_type'];
                if (isset($slots[$key])) {
                    $slots[$key]['capacity'] = max($slots[$key]['capacity'], $slot['capacity']);
                    continue;
                }

                $slots[$key] = $slot;
            }
        }

        usort($slots, fn (array $a, array $b) => strcmp($a['time'], $b['time']) ?: strcmp($a['consultation_type'], $b['consultation_type']));

        $bookings = HealthTicket::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->get(['appointment_time', 'appointment_end_time', 'appointment_timezone', 'appointment_start_at', 'appointment_end_at']);

        $now = CarbonImmutable::now('UTC');

        foreach ($slots as &$slot) {
            $slotStart = CarbonImmutable::parse($slot['start_at']);
            $slotEnd = CarbonImmutable::parse($slot['end_at']);

            $booked = 0;
            foreach ($bookings as $booking) {
                $bookingStart = $this->bookingStart($booking, $date, $slot['timezone']);
                if ($bookingStart === null) {
                    continue;
                }

                $bookingEnd = $this->bookingEnd($booking, $bookingStart);
                if ($bookingStart->lessThan($slotEnd) && $bookingEnd->greaterThan($slotStart)) {
                    $booked++;
                }
            }

            $slot['booked'] = $booked;
            $slot['remaining'] = max(0, $slot['capacity'] - $booked);

            if ($slotStart->lessThanOrEqualTo($now)) {
                $slot['status'] = 'past';
                $slot['available'] = false;
            } elseif ($slot['remaining'] <= 0) {
                $slot['status'] = 'booked';
                $slot['available'] = false;
            } else {
                $slot['status'] = 'available';
                $slot['available'] = true;
            }
        }
        unset($slot);

        return array_values($slots);
    }

    /**
     * Revalidate a requested slot inside the booking transaction.
     *
     * @return array<string, mixed>
     */
    public function validateSlot(Doctor $doctor, string $date, string $time, ?string $consultationType = null): array
    {
        $time = $this->normalizeTime($time);
        if ($time === null) {
            throw new ValidationException('Please choose a valid appointment time.');
        }

        $type = $this->normalizeConsultationType($consultationType);
        $slots = $this->slotsForDate($doctor, $date, $type);
        $match = collect($slots)->first(
            fn (array $slot) => $slot['time'] === $time
                && ($type === null
                    || $slot['consultation_type'] === $type
                    || $slot['consultation_type'] === 'all')
        );

        if ($match === null) {
            throw new ValidationException(
                'The selected time is outside this professional\'s published availability. Please choose an available slot.'
            );
        }

        if ($match['status'] === 'booked') {
            throw new ConflictException(
                'Sorry, this appointment time has just been booked. Please select another available time.'
            );
        }

        if ($match['status'] === 'past') {
            throw new ValidationException('The selected appointment time has already passed. Please choose another slot.');
        }

        return $match;
    }

    public function nextAvailableDate(Doctor $doctor, string $afterDate, ?string $consultationType = null, int $horizonDays = 60): ?string
    {
        $type = $this->normalizeConsultationType($consultationType);
        $start = CarbonImmutable::createFromFormat('!Y-m-d', $afterDate, $this->defaultTimezone())->addDay();

        for ($i = 0; $i < $horizonDays; $i++) {
            $date = $start->addDays($i)->format('Y-m-d');
            $hasSlot = collect($this->slotsForDate($doctor, $date, $type))
                ->contains(fn (array $slot) => $slot['available']);

            if ($hasSlot) {
                return $date;
            }
        }

        return null;
    }

    /**
     * Replace a provider's published schedule atomically.
     *
     * @param  list<array<string, mixed>>  $slots
     * @param  list<array<string, mixed>>  $exceptions
     */
    public function replaceSchedule(Doctor $doctor, array $slots, array $exceptions = []): void
    {
        $defaultTimezone = $this->defaultTimezone();

        \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $slots, $exceptions, $defaultTimezone) {
            $doctor->availabilityRules()->delete();
            $doctor->availabilityExceptions()->delete();

            foreach ($slots as $slot) {
                DoctorAvailabilityRule::create([
                    'doctor_id' => $doctor->id,
                    'day_of_week' => (int) $slot['day_of_week'],
                    'start_time' => $this->normalizeTime((string) $slot['start_time']).':00',
                    'end_time' => $this->normalizeTime((string) $slot['end_time']).':00',
                    'break_start' => !empty($slot['break_start']) ? $this->normalizeTime((string) $slot['break_start']).':00' : null,
                    'break_end' => !empty($slot['break_end']) ? $this->normalizeTime((string) $slot['break_end']).':00' : null,
                    'slot_duration_minutes' => (int) ($slot['slot_duration_minutes'] ?? 30),
                    'buffer_minutes' => (int) ($slot['buffer_minutes'] ?? 0),
                    'capacity' => (int) ($slot['capacity'] ?? 1),
                    'consultation_type' => (string) ($slot['consultation_type'] ?? 'in_person'),
                    'timezone' => (string) ($slot['timezone'] ?? $defaultTimezone),
                    'effective_from' => $slot['effective_from'] ?? null,
                    'effective_until' => $slot['effective_until'] ?? null,
                    'is_active' => (bool) ($slot['is_active'] ?? true),
                    'label' => $slot['label'] ?? null,
                ]);
            }

            foreach ($exceptions as $exception) {
                DoctorAvailabilityException::create([
                    'doctor_id' => $doctor->id,
                    'date' => $exception['date'],
                    'start_time' => !empty($exception['start_time']) ? $this->normalizeTime((string) $exception['start_time']).':00' : null,
                    'end_time' => !empty($exception['end_time']) ? $this->normalizeTime((string) $exception['end_time']).':00' : null,
                    'type' => (string) ($exception['type'] ?? DoctorAvailabilityException::TYPE_UNAVAILABLE),
                    'slot_duration_minutes' => isset($exception['slot_duration_minutes']) ? (int) $exception['slot_duration_minutes'] : null,
                    'buffer_minutes' => isset($exception['buffer_minutes']) ? (int) $exception['buffer_minutes'] : null,
                    'capacity' => isset($exception['capacity']) ? (int) $exception['capacity'] : null,
                    'consultation_type' => $exception['consultation_type'] ?? null,
                    'timezone' => $exception['timezone'] ?? null,
                    'reason' => $exception['reason'] ?? null,
                    'is_active' => (bool) ($exception['is_active'] ?? true),
                ]);
            }
        });
    }

    /**
     * @return array{start: string, end: string, break_start: ?string, break_end: ?string, duration: int, buffer: int, capacity: int, timezone: string, consultation_type: string, source: string}
     */
    private function periodFromRule(DoctorAvailabilityRule $rule, string $date, ?string $requestedType): ?array
    {
        $timezone = $rule->timezone ?: $this->defaultTimezone();
        $localDate = CarbonImmutable::createFromFormat('!Y-m-d', $date, $timezone);

        if ((int) $rule->day_of_week !== $localDate->dayOfWeek) {
            return null;
        }

        if ($rule->effective_from && $date < $rule->effective_from->format('Y-m-d')) {
            return null;
        }

        if ($rule->effective_until && $date > $rule->effective_until->format('Y-m-d')) {
            return null;
        }

        $ruleType = $this->normalizeConsultationType($rule->consultation_type) ?? 'in_person';
        if ($requestedType !== null && $ruleType !== 'all' && $ruleType !== $requestedType) {
            return null;
        }

        $start = $this->normalizeTime((string) $rule->start_time);
        $end = $this->normalizeTime((string) $rule->end_time);
        if ($start === null || $end === null || $start >= $end) {
            return null;
        }

        return [
            'start' => $start,
            'end' => $end,
            'break_start' => $rule->break_start ? $this->normalizeTime((string) $rule->break_start) : null,
            'break_end' => $rule->break_end ? $this->normalizeTime((string) $rule->break_end) : null,
            'duration' => max(5, (int) $rule->slot_duration_minutes),
            'buffer' => max(0, (int) $rule->buffer_minutes),
            'capacity' => max(1, (int) $rule->capacity),
            'timezone' => $timezone,
            'consultation_type' => $requestedType ?? $ruleType,
            'source' => 'rule',
        ];
    }

    private function periodFromException(DoctorAvailabilityException $exception, string $date, ?string $requestedType): ?array
    {
        $timezone = $exception->timezone ?: $this->defaultTimezone();
        $start = $this->normalizeTime((string) $exception->start_time);
        $end = $this->normalizeTime((string) $exception->end_time);
        if ($start === null || $end === null || $start >= $end) {
            return null;
        }

        $exceptionType = $this->normalizeConsultationType($exception->consultation_type);
        $type = $exceptionType ?? $requestedType ?? 'in_person';
        if ($requestedType !== null && $exceptionType !== null && $exceptionType !== 'all' && $exceptionType !== $requestedType) {
            return null;
        }

        return [
            'start' => $start,
            'end' => $end,
            'break_start' => null,
            'break_end' => null,
            'duration' => max(5, (int) ($exception->slot_duration_minutes ?? 30)),
            'buffer' => max(0, (int) ($exception->buffer_minutes ?? 0)),
            'capacity' => max(1, (int) ($exception->capacity ?? 1)),
            'timezone' => $timezone,
            'consultation_type' => $type,
            'source' => 'exception',
        ];
    }

    /**
     * @param  array<string, mixed>  $period
     * @return list<array<string, mixed>>
     */
    private function generatePeriodSlots(array $period, string $date): array
    {
        $tz = new \DateTimeZone($period['timezone']);
        $startMinutes = $this->minutes($period['start']);
        $endMinutes = $this->minutes($period['end']);
        $breakStartMinutes = $period['break_start'] ? $this->minutes($period['break_start']) : null;
        $breakEndMinutes = $period['break_end'] ? $this->minutes($period['break_end']) : null;

        if ($startMinutes === null || $endMinutes === null || $startMinutes >= $endMinutes) {
            return [];
        }

        $slots = [];
        $cursor = $startMinutes;
        $guard = 0;

        while ($cursor + $period['duration'] <= $endMinutes && $guard < 500) {
            $guard++;
            $startTime = $this->timeFromMinutes($cursor);
            $endTime = $this->timeFromMinutes($cursor + $period['duration']);

            $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$startTime, $tz);
            $slotEnd = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$endTime, $tz);

            // DST spring-forward can make a wall-clock time non-existent;
            // Carbon would silently shift it, which would offer a slot the
            // provider never published. Skip it instead.
            if ($start === false || $slotEnd === false || $start->format('H:i') !== $startTime) {
                $cursor += $period['duration'] + $period['buffer'];
                continue;
            }

            $overlapsBreak = $breakStartMinutes !== null && $breakEndMinutes !== null
                && $cursor < $breakEndMinutes
                && ($cursor + $period['duration']) > $breakStartMinutes;

            if (!$overlapsBreak) {
                $slots[] = [
                    'time' => $startTime,
                    'end_time' => $endTime,
                    'start_at' => $start->utc()->toIso8601String(),
                    'end_at' => $slotEnd->utc()->toIso8601String(),
                    'timezone' => $period['timezone'],
                    'consultation_type' => $period['consultation_type'],
                    'duration_minutes' => $period['duration'],
                    'buffer_minutes' => $period['buffer'],
                    'capacity' => $period['capacity'],
                    'source' => $period['source'],
                    'available' => true,
                    'booked' => 0,
                    'remaining' => $period['capacity'],
                    'status' => 'available',
                ];
            }

            $cursor += $period['duration'] + $period['buffer'];
        }

        return $slots;
    }

    private function minutes(string $time): ?int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $matches)) {
            return null;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }

    private function timeFromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    /**
     * @param  list<array{start: string, end: string}>  $blocked
     */
    private function overlapsBlockedWindow(array $slot, array $blocked): bool
    {
        foreach ($blocked as $window) {
            if ($slot['time'] < $window['end'] && $slot['end_time'] > $window['start']) {
                return true;
            }
        }

        return false;
    }

    private function bookingStart(object $booking, string $date, string $fallbackTimezone): ?CarbonImmutable
    {
        if (!empty($booking->appointment_start_at)) {
            return CarbonImmutable::parse($booking->appointment_start_at)->utc();
        }

        $time = $this->normalizeTime((string) $booking->appointment_time);
        if ($time === null) {
            return null;
        }

        $timezone = $booking->appointment_timezone ?: $fallbackTimezone;

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$time, new \DateTimeZone($timezone))->utc();
        } catch (\Throwable) {
            return null;
        }
    }

    private function bookingEnd(object $booking, CarbonImmutable $start): CarbonImmutable
    {
        if (!empty($booking->appointment_end_at)) {
            return CarbonImmutable::parse($booking->appointment_end_at)->utc();
        }

        $endTime = $this->normalizeTime((string) $booking->appointment_end_time);
        if ($endTime !== null) {
            $timezone = $booking->appointment_timezone ?: 'UTC';
            try {
                return CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i',
                    $start->setTimezone(new \DateTimeZone($timezone))->format('Y-m-d').' '.$endTime,
                    new \DateTimeZone($timezone)
                )->utc();
            } catch (\Throwable) {
                // fall through to the 30-minute default
            }
        }

        return $start->addMinutes(30);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveRange(?string $from, ?string $to): array
    {
        $today = CarbonImmutable::now($this->defaultTimezone())->startOfDay();
        $fromDate = $from ? $this->assertDate($from) : $today->format('Y-m-d');

        if ($fromDate < $today->format('Y-m-d')) {
            $fromDate = $today->format('Y-m-d');
        }

        $toDate = $to ? $this->assertDate($to) : CarbonImmutable::createFromFormat('!Y-m-d', $fromDate)
            ->addDays(self::DEFAULT_HORIZON_DAYS - 1)
            ->format('Y-m-d');

        if ($toDate < $fromDate) {
            throw new ValidationException('The availability end date must be after the start date.');
        }

        $span = CarbonImmutable::createFromFormat('!Y-m-d', $fromDate)
            ->diffInDays(CarbonImmutable::createFromFormat('!Y-m-d', $toDate));

        if ($span >= self::MAX_RANGE_DAYS) {
            throw new ValidationException('Availability can be requested for at most '.self::MAX_RANGE_DAYS.' days.');
        }

        return [$fromDate, $toDate];
    }

    private function assertDate(string $date): string
    {
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new ValidationException('Please provide a valid date in YYYY-MM-DD format.');
        }

        return $date;
    }

    private function normalizeTime(?string $time): ?string
    {
        if ($time === null) {
            return null;
        }

        $time = trim($time);
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $time, $matches)) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
    }

    private function normalizeConsultationType(?string $type): ?string
    {
        if ($type === null || $type === '') {
            return null;
        }

        $type = strtolower(trim($type));

        if (in_array($type, ['virtual_at_center', 'self_service'], true)) {
            return 'virtual';
        }

        return in_array($type, ['in_person', 'virtual', 'home_visit', 'all'], true) ? $type : null;
    }
}
