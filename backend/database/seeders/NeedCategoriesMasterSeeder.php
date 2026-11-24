<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Uuid;

class NeedCategoriesMasterSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('NeedCategoriesMasterSeeder refuses to run outside local/testing.');
            return;
        }

        $categories = [
            // Root verticals required by spec §8.1
            ['name' => 'Transportation', 'slug' => 'transportation', 'icon' => 'truck', 'color' => '#3B82F6', 'sort_order' => 1, 'parent_id' => null, 'description' => 'Moving goods and people'],
            ['name' => 'Building Services', 'slug' => 'building-services', 'icon' => 'hammer', 'color' => '#F59E0B', 'sort_order' => 2, 'parent_id' => null, 'description' => 'Construction and maintenance'],
            ['name' => 'Home Cleaning', 'slug' => 'home-cleaning', 'icon' => 'sparkles', 'color' => '#10B981', 'sort_order' => 3, 'parent_id' => null, 'description' => 'Cleaning and maintenance'],
            ['name' => 'Tutoring', 'slug' => 'tutoring', 'icon' => 'book-open', 'color' => '#8B5CF6', 'sort_order' => 4, 'parent_id' => null, 'description' => 'Education and training'],
            ['name' => 'Event Planning', 'slug' => 'event-planning', 'icon' => 'calendar', 'color' => '#EC4899', 'sort_order' => 5, 'parent_id' => null, 'description' => 'Events and celebrations'],
            ['name' => 'Tech Support', 'slug' => 'tech-support', 'icon' => 'monitor', 'color' => '#6366F1', 'sort_order' => 6, 'parent_id' => null, 'description' => 'Technology assistance'],
            ['name' => 'Hotels and Accommodation', 'slug' => 'hotels-accommodation', 'icon' => 'bed', 'color' => '#0EA5E9', 'sort_order' => 7, 'parent_id' => null, 'description' => 'Stay, rooms and hospitality'],
            ['name' => 'Agricultural Services', 'slug' => 'agricultural-services', 'icon' => 'leaf', 'color' => '#65A30D', 'sort_order' => 8, 'parent_id' => null, 'description' => 'Farming and agri services'],
            ['name' => 'Food and Catering', 'slug' => 'food-catering', 'icon' => 'utensils', 'color' => '#EF4444', 'sort_order' => 9, 'parent_id' => null, 'description' => 'Meals, restaurants and catering'],
            ['name' => 'Jobs and Opportunities', 'slug' => 'jobs-opportunities', 'icon' => 'briefcase', 'color' => '#7C3AED', 'sort_order' => 10, 'parent_id' => null, 'description' => 'Open roles and vacancies'],
            ['name' => 'Workers and Professionals', 'slug' => 'workers-professionals', 'icon' => 'users', 'color' => '#F97316', 'sort_order' => 11, 'parent_id' => null, 'description' => 'Find skilled workers near you'],
            ['name' => 'Healthcare Services', 'slug' => 'healthcare-services', 'icon' => 'stethoscope', 'color' => '#E11D48', 'sort_order' => 12, 'parent_id' => null, 'description' => 'Doctors, labs and health aid'],
            ['name' => 'Legal Services', 'slug' => 'legal-services', 'icon' => 'scale', 'color' => '#1F2937', 'sort_order' => 13, 'parent_id' => null, 'description' => 'Lawyers and legal advice'],
            ['name' => 'Engineering Services', 'slug' => 'engineering-services', 'icon' => 'cog', 'color' => '#475569', 'sort_order' => 14, 'parent_id' => null, 'description' => 'Engineers and technical services'],
            ['name' => 'Real Estate', 'slug' => 'real-estate', 'icon' => 'home', 'color' => '#14B8A6', 'sort_order' => 15, 'parent_id' => null, 'description' => 'Homes, land and rentals'],
            ['name' => 'Vehicle Sales and Services', 'slug' => 'vehicle-sales-services', 'icon' => 'car', 'color' => '#0284C7', 'sort_order' => 16, 'parent_id' => null, 'description' => 'Vehicles and automotive services'],
            ['name' => 'Business Services', 'slug' => 'business-services', 'icon' => 'building', 'color' => '#059669', 'sort_order' => 17, 'parent_id' => null, 'description' => 'Business and professional services'],
            ['name' => 'Merchant Services and Supply', 'slug' => 'merchant-services-supply', 'icon' => 'shopping-cart', 'color' => '#0D9488', 'sort_order' => 18, 'parent_id' => null, 'description' => 'Bulk supply for businesses'],
            ['name' => 'Personal Assistance and Guidance', 'slug' => 'personal-assistance-guidance', 'icon' => 'headphones', 'color' => '#BE185D', 'sort_order' => 19, 'parent_id' => null, 'description' => 'Personal help and guidance'],
            ['name' => 'Equipment Rental', 'slug' => 'equipment-rental', 'icon' => 'truck', 'color' => '#84CC16', 'sort_order' => 20, 'parent_id' => null, 'description' => 'Rent equipment and tools'],
            ['name' => 'Professional Services', 'slug' => 'professional-services', 'icon' => 'briefcase', 'color' => '#64748B', 'sort_order' => 21, 'parent_id' => null, 'description' => 'Experts and consultants'],
        ];

        $schemas = [
            'transportation' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Moving', 'Delivery', 'Passenger ride', 'Freight', 'Vehicle hire']],
                ['key' => 'pickup_area', 'label' => 'Pick-up area', 'type' => 'text', 'required' => true],
                ['key' => 'dropoff_area', 'label' => 'Drop-off area', 'type' => 'text', 'required' => false],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'building-services' => [
                ['key' => 'work_type', 'label' => 'Work type', 'type' => 'select', 'required' => true, 'options' => ['Repair', 'Construction', 'Renovation', 'Inspection', 'Supply']],
                ['key' => 'property_type', 'label' => 'Property type', 'type' => 'select', 'required' => false, 'options' => ['House', 'Apartment', 'Office', 'Shop', 'Land']],
                ['key' => 'site_address', 'label' => 'Site area or address', 'type' => 'text', 'required' => true],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => false, 'options' => ['Flexible', 'This week', 'Today', 'Emergency']],
            ],
            'home-cleaning' => [
                ['key' => 'cleaning_type', 'label' => 'Cleaning type', 'type' => 'select', 'required' => true, 'options' => ['Standard', 'Deep cleaning', 'Move-out', 'Carpet', 'Window']],
                ['key' => 'property_size', 'label' => 'Property size', 'type' => 'select', 'required' => false, 'options' => ['Studio', '1 bedroom', '2 bedrooms', '3 bedrooms', '4+ bedrooms']],
                ['key' => 'supplies', 'label' => 'Supplies', 'type' => 'select', 'required' => false, 'options' => ['Provider supplies', 'I will supply', 'Either']],
                ['key' => 'preferred_day', 'label' => 'Preferred day', 'type' => 'date', 'required' => false],
            ],
            'tutoring' => [
                ['key' => 'subject', 'label' => 'Subject', 'type' => 'text', 'required' => true],
                ['key' => 'level', 'label' => 'Level', 'type' => 'select', 'required' => true, 'options' => ['Primary', 'Secondary', 'Undergraduate', 'Postgraduate', 'Professional']],
                ['key' => 'session_mode', 'label' => 'Session mode', 'type' => 'select', 'required' => false, 'options' => ['Online', 'In person', 'Either']],
                ['key' => 'duration', 'label' => 'Duration per session', 'type' => 'select', 'required' => false, 'options' => ['30 minutes', '1 hour', '2 hours', 'Full day']],
            ],
            'event-planning' => [
                ['key' => 'event_type', 'label' => 'Event type', 'type' => 'select', 'required' => true, 'options' => ['Wedding', 'Birthday', 'Conference', 'Funeral', 'Party']],
                ['key' => 'guest_count', 'label' => 'Expected guests', 'type' => 'number', 'required' => false],
                ['key' => 'event_date', 'label' => 'Event date', 'type' => 'date', 'required' => true],
                ['key' => 'services_needed', 'label' => 'Services needed', 'type' => 'textarea', 'required' => false],
            ],
            'tech-support' => [
                ['key' => 'device_type', 'label' => 'Device or system', 'type' => 'select', 'required' => true, 'options' => ['Laptop', 'Phone', 'Desktop', 'Network', 'Software']],
                ['key' => 'issue_type', 'label' => 'Issue type', 'type' => 'select', 'required' => true, 'options' => ['Repair', 'Setup', 'Data recovery', 'Virus removal', 'Advice']],
                ['key' => 'remote_ok', 'label' => 'Remote support acceptable?', 'type' => 'boolean', 'required' => false],
                ['key' => 'details', 'label' => 'What is happening?', 'type' => 'textarea', 'required' => false],
            ],
            'hotels-accommodation' => [
                ['key' => 'stay_type', 'label' => 'Stay type', 'type' => 'select', 'required' => true, 'options' => ['Hotel', 'Short let', 'Guest house', 'Hostel', 'Event space']],
                ['key' => 'guests', 'label' => 'Number of guests', 'type' => 'number', 'required' => false],
                ['key' => 'nights', 'label' => 'Number of nights', 'type' => 'number', 'required' => false],
                ['key' => 'check_in', 'label' => 'Check-in date', 'type' => 'date', 'required' => false],
            ],
            'agricultural-services' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Farm labour', 'Equipment', 'Harvesting', 'Irrigation', 'Agronomy']],
                ['key' => 'farm_size', 'label' => 'Farm size', 'type' => 'text', 'required' => false],
                ['key' => 'crop_or_livestock', 'label' => 'Crop or livestock', 'type' => 'text', 'required' => false],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'food-catering' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Catering', 'Delivery', 'Chef', 'Bulk order', 'Event menu']],
                ['key' => 'guest_count', 'label' => 'Number of people', 'type' => 'number', 'required' => false],
                ['key' => 'cuisine', 'label' => 'Cuisine preference', 'type' => 'text', 'required' => false],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'jobs-opportunities' => [
                ['key' => 'role_type', 'label' => 'Role type', 'type' => 'select', 'required' => true, 'options' => ['Full-time', 'Part-time', 'Contract', 'Internship', 'Remote']],
                ['key' => 'experience_level', 'label' => 'Experience level', 'type' => 'select', 'required' => false, 'options' => ['Entry', 'Junior', 'Mid', 'Senior', 'Lead']],
                ['key' => 'location_preference', 'label' => 'Location preference', 'type' => 'text', 'required' => false],
                ['key' => 'skills', 'label' => 'Key skills', 'type' => 'textarea', 'required' => false],
            ],
            'workers-professionals' => [
                ['key' => 'profession', 'label' => 'Profession needed', 'type' => 'text', 'required' => true],
                ['key' => 'duration', 'label' => 'Duration', 'type' => 'select', 'required' => false, 'options' => ['One-off', 'Daily', 'Weekly', 'Monthly', 'Long-term']],
                ['key' => 'qualification', 'label' => 'Required qualification', 'type' => 'text', 'required' => false],
                ['key' => 'start_date', 'label' => 'Start date', 'type' => 'date', 'required' => false],
            ],
            'healthcare-services' => [
                ['key' => 'care_type', 'label' => 'Care type', 'type' => 'select', 'required' => true, 'options' => ['Doctor', 'Nurse', 'Lab test', 'Pharmacy', 'Home care', 'Counselling']],
                ['key' => 'reason', 'label' => 'Reason for request', 'type' => 'textarea', 'required' => true],
                ['key' => 'preferred_date', 'label' => 'Preferred date', 'type' => 'date', 'required' => false],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => false, 'options' => ['Routine', 'Soon', 'Urgent', 'Emergency']],
            ],
            'legal-services' => [
                ['key' => 'legal_area', 'label' => 'Legal area', 'type' => 'select', 'required' => true, 'options' => ['Family', 'Property', 'Business', 'Employment', 'Criminal', 'Estate']],
                ['key' => 'matter_summary', 'label' => 'Matter summary', 'type' => 'textarea', 'required' => true],
                ['key' => 'court_deadline', 'label' => 'Deadline', 'type' => 'date', 'required' => false],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => false, 'options' => ['Flexible', 'This week', 'Today', 'Urgent']],
            ],
            'engineering-services' => [
                ['key' => 'discipline', 'label' => 'Discipline', 'type' => 'select', 'required' => true, 'options' => ['Civil', 'Mechanical', 'Electrical', 'Software', 'Structural']],
                ['key' => 'deliverable', 'label' => 'What do you need?', 'type' => 'textarea', 'required' => true],
                ['key' => 'site_visit', 'label' => 'Site visit required?', 'type' => 'boolean', 'required' => false],
                ['key' => 'deadline', 'label' => 'Deadline', 'type' => 'date', 'required' => false],
            ],
            'real-estate' => [
                ['key' => 'property_need', 'label' => 'Property need', 'type' => 'select', 'required' => true, 'options' => ['Rent', 'Buy', 'Sell', 'Valuation', 'Inspection']],
                ['key' => 'property_type', 'label' => 'Property type', 'type' => 'select', 'required' => false, 'options' => ['House', 'Apartment', 'Land', 'Office', 'Shop']],
                ['key' => 'budget_area', 'label' => 'Preferred area', 'type' => 'text', 'required' => false],
                ['key' => 'move_in', 'label' => 'Move-in date', 'type' => 'date', 'required' => false],
            ],
            'vehicle-sales-services' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Purchase', 'Repair', 'Maintenance', 'Inspection', 'Rental']],
                ['key' => 'vehicle_type', 'label' => 'Vehicle type', 'type' => 'select', 'required' => false, 'options' => ['Car', 'Motorcycle', 'Van', 'Truck', 'Bus']],
                ['key' => 'vehicle_details', 'label' => 'Vehicle details', 'type' => 'text', 'required' => false],
                ['key' => 'preferred_date', 'label' => 'Preferred date', 'type' => 'date', 'required' => false],
            ],
            'business-services' => [
                ['key' => 'service_type', 'label' => 'Service type', 'type' => 'select', 'required' => true, 'options' => ['Consulting', 'Accounting', 'Marketing', 'Design', 'Operations']],
                ['key' => 'business_stage', 'label' => 'Business stage', 'type' => 'select', 'required' => false, 'options' => ['Idea', 'Startup', 'Growing', 'Established']],
                ['key' => 'deliverable', 'label' => 'Expected deliverable', 'type' => 'textarea', 'required' => false],
                ['key' => 'deadline', 'label' => 'Deadline', 'type' => 'date', 'required' => false],
            ],
            'merchant-services-supply' => [
                ['key' => 'supply_type', 'label' => 'Supply type', 'type' => 'select', 'required' => true, 'options' => ['Retail stock', 'Raw materials', 'Packaging', 'Equipment', 'Wholesale']],
                ['key' => 'quantity', 'label' => 'Quantity needed', 'type' => 'text', 'required' => false],
                ['key' => 'delivery_area', 'label' => 'Delivery area', 'type' => 'text', 'required' => false],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'personal-assistance-guidance' => [
                ['key' => 'help_type', 'label' => 'Type of help', 'type' => 'select', 'required' => true, 'options' => ['Personal assistant', 'Shopping', 'Escort', 'Coaching', 'Guidance']],
                ['key' => 'preferred_mode', 'label' => 'Preferred mode', 'type' => 'select', 'required' => false, 'options' => ['In person', 'Phone', 'Video', 'Either']],
                ['key' => 'details', 'label' => 'What do you need?', 'type' => 'textarea', 'required' => true],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'equipment-rental' => [
                ['key' => 'equipment', 'label' => 'Equipment', 'type' => 'text', 'required' => true],
                ['key' => 'rental_period', 'label' => 'Rental period', 'type' => 'select', 'required' => false, 'options' => ['Hours', 'Day', 'Week', 'Month']],
                ['key' => 'delivery_area', 'label' => 'Delivery area', 'type' => 'text', 'required' => false],
                ['key' => 'needed_on', 'label' => 'Needed on', 'type' => 'date', 'required' => false],
            ],
            'professional-services' => [
                ['key' => 'expertise', 'label' => 'Expertise needed', 'type' => 'text', 'required' => true],
                ['key' => 'engagement_type', 'label' => 'Engagement type', 'type' => 'select', 'required' => false, 'options' => ['One-off', 'Hourly', 'Project', 'Retainer']],
                ['key' => 'deliverable', 'label' => 'Expected deliverable', 'type' => 'textarea', 'required' => false],
                ['key' => 'deadline', 'label' => 'Deadline', 'type' => 'date', 'required' => false],
            ],
        ];

        foreach ($categories as $index => $cat) {
            $existing = DB::table('need_categories')->where('slug', $cat['slug'])->first();
            $schema = $existing?->form_schema;
            if (empty($schema)) {
                $schema = json_encode($schemas[$cat['slug']] ?? []);
            }

            DB::table('need_categories')->updateOrInsert(
                ['slug' => $cat['slug']],
                [
                    'id' => $existing?->id ?? (string) Str::uuid(),
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'icon' => $cat['icon'],
                    'color' => $cat['color'],
                    'sort_order' => $cat['sort_order'],
                    'parent_id' => $cat['parent_id'],
                    'service_category_id' => null,
                    'is_active' => true,
                    'form_schema' => $schema,
                    'form_schema_version' => $existing?->form_schema_version ?? 1,
                    'requires_verified_provider' => false,
                    'requires_image' => false,
                ]
            );
        }

        $this->command?->info('Need categories seeded: ' . count($categories) . ' root verticals ensured.');
    }
}
