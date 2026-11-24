<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Needs\Entities\NeedProviderProfile;
use Modules\Pharmacy\Entities\Medicine;

/**
 * Phase D — demo data coverage closure (master audit gaps D-1 … D-3).
 *
 * The runtime code paths for provider vetting, wallets and medicine
 * classification all existed, but a fresh `db:seed` left their tables
 * empty, so the corresponding screens looked unimplemented:
 *
 *   D-1  need_provider_profiles: 0 rows → the provider directory, verified
 *        category eligibility, availability toggle and admin verification
 *        queue had nothing to resolve to.
 *   D-2  wallets: 3 rows out of ~86 users → wallet pages 404 for almost
 *        every demo account even though WalletService::getWallet() creates
 *        one lazily.
 *   D-3  medicines: 15 rows, only OTC/Rx → the new `classification` column
 *        never showed a Controlled tier, and `active_ingredient` was empty.
 *
 * Everything here is idempotent: firstOrCreate / guarded inserts / null-only
 * backfills. Re-running `php artisan db:seed` must be a no-op. This seeder
 * only touches local/testing demo data — never credentials (those belong to
 * TestUsersSeeder, which still runs before it).
 */
class DataCoverageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('DataCoverageSeeder refuses to run outside local/testing.');

            return;
        }

        $this->ensureWallets();
        $this->ensureProviderProfiles();
        $this->ensureMedicineClassification();
    }

    /**
     * D-2: every active demo user gets a zero-balance wallet. Mirrors
     * Modules\Wallet\Services\WalletService::getWallet() so the seed matches
     * what runtime lazily creates.
     */
    private function ensureWallets(): void
    {
        $currency = \Core\Support\Currencies::default();

        foreach (User::query()->pluck('id') as $userId) {
            Wallet::query()->firstOrCreate(
                ['user_id' => $userId],
                ['balance' => 0, 'currency' => $currency],
            );
        }
    }

    /**
     * D-1: give the real offer authors a vetted profile first, then a spread
     * of funnel states so the admin verification queue, provider directory,
     * trial boundary and pause switch all have visible demo rows.
     */
    private function ensureProviderProfiles(): void
    {
        // Offer authors must be approved, otherwise seeded offers belong to
        // providers the directory refuses to display.
        $offerAuthors = DB::table('need_offers')
            ->whereNotNull('provider_id')
            ->distinct()
            ->pluck('provider_id')
            ->filter()
            ->values()
            ->all();

        // Additional non-admin accounts, so the funnel has enough rows to
        // paginate without touching any privileged account.
        $extra = DB::table('users')
            ->whereNull('deleted_at')
            ->whereNotIn('id', $offerAuthors)
            ->whereIn('id', function ($query) {
                $query->select('user_id')->from('user_roles')->where('role', 'user');
            })
            ->orderBy('created_at')
            ->limit(9)
            ->pluck('id')
            ->all();

        $userIds = array_values(array_unique(array_merge($offerAuthors, $extra)));
        if ($userIds === []) {
            return;
        }

        $categoryIds = DB::table('need_categories')
            ->orderBy('name')
            ->limit(6)
            ->pluck('id')
            ->all();

        $verifiedCategoryIds = DB::table('need_categories')
            ->where('requires_verified_provider', true)
            ->orderBy('name')
            ->pluck('id')
            ->all();

        $reviewerId = User::query()
            ->where('email', 'category@everythingneed.com')
            ->value('id');

        $plan = [
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, false], // paused-provider demo
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_APPROVED, true],
            [NeedProviderProfile::STATUS_TRIAL, true],
            [NeedProviderProfile::STATUS_SUBMITTED, true],
            [NeedProviderProfile::STATUS_DRAFT, true],
            [NeedProviderProfile::STATUS_SUSPENDED, false],
        ];

        $specialisms = [
            'Home cleaning and deep-clean services',
            'Electrical installation and maintenance',
            'Plumbing, tiling and bathroom fitting',
            'Passenger transport and airport transfers',
            'Tutoring and exam preparation',
            'Event planning and on-site coordination',
            'Building materials supply and delivery',
            'Moving, packing and relocation',
            'IT support and device repair',
            'Architectural design and floor plans',
            'Renovation and emergency repairs',
            'General handyman and property care',
        ];

        foreach ($userIds as $index => $userId) {
            [$status, $isAvailable] = $plan[$index % count($plan)];
            $user = User::query()->find($userId);
            $displayName = trim((string) ($user?->name ?? '')) ?: 'Service Provider';
            $isApproved = $status === NeedProviderProfile::STATUS_APPROVED;

            $categories = $isApproved
                ? array_values(array_unique(array_merge($categoryIds, array_slice($verifiedCategoryIds, 0, 2))))
                : array_slice($categoryIds, 0, 3);

            $attributes = [
                'display_name' => $displayName,
                'bio' => $specialisms[$index % count($specialisms)]
                    .'. Verified local professional on EverythingNeed.',
                'category_ids' => $categories,
                'service_areas' => ['Accra', 'Lagos', 'Nairobi'],
                'qualifications' => [
                    'Trade certification',
                    '5+ years field experience',
                    'Identity verified',
                ],
                'evidence_urls' => [],
                'status' => $status,
                'is_available' => $isAvailable,
                'review_note' => $isApproved
                    ? 'Documents and work history verified.'
                    : ($status === NeedProviderProfile::STATUS_SUSPENDED
                        ? 'Suspended pending a dispute review.'
                        : null),
                'reviewed_by' => $isApproved || $status === NeedProviderProfile::STATUS_SUSPENDED ? $reviewerId : null,
                'reviewed_at' => $isApproved || $status === NeedProviderProfile::STATUS_SUSPENDED ? now() : null,
                'trial_started_at' => $status === NeedProviderProfile::STATUS_TRIAL ? now()->subDays(4) : null,
            ];

            NeedProviderProfile::query()->firstOrCreate(['user_id' => $userId], $attributes);

            // Approved providers also need a verified KYC identity before
            // they are eligible for verification-demanding categories
            // (NeedProviderProfile::isEligible reads KycGate). Seed only the
            // missing ones — an existing KYC row is never overwritten.
            if ($isApproved) {
                $this->ensureVerifiedKyc($userId, $displayName);
            }
        }
    }

    private function ensureVerifiedKyc(string $userId, string $fullName): void
    {
        $exists = DB::table('kyc_verifications')
            ->where('user_id', $userId)
            ->whereIn('status', ['approved', 'verified'])
            ->exists();

        if ($exists) {
            return;
        }

        $now = now();

        DB::table('kyc_verifications')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'status' => 'approved',
            'document_type' => 'national_id',
            'document_number' => 'DEMO-'.strtoupper(Str::substr($userId, 0, 8)),
            'rejection_reason' => null,
            'submitted_at' => $now->copy()->subDays(10),
            'reviewed_at' => $now->copy()->subDays(9),
            'reviewed_by' => null,
            'created_at' => $now->copy()->subDays(10),
            'updated_at' => $now,
            'deleted_at' => null,
            'full_name' => $fullName,
            'date_of_birth' => '1990-01-01',
            'nationality' => 'NG',
            'address' => 'Demo verification address',
            'id_expiry_date' => null,
            'attempts' => 1,
            'verified_at' => $now->copy()->subDays(9),
            'disk' => 'public',
        ]);
    }

    /**
     * D-3: backfill the new regulatory columns and widen the catalogue so
     * all three classification tiers are representable in the storefront.
     */
    private function ensureMedicineClassification(): void
    {
        // Devices have no active ingredient: only derive from generic_name.
        DB::table('medicines')
            ->whereNull('deleted_at')
            ->whereNull('active_ingredient')
            ->whereNotNull('generic_name')
            ->update(['active_ingredient' => DB::raw('generic_name'), 'updated_at' => now()]);

        // Any legacy row still sitting on the default OTC but flagged as
        // prescription-only is normalised to Rx (keeps the new column and
        // the legacy boolean honest).
        DB::table('medicines')
            ->whereNull('deleted_at')
            ->where('classification', Medicine::CLASSIFICATION_OTC)
            ->where('requires_prescription', true)
            ->update(['classification' => Medicine::CLASSIFICATION_RX, 'updated_at' => now()]);

        $catalogue = [
            // Controlled substances — the tier that had no demo rows at all.
            ['Codeine Cough Syrup', 'Codeine Phosphate', 'Codeine Phosphate', 'Pain Relief', 'Controlled cough suppressant; dispensed only against a verified prescription.', 18.50, Medicine::CLASSIFICATION_CONTROLLED, 45, 'syrup', '10mg/5ml', 'MediCare'],
            ['Diazepam Tablets', 'Diazepam', 'Diazepam', 'Mental Health', 'Controlled anxiolytic under strict dispensing limits.', 22.00, Medicine::CLASSIFICATION_CONTROLLED, 30, 'tablets', '5mg', 'NeuroPharm'],
            ['Tramadol Capsules', 'Tramadol HCl', 'Tramadol Hydrochloride', 'Pain Relief', 'Controlled opioid analgesic for moderate pain.', 24.99, Medicine::CLASSIFICATION_CONTROLLED, 25, 'capsules', '50mg', 'PainRelief Labs'],

            // Prescription-only.
            ['Amlodipine', 'Amlodipine Besylate', 'Amlodipine Besylate', 'Hypertension', 'Calcium-channel blocker for blood pressure control.', 10.75, Medicine::CLASSIFICATION_RX, 120, 'tablets', '5mg', 'CardioMed'],
            ['Azithromycin', 'Azithromycin', 'Azithromycin Dihydrate', 'Antibiotics', 'Macrolide antibiotic; full course required.', 14.25, Medicine::CLASSIFICATION_RX, 85, 'tablets', '500mg', 'MediCare'],
            ['Atorvastatin', 'Atorvastatin Calcium', 'Atorvastatin Calcium', 'Cholesterol', 'Statin for cholesterol management.', 16.50, Medicine::CLASSIFICATION_RX, 95, 'tablets', '20mg', 'CardioMed'],
            ['Insulin Glargine', 'Insulin Glargine', 'Insulin Glargine', 'Diabetes', 'Long-acting basal insulin pen.', 38.00, Medicine::CLASSIFICATION_RX, 40, 'injection', '100IU/ml', 'GlucoCare'],

            // Over-the-counter / general wellness.
            ['Oral Rehydration Salts', 'ORS', 'Sodium Chloride + Glucose', 'Digestive Health', 'WHO-formula electrolyte replacement sachets.', 2.99, Medicine::CLASSIFICATION_OTC, 400, 'sachet', '20.5g', 'SafeCare'],
            ['Vitamin D3', 'Cholecalciferol', 'Cholecalciferol', 'Vitamins', 'Daily bone and immune support.', 7.99, Medicine::CLASSIFICATION_OTC, 260, 'tablets', '1000IU', 'HealthPlus'],
            ['Folic Acid', 'Folic Acid', 'Folic Acid', 'Vitamins', 'Prenatal and anaemia support.', 5.25, Medicine::CLASSIFICATION_OTC, 220, 'tablets', '400mcg', 'HealthPlus'],
            ['Magnesium Tablets', 'Magnesium Citrate', 'Magnesium Citrate', 'Vitamins', 'Muscle and nerve function support.', 8.75, Medicine::CLASSIFICATION_OTC, 175, 'tablets', '200mg', 'HealthPlus'],
            ['Sunscreen SPF 50', null, null, 'Skin Care', 'Broad-spectrum UVA/UVB protection.', 12.50, Medicine::CLASSIFICATION_OTC, 140, 'cream', '50+', 'TenderTot'],
            ['Digital Thermometer', null, null, 'First Aid', 'Fast-read clinical digital thermometer.', 9.25, Medicine::CLASSIFICATION_OTC, 110, 'device', null, 'SafeCare'],
        ];

        foreach ($catalogue as [$name, $generic, $ingredient, $category, $description, $price, $classification, $stock, $form, $strength, $maker]) {
            Medicine::query()->firstOrCreate(
                ['name' => $name],
                [
                    'generic_name' => $generic,
                    'active_ingredient' => $ingredient,
                    'category' => $category,
                    'description' => $description,
                    'price' => $price,
                    'classification' => $classification,
                    'stock_quantity' => $stock,
                    'dosage_form' => $form,
                    'strength' => $strength,
                    'manufacturer' => $maker,
                ],
            );
        }
    }
}
