<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Needs\Entities\NeedCategory;
use Modules\Services\Entities\ServiceCategory;

/**
 * Bridges the project lane (`need_categories`) onto the fixed-price services
 * taxonomy (`service_categories`). A building project posted through Needs can
 * therefore be matched to the same trade taxonomy the booking flow uses.
 *
 * Idempotent: root mappings and child categories are upserted by slug.
 */
class BuildingServicesTaxonomyBridgeSeeder extends Seeder
{
    public function run(): void
    {
        $needRoot = NeedCategory::where('slug', 'building-services')->first();
        $serviceRoot = ServiceCategory::where('slug', 'building')->first();

        if (! $needRoot || ! $serviceRoot) {
            return;
        }

        $needRoot->update(['service_category_id' => $serviceRoot->id]);

        $schemas = [
            'building-architectural-design' => [
                ['key' => 'building_type', 'label' => 'Building type', 'type' => 'select', 'required' => true, 'options' => ['Residential', 'Commercial', 'Industrial', 'Institutional']],
                ['key' => 'floors', 'label' => 'Number of floors', 'type' => 'number', 'required' => true],
                ['key' => 'desired_rooms', 'label' => 'Desired rooms', 'type' => 'number', 'required' => false],
                ['key' => 'deliverables', 'label' => 'Required deliverables', 'type' => 'select', 'required' => true, 'options' => ['Floor plans', 'Elevations', 'Sections', '3D rendering', 'Bill of quantities'], 'multiple' => true],
                ['key' => 'deadline', 'label' => 'Project deadline', 'type' => 'date', 'required' => false],
            ],
            'building-materials' => [
                ['key' => 'materials_list', 'label' => 'Materials needed', 'type' => 'text', 'required' => true],
                ['key' => 'quantities', 'label' => 'Quantities with units', 'type' => 'text', 'required' => true],
                ['key' => 'delivery_address', 'label' => 'Delivery address', 'type' => 'text', 'required' => true],
                ['key' => 'delivery_date', 'label' => 'Preferred delivery date', 'type' => 'date', 'required' => false],
            ],
            'building-contractors' => [
                ['key' => 'project_type', 'label' => 'Project type', 'type' => 'select', 'required' => true, 'options' => ['New build', 'Renovation', 'Extension', 'Repair']],
                ['key' => 'budget', 'label' => 'Budget range', 'type' => 'text', 'required' => true],
                ['key' => 'timeline', 'label' => 'Expected timeline', 'type' => 'text', 'required' => false],
                ['key' => 'site_address', 'label' => 'Site address', 'type' => 'text', 'required' => true],
                ['key' => 'permits_needed', 'label' => 'Permits needed', 'type' => 'boolean', 'required' => false],
            ],
            'building-trades' => [
                ['key' => 'trade_type', 'label' => 'Trade', 'type' => 'select', 'required' => true, 'options' => ['Masonry', 'Carpentry', 'Plumbing', 'Electrical', 'Painting', 'Tiling', 'Roofing']],
                ['key' => 'work_description', 'label' => 'Work description', 'type' => 'text', 'required' => true],
                ['key' => 'measurements', 'label' => 'Measurements', 'type' => 'text', 'required' => false],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => false, 'options' => ['Standard', 'Urgent', 'Emergency']],
            ],
            'building-renovation-repair' => [
                ['key' => 'renovation_type', 'label' => 'Renovation type', 'type' => 'select', 'required' => true, 'options' => ['Kitchen', 'Bathroom', 'Whole house', 'Exterior', 'Roofing']],
                ['key' => 'rooms_affected', 'label' => 'Rooms affected', 'type' => 'number', 'required' => true],
                ['key' => 'budget_range', 'label' => 'Budget range', 'type' => 'text', 'required' => false],
                ['key' => 'start_date', 'label' => 'Preferred start date', 'type' => 'date', 'required' => false],
            ],
            'building-interior-exterior-design' => [
                ['key' => 'design_type', 'label' => 'Design type', 'type' => 'select', 'required' => true, 'options' => ['Interior', 'Exterior', 'Both']],
                ['key' => 'rooms', 'label' => 'Rooms to design', 'type' => 'number', 'required' => true],
                ['key' => 'style_preference', 'label' => 'Style preference', 'type' => 'text', 'required' => false],
                ['key' => 'budget', 'label' => 'Design budget', 'type' => 'text', 'required' => false],
            ],
            'building-property-inspection' => [
                ['key' => 'inspection_type', 'label' => 'Inspection type', 'type' => 'select', 'required' => true, 'options' => ['Pre-purchase', 'Structural', 'Electrical', 'Plumbing', 'General']],
                ['key' => 'property_type', 'label' => 'Property type', 'type' => 'select', 'required' => true, 'options' => ['House', 'Apartment', 'Commercial', 'Land']],
                ['key' => 'square_footage', 'label' => 'Square footage', 'type' => 'number', 'required' => false],
                ['key' => 'access', 'label' => 'Access constraints', 'type' => 'text', 'required' => false],
            ],
            'building-equipment-rental' => [
                ['key' => 'equipment_type', 'label' => 'Equipment type', 'type' => 'select', 'required' => true, 'options' => ['Excavator', 'Concrete mixer', 'Generator', 'Scaffolding', 'Compactor', 'Other']],
                ['key' => 'rental_period', 'label' => 'Rental period (days)', 'type' => 'number', 'required' => true],
                ['key' => 'delivery_pickup', 'label' => 'Delivery or pickup', 'type' => 'select', 'required' => true, 'options' => ['Delivery', 'Pickup', 'Both']],
                ['key' => 'operator_needed', 'label' => 'Operator needed', 'type' => 'boolean', 'required' => false],
            ],
            'building-emergency-repair' => [
                ['key' => 'emergency_type', 'label' => 'Emergency type', 'type' => 'select', 'required' => true, 'options' => ['Leaking pipe', 'Blocked drain', 'Electrical fault', 'Roof leak', 'Damaged door/window', 'Other']],
                ['key' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => true],
                ['key' => 'urgency', 'label' => 'Urgency', 'type' => 'select', 'required' => true, 'options' => ['Immediate', 'Same day', 'Within 24 hours']],
                ['key' => 'access_constraints', 'label' => 'Access constraints', 'type' => 'text', 'required' => false],
            ],
        ];

