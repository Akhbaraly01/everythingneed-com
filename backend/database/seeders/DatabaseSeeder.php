<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserRole;
use Database\Factories\ProductFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Healthcare\Entities\Department;
use Modules\Healthcare\Entities\Doctor;
use Modules\Messaging\Entities\Department as TicketDepartment;
use Modules\Products\Entities\Product;
use Modules\Subscriptions\Entities\Plan;
use Modules\Vendors\Entities\Vendor;
use Database\Seeders\NeedCategoriesMasterSeeder;
use Database\Seeders\GeoSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Never provision known-credential admins outside local/testing.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('DatabaseSeeder refuses to run outside local/testing.');

            return;
        }

        // Create Super Admin (idempotent: firstOrCreate by email)
        $admin = User::firstOrCreate(
            ['email' => 'super@everythingneed.com'],
            ['name' => 'Super Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $admin->id, 'role' => 'super_admin']);

        // Create Administrator
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@everythingneed.com'],
            ['name' => 'Administrator', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $adminUser->id, 'role' => 'administrator']);

        // Create Customer Service
        $cs = User::firstOrCreate(
            ['email' => 'cs@everythingneed.com'],
            ['name' => 'Customer Service', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $cs->id, 'role' => 'customer_service']);

        // Create Support Agent
        $support = User::firstOrCreate(
            ['email' => 'support@everythingneed.com'],
            ['name' => 'Support Agent', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $support->id, 'role' => 'support_agent']);

        // Create Content Manager
        $cm = User::firstOrCreate(
            ['email' => 'content@everythingneed.com'],
            ['name' => 'Content Manager', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $cm->id, 'role' => 'content_manager']);

        // Create Finance Admin
        $finance = User::firstOrCreate(
            ['email' => 'finance@everythingneed.com'],
            ['name' => 'Finance Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $finance->id, 'role' => 'finance_admin']);

        // Create Healthcare Admin
        $healthcare = User::firstOrCreate(
            ['email' => 'healthcare@everythingneed.com'],
            ['name' => 'Healthcare Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $healthcare->id, 'role' => 'healthcare_admin']);

        // Create Learning Admin
        $learning = User::firstOrCreate(
            ['email' => 'learning@everythingneed.com'],
            ['name' => 'Learning Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $learning->id, 'role' => 'learning_admin']);

        // Create Vendor Admin
        $vendorAdmin = User::firstOrCreate(
            ['email' => 'vendor@everythingneed.com'],
            ['name' => 'Vendor Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $vendorAdmin->id, 'role' => 'vendor_admin']);

        // The vendor account must own a vendors row, otherwise the vendor
        // portal, payouts and dashboard metrics have nothing to resolve to.
        Vendor::query()->firstOrCreate(
            ['user_id' => $vendorAdmin->id],
            [
                'store_name' => 'Vendor Admin Store',
                'category' => 'General',
                'description' => 'Local development vendor account.',
                'is_verified' => true,
                'rating' => 0,
            ]
        );

        // Create Moderator
        $moderator = User::firstOrCreate(
            ['email' => 'moderator@everythingneed.com'],
            ['name' => 'Moderator', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $moderator->id, 'role' => 'moderator']);

        // Create Marketplace Admin
        $catAdmin = User::firstOrCreate(
            ['email' => 'category@everythingneed.com'],
            ['name' => 'Marketplace Admin', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $catAdmin->id, 'role' => 'marketplace_admin']);

        // Create Regular Customer
        $customer = User::firstOrCreate(
            ['email' => 'user@everythingneed.com'],
            ['name' => 'John Customer', 'password' => bcrypt('Password1'), 'email_verified_at' => now(), 'is_active' => true]
        );
        UserRole::firstOrCreate(['user_id' => $customer->id, 'role' => 'user']);

        // Create Departments (idempotent)
        $billingDept = TicketDepartment::firstOrCreate(['name' => 'Billing']);
        $techDept = TicketDepartment::firstOrCreate(['name' => 'Technical Support']);
        $generalDept = TicketDepartment::firstOrCreate(['name' => 'General']);

        // Create Healthcare Departments (idempotent)
        $cardiology = Department::firstOrCreate(['name' => 'Cardiology']);
        $neurology = Department::firstOrCreate(['name' => 'Neurology']);
        $orthopedics = Department::firstOrCreate(['name' => 'Orthopedics']);

        // Create Doctors (idempotent)
        $doctor1 = Doctor::firstOrCreate(
            ['full_name' => 'Dr. Ama Serwaa'],
            [
            'specialization' => 'Cardiology',
            'profession' => 'doctor',
            'qualification' => 'MD, MBBS',
            'experience_years' => 15,
            'consultation_fee' => 150,
            'virtual_fee' => 100,
            'home_visit_fee' => 200,
            'is_available' => true,
            'rating' => 4.8,
        ]);

        $doctor2 = Doctor::firstOrCreate(
            ['full_name' => 'Dr. Kwame Mensah'],
            [
            'specialization' => 'Neurology',
            'profession' => 'doctor',
            'qualification' => 'MD, DM Neurology',
            'experience_years' => 12,
            'consultation_fee' => 200,
            'virtual_fee' => 150,
            'home_visit_fee' => 250,
            'is_available' => true,
            'rating' => 4.9,
        ]);

        // Additional professionals for profession filtering demo
        $nurse1 = Doctor::firstOrCreate(
            ['full_name' => 'Nurse Akua Owusu'],
            [
            'specialization' => 'General Nursing',
            'profession' => 'nurse',
            'qualification' => 'RN, BSc Nursing',
            'experience_years' => 8,
            'consultation_fee' => 80,
            'virtual_fee' => 60,
            'home_visit_fee' => 120,
            'is_available' => true,
            'rating' => 4.7,
        ]);

        $chew1 = Doctor::firstOrCreate(
            ['full_name' => 'CHEW Kofi Amoako'],
            [
            'specialization' => 'Community Health',
            'profession' => 'chew',
            'qualification' => 'CHEW Certificate',
            'experience_years' => 5,
            'consultation_fee' => 50,
            'virtual_fee' => 40,
            'home_visit_fee' => 80,
            'is_available' => true,
            'rating' => 4.5,
        ]);

        $pharmacist1 = Doctor::firstOrCreate(
            ['full_name' => 'Pharmacist Yaa Asantewaa'],
            [
            'specialization' => 'Clinical Pharmacy',
            'profession' => 'pharmacist',
            'qualification' => 'PharmD',
            'experience_years' => 10,
            'consultation_fee' => 100,
            'virtual_fee' => 80,
            'home_visit_fee' => 150,
            'is_available' => true,
            'rating' => 4.6,
        ]);

        $labScientist1 = Doctor::firstOrCreate(
            ['full_name' => 'Lab Scientist Nana Boateng'],
            [
            'specialization' => 'Medical Laboratory Science',
            'profession' => 'medical_laboratory_scientist',
            'qualification' => 'BSc MLS',
            'experience_years' => 7,
            'consultation_fee' => 70,
            'virtual_fee' => 60,
            'home_visit_fee' => 100,
            'is_available' => true,
            'rating' => 4.4,
        ]);

        // Associate demo doctors with healthcare centers so the
        // consultations hub can offer center → doctor → availability flow.
        $this->call(HealthcareCenterSeeder::class);

        // Create Vendors (idempotent)
        $vendor1 = Vendor::firstOrCreate(
            ['user_id' => $adminUser->id, 'store_name' => 'TechStore'],
            [
            'category' => 'electronics',
            'description' => 'Premium electronics retailer',
            'is_verified' => true,
            'rating' => 4.5,
        ]);

        $vendor2 = Vendor::firstOrCreate(
            ['user_id' => $cs->id, 'store_name' => 'FashionHub'],
            [
            'category' => 'clothing',
            'description' => 'Latest fashion trends',
            'is_verified' => true,
            'rating' => 4.3,
        ]);

        // Create Products (idempotent: skip if vendor already has products)
        $electronicsNames = ProductFactory::catalogNames('electronics');
        $existingElectronics = Product::where('vendor_id', $vendor1->id)->count();
        if ($existingElectronics < 20) {
            Product::factory()->count(20 - $existingElectronics)->sequence(
                fn ($sequence) => ['name' => $electronicsNames[($sequence->index + $existingElectronics) % count($electronicsNames)]],
            )->create([
                'vendor_id' => $vendor1->id,
                'category' => 'electronics',
            ]);
        }

        $clothingNames = ProductFactory::catalogNames('clothing');
        $existingClothing = Product::where('vendor_id', $vendor2->id)->count();
        if ($existingClothing < 15) {
            Product::factory()->count(15 - $existingClothing)->sequence(
                fn ($sequence) => ['name' => $clothingNames[($sequence->index + $existingClothing) % count($clothingNames)]],
            )->create([
                'vendor_id' => $vendor2->id,
                'category' => 'clothing',
            ]);
        }

        // Create Plans (idempotent)
        Plan::firstOrCreate(
            ['slug' => 'basic'],
            [
            'name' => 'Basic',
            'description' => 'Basic plan features',
            'price' => 9.99,
            'currency' => 'USD',
            'interval' => 'monthly',
            'features' => json_encode(['feature1', 'feature2']),
            'is_active' => true,
        ]);

        Plan::firstOrCreate(
            ['slug' => 'pro'],
            [
            'name' => 'Pro',
            'description' => 'Professional plan features',
            'price' => 29.99,
            'currency' => 'USD',
            'interval' => 'monthly',
            'features' => json_encode(['feature1', 'feature2', 'feature3', 'feature4']),
            'is_active' => true,
        ]);

        Plan::firstOrCreate(
            ['slug' => 'enterprise'],
            [
            'name' => 'Enterprise',
            'description' => 'Enterprise plan features',
            'price' => 99.99,
            'currency' => 'USD',
            'interval' => 'yearly',
            'features' => json_encode(['feature1', 'feature2', 'feature3', 'feature4', 'feature5', 'feature6']),
            'is_active' => true,
        ]);

        // Create Demo Users (skip if already enough demo users exist)
        $existingDemoCount = User::whereNotIn('email', [
            'super@everythingneed.com', 'admin@everythingneed.com', 'cs@everythingneed.com',
            'support@everythingneed.com', 'content@everythingneed.com', 'finance@everythingneed.com',
            'healthcare@everythingneed.com', 'learning@everythingneed.com', 'vendor@everythingneed.com',
            'moderator@everythingneed.com', 'category@everythingneed.com', 'user@everythingneed.com',
        ])->count();
        $demoUsersToCreate = max(0, 10 - $existingDemoCount);
        for ($i = 0; $i < $demoUsersToCreate; $i++) {
            $demoUser = User::factory()->create();
            UserRole::firstOrCreate(['user_id' => $demoUser->id, 'role' => 'user']);
        }

        // Seed feature flags
        $this->call(FeatureFlagSeeder::class);

        // Seed starter CMS content (pages, blog, banner, announcement)
        $this->call(CmsSeeder::class);

        // Seed starter no-code modules (W3: proves the dynamic plane live)
        $this->call(DynamicModuleSeeder::class);

        // Demo data for all modules
        $this->call(DemoDataSeeder::class);

        // Rename legacy lorem-faker product rows to the real demo catalogue
        // (design v3 imagery keys off these names).
        $this->call(DemoCatalogRefreshSeeder::class);

        // Test-artifact sweep: hides rows browser/e2e sessions left behind so
        // newest-first storefront queries keep showing real demo records,
        // and so the image passes below skip them. Idempotent.
        $this->call(TestDataArtifactSeeder::class);

        // Local product imagery (W1): replaces dead external image URLs
        // left by faker with GD-generated seed cards + media rows.
        $this->call(ProductImageSeeder::class);

        // Seed job seeker worker profiles
        $this->call(JobSeekersSeeder::class);

        // Seed task center demo tasks
        $this->call(TaskCenterSeeder::class);

        // Seed a demo chat conversation
        $this->call(MessagingSeeder::class);

        // Seed a demo support ticket so the new unified customer-service live
        // chat widget has prior conversation history for the demo customer.
        $this->call(SupportTicketSeeder::class);

        // Give the demo customers real workspace data (addresses, bookings,
        // applications, reviews, tickets and wallet activity) so their account
        // pages show content instead of only empty states.
        $this->call(CustomerWorkspaceDemoSeeder::class);

        // Seed the granular RBAC matrix
        $this->call(PermissionSeeder::class);

        // Seed starter public menus (header/footer/mobile/category/more)
        $this->call(NavigationSeeder::class);

        // Seed shipping rates (Standard/Express with free-over-threshold)
        $this->call(ShippingRateSeeder::class);

        // Give the marketplace_admin a real assigned category: server-side
        // scoping (approvals queue + dashboard) reads user_roles.category_id,
        // and an unassigned scope fails closed to an empty queue.
        $assignedCategoryId = DB::table('categories')
            ->orderBy('name')
            ->value('id');

        if ($assignedCategoryId) {
            DB::table('user_roles')
                ->where('user_id', $catAdmin->id)
                ->where('role', 'marketplace_admin')
                ->update(['category_id' => $assignedCategoryId]);
        }

        // Local access scaffolding (profiles + wallets; its ensureUser()
        // sets 'password' - runs before TestUsersSeeder so Password1 wins).
        $this->call(LocalAccessSeeder::class);

        // Canonical dev logins (Password1 + verified): MUST run last so its
        // passwords win over LocalAccessSeeder's 'password'. A fresh
        // `php artisan db:seed` therefore reproduces exactly the accounts the
        // runtime matrices and Playwright specs log in with.
        $this->call(TestUsersSeeder::class);

        // Pharmacy demo vertical (W4): catalogue top-up + one order per
        // lifecycle status for the canonical customer account. Runs after
        // TestUsersSeeder (needs customer@) and touches no credentials.
        $this->call(PharmacyDemoSeeder::class);

        // Jobs + work-market demo (W5): local job board (replaces the
        // foreign DemoDataSeeder rows) and seeker request/offer rows.
        $this->call(JobsDemoSeeder::class);
        $this->call(WorkMarketDemoSeeder::class);

        // Transport demo (W6): two local drivers + one ride per lifecycle
        // status for the canonical customer account.
        $this->call(TransportDemoSeeder::class);

        // Verticals demo (W10): needs requests + offers, a food order, a
        // building booking with real service workers, and an agriculture
        // farmer vendor.
        $this->call(VerticalsDemoSeeder::class);

        // Hotels demo (W11): reservations across the stay lifecycle
        // (confirmed, checked_in, cancelled) for the customer account.
        $this->call(HotelsDemoSeeder::class);

        // Learn demo (W12): a completed enrollment with a real
        // certificate, a partial enrollment, and a demo quiz attempt.
        $this->call(LearnDemoSeeder::class);

        // Learn free knowledge feed (gap 2): 81 approved video/text posts
        // (verified external videos + written guides) plus a live
        // moderation queue (pending/rejected/needs-information).
        $this->call(LearnFeedDemoSeeder::class);

        // Healthcare demo (W13): health tickets across the ticket
        // lifecycle (assigned, in_consultation, cancelled) + lab catalog.
        $this->call(HealthcareDemoSeeder::class);

        // Explicit weekly schedules for demo professionals. Without these
        // rows the availability engine correctly offers no slots.
        $this->call(HealthcareAvailabilitySeeder::class);

        // H-C aid / charity demo: community aid requests across the review
        // lifecycle (pending/approved/funded/rejected) with real donation rows.
        $this->call(HealthcareAidDemoSeeder::class);

        // H-B prescription lifecycle demo: active/expired/filled prescriptions
        // for the customer account, incl. one linked to a delivered order.
        $this->call(PrescriptionLifecycleSeeder::class);

        // Mega-phase M-1: service taxonomy (categories + subcategories +
        // icons) with demo services per root category; also re-links legacy
        // free-text service rows to the new taxonomy.
        $this->call(ServiceCategorySeeder::class);

        // Bridge the building project lane onto the services taxonomy so
        // Needs and fixed-price bookings share one trade vocabulary.
        $this->call(BuildingServicesTaxonomyBridgeSeeder::class);

        // Bridge the transportation project lane onto the transport services
        // taxonomy (passenger, moving, delivery, hire, freight).
        $this->call(TransportationTaxonomyBridgeSeeder::class);

        // Bridge the vehicle sales & services project lane onto the service
        // taxonomy (cars, trucks, buses, tractors, motorcycles, repairs, etc.).
        $this->call(VehicleSalesTaxonomyBridgeSeeder::class);
        $this->call(VehicleSalesSeeder::class);

        // Building Materials catalogue: live, purchasable material products
        // through the existing cart → checkout pipeline.
        $this->call(BuildingMaterialsSeeder::class);

        // Vertical catalogues: every building and transport vertical gets its
        // own providers, published listings and open requests, so
        // /needs/building-services and /needs/transportation roll up a
        // complete vertical instead of a single row.
        $this->call(BuildingServicesCatalogueSeeder::class);
        $this->call(TransportationCatalogueSeeder::class);

        // Full Flight Services vertical: airports, airlines, worldwide
        // schedules, fare families, seat maps, ancillaries, 45-day fare
        // calendar, live status, and real Needs listings/requests.
        $this->call(FlightServicesSeeder::class);

        // Category photo policy: a photo is optional almost everywhere, but
        // required for visual verticals. Must run after all taxonomy bridges.
        $this->call(NeedCategoryPhotoPolicySeeder::class);

        // Phase D demo-data coverage: a wallet for every user, vetted NEEDS
        // provider profiles (incl. verified KYC) and the full OTC/Rx/
        // Controlled medicine catalogue. Runs before the image pass so new
        // medicines get their placeholder cards in the same seed run.
        $this->call(DataCoverageSeeder::class);

        // Placeholder artwork for every other vertical (runs last so it
        // covers hotels/courses/needs/... created by the demo seeders above).
        $this->call(PlaceholderImageSeeder::class);

        // Home page builder (Home rebuild): admin-ordered storefront
        // sections + the products-per-batch setting. Idempotent.
        $this->call(HomePageSectionsSeeder::class);

        // Global geo catalog (tables + 2,000+ NG states/cities + 250 countries/states).
        $this->call(GeoSeeder::class);

        // Master prompt §8.1: ensure all required root service categories exist.
        $this->call(NeedCategoriesMasterSeeder::class);

        // Phase 16 merchandising: admin-owned quick-link icons, CMS side
        // banners and live flash-sale windows. Runs last so the demo deal
        // rows already exist. Idempotent.
        $this->call(HomeMerchandisingSeeder::class);
    }
}
