<?php

namespace Tests\Feature\Healthcare;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\DoctorAvailabilityException;
use Modules\Healthcare\Entities\DoctorAvailabilityRule;
use Modules\Healthcare\Entities\HealthTicket;
use Tests\TestCase;

class ProviderAvailabilityEngineTest extends TestCase
{
    private function doctor(array $attributes = []): Doctor
    {
        return Doctor::create(array_merge([
            'full_name' => 'Dr. Availability',
            'specialization' => 'General Practice',
            'qualification' => 'MBBS',
            'experience_years' => 8,
            'consultation_fee' => 100,
            'virtual_fee' => 80,
            'is_available' => true,
        ], $attributes));
    }

    public function test_booking_outside_published_availability_is_rejected(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'slot_duration_minutes' => 30,
        ]);
        $this->actingAsUser();

        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Outside hours',
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'appointment_time' => '18:00',
        ])->assertStatus(422)
            ->assertJsonFragment([
                'message' => "The selected time is outside this professional's published availability. Please choose an available slot.",
            ]);

        $this->assertDatabaseCount('health_tickets', 0);
    }

    public function test_published_slot_booking_records_the_interval_and_timezone(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 30,
        ]);
        $this->actingAsUser();

        $date = now()->addDays(2)->format('Y-m-d');
        $id = $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Scheduled visit',
            'appointment_date' => $date,
            'appointment_time' => '09:30',
        ])->assertStatus(201)->json('data.id');

        $ticket = HealthTicket::findOrFail($id);
        $this->assertSame('09:30', substr((string) $ticket->appointment_time, 0, 5));
        $this->assertSame('10:00', substr((string) $ticket->appointment_end_time, 0, 5));
        $this->assertSame('UTC', $ticket->appointment_timezone);
        $this->assertSame($date.' 09:30:00', $ticket->appointment_start_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame($date.' 10:00:00', $ticket->appointment_end_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_conflict_returns_409_without_leaking_patient_identity(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
        ]);
        $patient = $this->actingAsUser();
        $date = now()->addDays(2)->format('Y-m-d');

        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'First',
            'appointment_date' => $date,
            'appointment_time' => '10:00',
        ])->assertStatus(201);

        $booker = HealthTicket::first();
        $booker->update(['description' => 'SECRET-CLINICAL-NOTE']);

        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Second',
            'appointment_date' => $date,
            'appointment_time' => '10:00',
        ])->assertStatus(409)
            ->assertJsonFragment([
                'message' => 'Sorry, this appointment time has just been booked. Please select another available time.',
            ]);

        $calendar = $this->getJson(
            "/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}"
        )->assertOk();

        $this->assertStringNotContainsString($patient->email, $calendar->getContent());
        $this->assertStringNotContainsString($patient->name, $calendar->getContent());
        $this->assertStringNotContainsString('SECRET-CLINICAL-NOTE', $calendar->getContent());
        $this->assertSame('booked', collect($calendar->json('data.days.0.slots'))
            ->firstWhere('time', '10:00')['status']);
    }

    public function test_whole_day_exception_removes_all_slots(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor);
        $date = now()->addDays(2)->format('Y-m-d');

        DoctorAvailabilityException::create([
            'doctor_id' => $doctor->id,
            'date' => $date,
            'type' => DoctorAvailabilityException::TYPE_UNAVAILABLE,
            'reason' => 'Leave',
        ]);

        $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}")
            ->assertOk()
            ->assertJsonPath('data.days.0.slots', [])
            ->assertJsonPath('data.days.0.is_available', false);
    }

    public function test_partial_closure_and_extra_session_are_applied(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'slot_duration_minutes' => 30,
        ]);
        $date = now()->addDays(2)->format('Y-m-d');

        DoctorAvailabilityException::create([
            'doctor_id' => $doctor->id,
            'date' => $date,
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'type' => DoctorAvailabilityException::TYPE_UNAVAILABLE,
        ]);
        DoctorAvailabilityException::create([
            'doctor_id' => $doctor->id,
            'date' => $date,
            'start_time' => '15:00:00',
            'end_time' => '16:00:00',
            'type' => DoctorAvailabilityException::TYPE_EXTRA_SESSION,
            'slot_duration_minutes' => 30,
        ]);

        $slots = collect(
            $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}")
                ->assertOk()
                ->json('data.days.0.slots')
        );

        $this->assertFalse($slots->contains(fn (array $slot) => $slot['time'] === '10:00'));
        $this->assertFalse($slots->contains(fn (array $slot) => $slot['time'] === '10:30'));
        $this->assertTrue($slots->contains(fn (array $slot) => $slot['time'] === '09:30'));
        $this->assertTrue($slots->contains(fn (array $slot) => $slot['source'] === 'exception' && $slot['time'] === '15:00'));
    }

    public function test_break_and_buffer_are_respected(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'break_start' => '10:00:00',
            'break_end' => '10:30:00',
            'slot_duration_minutes' => 30,
            'buffer_minutes' => 15,
        ]);
        $date = now()->addDays(2)->format('Y-m-d');

        $slots = collect(
            $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}")
                ->assertOk()
                ->json('data.days.0.slots')
        );

        $this->assertSame(['09:00', '10:30'], $slots->pluck('time')->all());
    }

    public function test_group_capacity_allows_multiple_patients_but_not_overbooking(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 60,
            'capacity' => 2,
        ]);
        $date = now()->addDays(2)->format('Y-m-d');

        $this->actingAsUser();
        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Group one',
            'appointment_date' => $date,
            'appointment_time' => '09:00',
        ])->assertStatus(201);

        $this->actingAsUser();
        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Group two',
            'appointment_date' => $date,
            'appointment_time' => '09:00',
        ])->assertStatus(201);

        $this->actingAsUser();
        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'symptoms' => 'Group three',
            'appointment_date' => $date,
            'appointment_time' => '09:00',
        ])->assertStatus(409);
    }

    public function test_database_exclusion_blocks_overlapping_intervals_even_for_group_guard(): void
    {
        $doctor = $this->doctor();
        $patient = $this->createUser();
        $date = now()->addDays(2)->format('Y-m-d');
        $start = $date.' 09:00:00+00';

        $this->createAssigned($doctor, $patient, $date, '09:00', $start, $date.' 09:30:00+00');

        $this->expectException(QueryException::class);

        try {
            DB::transaction(fn () => $this->createAssigned(
                $doctor,
                $patient,
                $date,
                '09:15',
                $date.' 09:15:00+00',
                $date.' 09:45:00+00',
            ));
        } catch (QueryException $e) {
            $this->assertSame('23P01', (string) ($e->errorInfo[0] ?? ''));

            throw $e;
        }
    }

    /**
     * Real cross-process evidence (forking is unavailable here): two
     * independent PostgreSQL sessions - what two PHP-FPM workers or CLI
     * processes look like to the database. A second session must be
     * blocked by the doctor row lock that BookAppointment takes, and the
     * slot guards must refuse a concurrent duplicate write on their own,
     * outside any application code.
     */
    public function test_a_second_database_session_cannot_lock_or_book_a_slot_in_use(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Cross-session locking requires PostgreSQL.');
        }

        $date = now()->addDays(2)->format('Y-m-d');
        $session = $this->independentDatabaseSession();

        $patientId = (string) Str::uuid();
        $doctorId = (string) Str::uuid();
        $ticketId = (string) Str::uuid();
        $ticketNumber = 'HT-XSESSION-'.strtoupper(Str::random(8));
        $email = 'xsession-'.uniqid().'@example.test';

        try {
            // Committed fixtures: both sessions must see the same rows, so
            // they are written by an auto-commit connection outside the
            // transaction RefreshDatabase wraps this test in.
            $session->exec(
                "INSERT INTO users (id, email, password, name, is_active, created_at, updated_at)
                 VALUES ('{$patientId}', '{$email}', 'not-a-real-password', 'Cross Session Patient', true, now(), now())"
            );
            $session->exec(
                "INSERT INTO doctors (id, full_name, specialization, qualification, consultation_fee, created_at, updated_at)
                 VALUES ('{$doctorId}', 'Dr. Cross Session', 'General Practice', 'MBBS', 100, now(), now())"
            );
            $session->exec(
                "INSERT INTO health_tickets (id, patient_id, doctor_id, ticket_number, symptoms, appointment_date, appointment_time, appointment_end_time, appointment_timezone, appointment_start_at, appointment_end_at, slot_capacity, status, created_at, updated_at)
                 VALUES ('{$ticketId}', '{$patientId}', '{$doctorId}', '{$ticketNumber}', 'Booked by the other session', '{$date}', '09:00', '09:30', 'UTC', '{$date} 09:00:00+00', '{$date} 09:30:00+00', 1, 'assigned', now(), now())"
            );

            DB::statement('SAVEPOINT booking_lock_probe');

            // Session A (this test) holds the doctor row lock, exactly as
            // BookAppointment does before validating a slot.
            $locked = DB::table('doctors')->where('id', $doctorId)->lockForUpdate()->first();
            $this->assertNotNull($locked, 'session A must see the committed doctor row');

            // Session B (the second worker) must wait on that lock and fail
            // with lock_not_available instead of proceeding.
            $session->exec("SET lock_timeout = '1s'");
            $blocked = null;
            try {
                $session->query("SELECT id FROM doctors WHERE id = '{$doctorId}' FOR UPDATE");
            } catch (\PDOException $e) {
                $blocked = (string) $e->getCode();
            }
            $this->assertSame('55P03', $blocked, 'the second session must be blocked by the doctor row lock');

            // Release session A's lock: the same statement then succeeds,
            // proving the lock was what serialised the two sessions.
            DB::statement('ROLLBACK TO SAVEPOINT booking_lock_probe');
            $session->query("SELECT id FROM doctors WHERE id = '{$doctorId}' FOR UPDATE");
            $this->addToAssertionCount(1);

            // A concurrent duplicate booking for the same slot is refused
            // by the database guards alone.
            $duplicate = null;
            try {
                $session->exec(
                    "INSERT INTO health_tickets (id, patient_id, doctor_id, ticket_number, symptoms, appointment_date, appointment_time, appointment_end_time, appointment_timezone, appointment_start_at, appointment_end_at, slot_capacity, status, created_at, updated_at)
                     VALUES ('".Str::uuid()."', '{$patientId}', '{$doctorId}', 'HT-XSESSION-DUPLICATE', 'Concurrent booking attempt', '{$date}', '09:00', '09:30', 'UTC', '{$date} 09:00:00+00', '{$date} 09:30:00+00', 1, 'assigned', now(), now())"
                );
            } catch (\PDOException $e) {
                $duplicate = (string) $e->getCode();
            }
            $this->assertContains($duplicate, ['23505', '23P01'], 'the slot guards must refuse a duplicate write from another session');
            $this->assertSame(1, HealthTicket::where('doctor_id', $doctorId)->count());

            // End to end: the same slot taken by the other session answers
            // 409 through the real booking endpoint.
            $doctor = Doctor::findOrFail($doctorId);
            $this->publishDoctorAvailability($doctor, [
                'start_time' => '09:00:00',
                'end_time' => '10:00:00',
                'slot_duration_minutes' => 30,
            ]);
            $this->actingAsUser();
            $this->postJson('/api/appointments', [
                'doctor_id' => $doctorId,
                'symptoms' => 'Third attempt',
                'appointment_date' => $date,
                'appointment_time' => '09:00',
            ])->assertStatus(409)
                ->assertJsonFragment([
                    'message' => 'Sorry, this appointment time has just been booked. Please select another available time.',
                ]);
        } finally {
            // Give session A back every lock taken after the probe savepoint
            // (including BookAppointment's) so the cleanup cannot block.
            try {
                DB::statement('ROLLBACK TO SAVEPOINT booking_lock_probe');
            } catch (\Throwable) {
                // Savepoint already gone: nothing to release.
            }

            foreach ([
                "DELETE FROM health_tickets WHERE id = '{$ticketId}'",
                "DELETE FROM doctors WHERE id = '{$doctorId}'",
                "DELETE FROM users WHERE id = '{$patientId}'",
            ] as $cleanup) {
                try {
                    $session->exec($cleanup);
                } catch (\Throwable) {
                    // Never mask the assertion that got us here.
                }
            }
        }
    }

    /**
     * A separate connection to the same test database, in auto-commit mode:
     * the closest thing to a second PHP process without pcntl/fork.
     */
    private function independentDatabaseSession(): \PDO
    {
        $connection = DB::connection();

        $session = new \PDO(
            sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $connection->getConfig('host'),
                $connection->getConfig('port'),
                $connection->getConfig('database'),
            ),
            $connection->getConfig('username'),
            (string) ($connection->getConfig('password') ?? ''),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );

        $session->exec("SET lock_timeout = '0'");
        $session->exec("SET statement_timeout = '10s'");

        return $session;
    }

    public function test_a_later_slot_today_is_bookable(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2031-01-06 09:00:00', 'UTC'));

        try {
            $doctor = $this->doctor();
            $this->publishDoctorAvailability($doctor);
            $patient = $this->createUser();

            $this->actingAs($patient, 'sanctum')
                ->postJson('/api/appointments', [
                    'doctor_id' => $doctor->id,
                    'symptoms' => 'Same-day appointment',
                    'consultation_type' => 'in_person',
                    'appointment_date' => '2031-01-06',
                    'appointment_time' => '10:00',
                ])
                ->assertCreated();
        } finally {
            $this->travelBack();
        }
    }

    public function test_random_assignment_rejects_a_past_slot(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2031-01-06 09:00:00', 'UTC'));

        try {
            $doctor = $this->doctor();
            $this->publishDoctorAvailability($doctor);
            $patient = $this->createUser();

            $this->actingAs($patient, 'sanctum')
                ->postJson('/api/appointments', [
                    'symptoms' => 'Past random slot',
                    'consultation_type' => 'in_person',
                    'appointment_date' => '2031-01-06',
                    'appointment_time' => '08:00',
                    'is_random_assignment' => true,
                ])
                ->assertStatus(422);

            $this->assertDatabaseMissing('health_tickets', [
                'patient_id' => $patient->id,
                'symptoms' => 'Past random slot',
            ]);
        } finally {
            $this->travelBack();
        }
    }

    public function test_assigning_a_waitlisted_request_respects_published_availability(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, [
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
        $patient = $this->createUser();
        $date = now()->addDays(2)->format('Y-m-d');

        $ticket = HealthTicket::create([
            'patient_id' => $patient->id,
            'ticket_number' => 'HT-WAIT-1',
            'symptoms' => 'Waitlisted',
            'consultation_type' => 'in_person',
            'appointment_date' => $date,
            'appointment_time' => '09:30',
            'status' => 'pending',
        ]);

        $this->actingAsAdmin();
        $this->postJson("/api/appointments/{$ticket->id}/assign-doctor", [
            'doctor_id' => $doctor->id,
        ])->assertOk();

        $ticket->refresh();
        $this->assertSame('assigned', $ticket->status);
        $this->assertSame('09:30', substr((string) $ticket->appointment_time, 0, 5));
        $this->assertNotNull($ticket->appointment_start_at);

        $other = HealthTicket::create([
            'patient_id' => $this->createUser()->id,
            'ticket_number' => 'HT-WAIT-2',
            'symptoms' => 'Waitlisted outside hours',
            'consultation_type' => 'in_person',
            'appointment_date' => $date,
            'appointment_time' => '15:00',
            'status' => 'pending',
        ]);

        $this->postJson("/api/appointments/{$other->id}/assign-doctor", [
            'doctor_id' => $doctor->id,
        ])->assertStatus(422);
    }

    private function createAssigned(
        Doctor $doctor,
        User $patient,
        string $date,
        string $time,
        string $startAt,
        string $endAt
    ): HealthTicket {
        return HealthTicket::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'ticket_number' => 'HT-'.strtoupper(uniqid()),
            'symptoms' => 'Overlap probe',
            'appointment_date' => $date,
            'appointment_time' => $time,
            'appointment_end_time' => substr($endAt, 11, 5),
            'appointment_timezone' => 'UTC',
            'appointment_start_at' => $startAt,
            'appointment_end_at' => $endAt,
            'slot_capacity' => 1,
            'status' => 'assigned',
        ]);
    }

    public function test_only_owner_or_admin_can_replace_schedule(): void
    {
        $doctor = $this->doctor();
        $stranger = $this->actingAsUser();

        $payload = [
            'slots' => [[
                'day_of_week' => 1,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'consultation_type' => 'all',
            ]],
        ];

        $this->putJson("/api/doctors/{$doctor->id}/availability", $payload)
            ->assertStatus(403);

        $owner = $this->createUser();
        $doctor->update(['user_id' => $owner->id]);
        $this->actingAs($owner, 'sanctum');

        $this->putJson("/api/doctors/{$doctor->id}/availability", $payload)
            ->assertStatus(201);

        $this->assertDatabaseHas('doctor_availability_rules', [
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
        ]);
        $this->assertNotSame($stranger->id, $owner->id);
    }

    public function test_invalid_schedule_windows_are_rejected(): void
    {
        $this->actingAsAdmin();

        $doctor = $this->doctor();

        $this->putJson("/api/doctors/{$doctor->id}/availability", [
            'slots' => [[
                'day_of_week' => 1,
                'start_time' => '12:00',
                'end_time' => '09:00',
            ]],
        ])->assertStatus(422);

        $this->putJson("/api/doctors/{$doctor->id}/availability", [
            'slots' => [[
                'day_of_week' => 1,
                'start_time' => '09:00',
                'end_time' => '12:00',
                'break_start' => '11:00',
                'break_end' => '13:00',
            ]],
        ])->assertStatus(422);

        $this->putJson("/api/doctors/{$doctor->id}/availability", [
            'slots' => [[
                'day_of_week' => 7,
                'start_time' => '09:00',
                'end_time' => '12:00',
            ]],
        ])->assertStatus(422);

        $this->assertDatabaseCount('doctor_availability_rules', 0);
    }

    public function test_status_filters_schedule_and_range_limits(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor, ['consultation_type' => 'virtual']);
        $date = now()->addDays(2)->format('Y-m-d');

        $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}&consultation_type=in_person")
            ->assertOk()
            ->assertJsonPath('data.days.0.slots', []);

        $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to={$date}&consultation_type=virtual")
            ->assertOk()
            ->assertJsonPath('data.days.0.slots.0.consultation_type', 'virtual');

        $this->getJson("/api/doctors/{$doctor->id}/availability?from={$date}&to=".now()->addDays(90)->format('Y-m-d'))
            ->assertStatus(422);
    }

    public function test_only_owner_or_admin_can_read_the_raw_schedule(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor);

        // Any authenticated stranger must not read the raw rules/exceptions.
        $this->actingAsUser();
        $this->getJson("/api/doctors/{$doctor->id}/schedule")
            ->assertStatus(403);

        // The owning doctor can read their own schedule.
        $owner = $this->createUser();
        $doctor->update(['user_id' => $owner->id]);
        $this->actingAs($owner, 'sanctum');
        $this->getJson("/api/doctors/{$doctor->id}/schedule")
            ->assertOk()
            ->assertJsonPath('data.doctor_id', $doctor->id);

        // An administrator can read any schedule.
        $this->actingAsAdmin();
        $this->getJson("/api/doctors/{$doctor->id}/schedule")
            ->assertOk()
            ->assertJsonPath('data.doctor_id', $doctor->id);
    }

    public function test_guests_cannot_read_the_raw_schedule(): void
    {
        $doctor = $this->doctor();
        $this->publishDoctorAvailability($doctor);

        $this->getJson("/api/doctors/{$doctor->id}/schedule")
            ->assertStatus(401);
    }
}
