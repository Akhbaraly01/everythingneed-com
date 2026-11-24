<?php

namespace Tests\Feature\Pharmacy;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\Pharmacy\Entities\Medicine;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Req 30 — regulatory classification (OTC / Rx / Controlled) and the
 * backward-compatible bridge from the legacy `requires_prescription` flag.
 */
class MedicineClassificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Cache::forget('rbac.matrix');
    }

    private function medicine(array $overrides = []): Medicine
    {
        return Medicine::create(array_merge([
            'name' => 'Test Medicine',
            'category' => 'painkillers',
            'price' => 10.00,
            'stock_quantity' => 20,
        ], $overrides));
    }

    #[Test]
    public function model_derives_prescription_flag_from_the_classification(): void
    {
        $otc = $this->medicine(['name' => 'OTC Item', 'classification' => Medicine::CLASSIFICATION_OTC]);
        $rx = $this->medicine(['name' => 'Rx Item', 'classification' => Medicine::CLASSIFICATION_RX]);
        $controlled = $this->medicine(['name' => 'Controlled Item', 'classification' => Medicine::CLASSIFICATION_CONTROLLED]);

        self::assertFalse((bool) $otc->requires_prescription);
        self::assertTrue((bool) $rx->requires_prescription);
        self::assertTrue((bool) $controlled->requires_prescription);
        self::assertSame(
            ['OTC', 'Rx', 'Controlled'],
            array_keys(Medicine::classificationOptions()),
        );
    }

    #[Test]
    public function public_catalogue_filters_by_classification(): void
    {
        $this->medicine(['name' => 'OTC Item', 'classification' => Medicine::CLASSIFICATION_OTC]);
        $this->medicine(['name' => 'Rx Item', 'classification' => Medicine::CLASSIFICATION_RX]);
        $this->medicine(['name' => 'Controlled Item', 'classification' => Medicine::CLASSIFICATION_CONTROLLED]);

        $response = $this->getJson('/api/medicines?classification=Controlled')->assertOk();

        $names = collect($response->json('data'))->pluck('name')->all();
        self::assertSame(['Controlled Item'], $names);
    }

    #[Test]
    public function legacy_boolean_only_create_derives_an_rx_tier(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/medicines', [
            'name' => 'Legacy Rx',
            'category' => 'antibiotics',
            'price' => 12.00,
            'requires_prescription' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.classification', 'Rx')
            ->assertJsonPath('data.requires_prescription', true);

        $this->assertDatabaseHas('medicines', [
            'name' => 'Legacy Rx',
            'classification' => 'Rx',
            'requires_prescription' => true,
        ]);
    }

    #[Test]
    public function boolean_only_edit_is_not_reset_by_the_tier_hook(): void
    {
        $this->actingAsAdmin();
        $medicine = $this->medicine(['name' => 'Editable', 'classification' => Medicine::CLASSIFICATION_OTC]);

        // Regression: before normalizeClassification() the model's saving
        // hook saw the unchanged OTC tier and silently cleared the boolean.
        $this->putJson("/api/medicines/{$medicine->id}", [
            'requires_prescription' => true,
        ])->assertOk()
            ->assertJsonPath('data.classification', 'Rx')
            ->assertJsonPath('data.requires_prescription', true);

        $this->putJson("/api/medicines/{$medicine->id}", [
            'requires_prescription' => false,
        ])->assertOk()
            ->assertJsonPath('data.classification', 'OTC')
            ->assertJsonPath('data.requires_prescription', false);
    }

    #[Test]
    public function a_controlled_substance_cannot_be_downgraded_by_a_boolean_only_edit(): void
    {
        $this->actingAsAdmin();
        $medicine = $this->medicine([
            'name' => 'Controlled Item',
            'classification' => Medicine::CLASSIFICATION_CONTROLLED,
        ]);

        $this->putJson("/api/medicines/{$medicine->id}", [
            'requires_prescription' => false,
        ])->assertOk()
            ->assertJsonPath('data.classification', 'Controlled')
            ->assertJsonPath('data.requires_prescription', true);
    }

    #[Test]
    public function active_ingredient_is_persisted_through_the_api(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/medicines', [
            'name' => 'Ingredient Item',
            'category' => 'vitamins',
            'price' => 5.00,
            'classification' => 'OTC',
            'active_ingredient' => 'Cholecalciferol',
        ])->assertStatus(201)
            ->assertJsonPath('data.active_ingredient', 'Cholecalciferol');

        $this->assertDatabaseHas('medicines', [
            'name' => 'Ingredient Item',
            'active_ingredient' => 'Cholecalciferol',
        ]);
    }

    #[Test]
    public function invalid_classification_is_rejected(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/medicines', [
            'name' => 'Bad Tier',
            'category' => 'other',
            'price' => 1.00,
            'classification' => 'Unregulated',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('classification');
    }
}
