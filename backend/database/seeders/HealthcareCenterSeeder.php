<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Healthcare\Entities\Doctor;
use Modules\Healthcare\Entities\HealthcareCenter;

/**
 * Seeds healthcare centers and associates demo doctors with them so the
 * consultations hub can let patients select a center, then a doctor
 * practicing at that center, then a real published availability slot.
 */
class HealthcareCenterSeeder extends Seeder
{
    public function run(): void
    {
        $centers = [
            [
                'name' => 'Accra Central Medical Center',
                'slug' => 'accra-central-medical-center',
                'address' => 'Independence Avenue, Accra Central',
                'city' => 'Accra',
                'phone' => '+233 30 222 1234',
                'description' => 'Tertiary referral center with full specialist services and diagnostic imaging.',
            ],
            [
                'name' => 'Kumasi General Hospital',
                'slug' => 'kumasi-general-hospital',
                'address' => 'Bomso Road, Kumasi',
                'city' => 'Kumasi',
                'phone' => '+233 32 203 5678',
                'description' => 'Major teaching hospital serving the Ashanti region with surgery and maternity units.',
            ],
            [
                'name' => 'Takoradi Community Clinic',
                'slug' => 'takoradi-community-clinic',
                'address' => 'Market Circle, Takoradi',
                'city' => 'Takoradi',
                'phone' => '+233 31 201 9012',
                'description' => 'Community clinic offering primary care, pharmacy and maternal health services.',
            ],
        ];

        foreach ($centers as $data) {
            HealthcareCenter::firstOrCreate(['slug' => $data['slug']], $data);
        }

        $accra = HealthcareCenter::where('slug', 'accra-central-medical-center')->first();
        $kumasi = HealthcareCenter::where('slug', 'kumasi-general-hospital')->first();
        $takoradi = HealthcareCenter::where('slug', 'takoradi-community-clinic')->first();

        // Associate demo doctors with centers so the center → doctor → slot
        // flow is exerciseable. Doctors not matched below keep center_id NULL
        // and remain bookable as independent professionals.
        Doctor::where('specialization', 'Cardiology')->update(['center_id' => $accra?->id]);
        Doctor::where('specialization', 'Neurology')->update(['center_id' => $accra?->id]);
        Doctor::whereIn('profession', ['nurse', 'chew'])->update(['center_id' => $kumasi?->id]);
        Doctor::whereIn('profession', ['pharmacist', 'medical_laboratory_scientist'])->update(['center_id' => $takoradi?->id]);
    }
}
