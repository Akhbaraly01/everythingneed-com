<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\DoctorAvailabilityRule;

/**
 * Publishes a sensible weekday clinic schedule for demo professionals that
 * do not have one. Availability is explicit in this product: a doctor with no
 * published rules is not bookable, even when is_available is true.
 */
class HealthcareAvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        Doctor::query()
            ->where('is_available', true)
            ->whereDoesntHave('availabilityRules')
            ->orderBy('id')
            ->chunk(100, function ($doctors) {
                foreach ($doctors as $doctor) {
                    foreach ([1, 2, 3, 4, 5, 6] as $day) {
                        DoctorAvailabilityRule::create([
                            'doctor_id' => $doctor->id,
                            'day_of_week' => $day,
                            'start_time' => '08:00:00',
                            'end_time' => '17:00:00',
                            'break_start' => '12:00:00',
                            'break_end' => '13:00:00',
                            'slot_duration_minutes' => 30,
                            'buffer_minutes' => 0,
                            'capacity' => 1,
                            'consultation_type' => 'all',
                            'timezone' => config('app.timezone', 'UTC'),
                            'is_active' => true,
                            'label' => 'Weekday clinic',
                        ]);
                    }
                }
            });
    }
}
