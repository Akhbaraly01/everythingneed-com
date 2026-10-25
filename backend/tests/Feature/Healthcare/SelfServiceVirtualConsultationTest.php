<?php

namespace Tests\Feature\Healthcare;

use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\HealthTicket;
use Tests\TestCase;

/**
 * HEALTH-003: self-service virtual consultation at home.
 *
 * Pins the /api/health/tickets alias used by the VirtualConsultation page:
 * preferred date/time must persist (previously silently dropped), a
 * published virtual slot books as assigned with the virtual fee, and a
 * professional without a virtual fee is refused rather than charged the
 * in-person fee.
 */
class SelfServiceVirtualConsultationTest extends TestCase
{
    private function virtualDoctor(array $attributes = []): Doctor
    {
        return Doctor::create(array_merge([
            'full_name' => 'Dr. Remote',
            'specialization' => 'General Practice',
            'qualification' => 'MBBS',
            'experience_years' => 6,
            'consultation_fee' => 100,
            'virtual_fee' => 60,
            'is_available' => true,
        ], $attributes));
    }

    public function test_preferred_date_and_time_are_persisted_on_the_virtual_ticket(): void
    {
        $doctor = $this->virtualDoctor();
        $this->publishDoctorAvailability($doctor, ['consultation_type' => 'virtual']);
        $patient = $this->actingAsUser();
        $date = now()->addDays(2)->format('Y-m-d');

        $id = $this->postJson('/api/health/tickets', [
            'doctor_id' => $doctor->id,
            'consultation_type' => 'virtual',
            'symptoms' => 'Persistent migraine',
            'description' => 'Worse in the mornings',
            'preferred_date' => $date,
            'preferred_time' => '10:30',
        ])->assertStatus(201)->json('data.id');

        $ticket = HealthTicket::findOrFail($id);
        $this->assertSame($patient->id, $ticket->patient_id);
        $this->assertSame('virtual', $ticket->consultation_type);
        $this->assertSame($date, $ticket->appointment_date->toDateString());
        $this->assertSame('10:30', substr((string) $ticket->appointment_time, 0, 5));
        $this->assertSame('assigned', $ticket->status);
        $this->assertEquals(60, (float) $ticket->consultation_fee);
    }

    public function test_canonical_appointment_keys_still_win_over_preferred_aliases(): void
    {
        $doctor = $this->virtualDoctor();
        $this->publishDoctorAvailability($doctor, ['consultation_type' => 'virtual']);
        $this->actingAsUser();
        $canonical = now()->addDays(3)->format('Y-m-d');

        $id = $this->postJson('/api/health/tickets', [
            'doctor_id' => $doctor->id,
            'consultation_type' => 'virtual',
            'symptoms' => 'Alias precedence',
            'appointment_date' => $canonical,
            'appointment_time' => '11:00',
            'preferred_date' => now()->addDays(9)->format('Y-m-d'),
            'preferred_time' => '15:00',
        ])->assertStatus(201)->json('data.id');

        $ticket = HealthTicket::findOrFail($id);
        $this->assertSame($canonical, $ticket->appointment_date->toDateString());
        $this->assertSame('11:00', substr((string) $ticket->appointment_time, 0, 5));
    }

    public function test_booking_virtual_with_a_professional_without_a_virtual_fee_is_refused(): void
    {
        $doctor = $this->virtualDoctor(['virtual_fee' => null]);
        $this->publishDoctorAvailability($doctor, ['consultation_type' => 'virtual']);
        $this->actingAsUser();

        $this->postJson('/api/health/tickets', [
            'doctor_id' => $doctor->id,
            'consultation_type' => 'virtual',
            'symptoms' => 'No virtual offering',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'preferred_time' => '10:00',
        ])->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'This professional does not offer virtual consultations. Please choose another professional.',
            ]);

        $this->assertDatabaseCount('health_tickets', 0);
    }

    public function test_booking_a_non_published_virtual_slot_is_rejected(): void
    {
        $doctor = $this->virtualDoctor();
        $this->publishDoctorAvailability($doctor, [
            'consultation_type' => 'virtual',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'slot_duration_minutes' => 30,
        ]);
        $this->actingAsUser();

        $this->postJson('/api/health/tickets', [
            'doctor_id' => $doctor->id,
            'consultation_type' => 'virtual',
            'symptoms' => 'Outside published hours',
            'preferred_date' => now()->addDays(2)->format('Y-m-d'),
            'preferred_time' => '16:00',
        ])->assertStatus(422);

        $this->assertDatabaseCount('health_tickets', 0);
    }

    public function test_the_virtual_directory_only_lists_professionals_with_a_virtual_fee(): void
    {
        $this->virtualDoctor(['full_name' => 'Dr. Remote', 'virtual_fee' => 60]);
        $this->virtualDoctor(['full_name' => 'Dr. InPerson Only', 'virtual_fee' => null]);

        $res = $this->getJson('/api/health/doctors?virtual=true')->assertOk();

        $names = collect($res->json('data'))->pluck('full_name')->all();
        $this->assertContains('Dr. Remote', $names);
        $this->assertNotContains('Dr. InPerson Only', $names);
    }
}