        $bridges = [
            ['building-architectural-design', 'Architectural Design & Floor Plans', 'architectural-design', 'ruler', '#6366F1', 10, $schemas['building-architectural-design'], false],
            ['building-materials', 'Building Materials', 'building-materials', 'package', '#F59E0B', 11, $schemas['building-materials'], false],
            ['building-contractors', 'Building Contractors', 'building-contractors', 'hard-hat', '#EF4444', 12, $schemas['building-contractors'], false],
            ['building-trades', 'Masons, Carpenters, Plumbers & Electricians', 'building-trades', 'wrench', '#F97316', 13, $schemas['building-trades'], false],
            ['building-renovation-repair', 'Renovation & Repair', 'renovation-repair', 'hammer', '#8B5CF6', 14, $schemas['building-renovation-repair'], false],
            ['building-interior-exterior-design', 'Interior & Exterior Design', 'interior-exterior-design', 'paintbrush', '#EC4899', 15, $schemas['building-interior-exterior-design'], false],
            ['building-property-inspection', 'Property Inspection', 'property-inspection', 'clipboard-check', '#10B981', 16, $schemas['building-property-inspection'], false],
            ['building-equipment-rental', 'Construction Equipment Rental', 'construction-equipment-rental', 'truck', '#0EA5E9', 17, $schemas['building-equipment-rental'], false],
            ['building-emergency-repair', 'Maintenance & Emergency Repair', 'maintenance-emergency-repair', 'shield-alert', '#DC2626', 18, $schemas['building-emergency-repair'], true],
        ];

        foreach ($bridges as [$slug, $name, $serviceSlug, $icon, $color, $sort, $schema, $requiresVerified]) {
            $serviceChild = ServiceCategory::where('slug', $serviceSlug)
                ->where('parent_id', $serviceRoot->id)
                ->first();

            NeedCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => 'Post a building project and receive provider quotes.',
                    'icon' => $icon,
                    'color' => $color,
                    'sort_order' => $sort,
                    'parent_id' => $needRoot->id,
                    'service_category_id' => $serviceChild?->id ?? $serviceRoot->id,
                    'is_active' => true,
                    'form_schema' => $schema,
                    'form_schema_version' => 1,
                    'requires_verified_provider' => $requiresVerified,
                ],
            );
        }
    }
}
