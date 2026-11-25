<?php

namespace Tests\Feature\Pharmacy;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Pharmacy\Entities\Medicine;
use Modules\Pharmacy\Entities\Prescription;
use Tests\TestCase;

/**
 * Audit: prescription review + Rx ordering gate.
 *
 * A bare upload or a free-text request is only a pending review. The Rx gate
 * requires ONE verified (active), unexpired prescription whose items actually
 * cover every requested Rx/Controlled medicine name. OTC stays orderable and
 * is never dropped from a prescription-assisted order.
 */
class PrescriptionVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function rxMedicine(string $name, array $overrides = []): Medicine
    {
        return Medicine::create(array_merge([
            'name' => $name,
            'generic_name' => $name,
            'category' => 'Antibiotics',
            'price' => 12.99,
            'classification' => Medicine::CLASSIFICATION_RX,
            'stock_quantity' => 50,
        ], $overrides));
    }

    private function otcMedicine(string $name): Medicine
    {
        return Medicine::create([
            'name' => $name,
            'generic_name' => $name,
            'category' => 'Analgesics',
            'price' => 3.50,
            'classification' => Medicine::CLASSIFICATION_OTC,
            'stock_quantity' => 50,
        ]);
    }

    private function prescription(User $patient, array $items, array $overrides = []): Prescription
    {
        return Prescription::create(array_merge([
            'code' => 'RX-'.Str::upper(Str::random(10)),
            'patient_id' => $patient->id,
            'items' => $items,
            'status' => Prescription::STATUS_PENDING_REVIEW,
            'expires_at' => now()->addDays(30),
        ], $overrides));
    }

    private function cartOrder(User $patient, Medicine $medicine): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($patient, 'sanctum')->postJson('/api/pharmacy/orders', [
            'items' => [['medicine_id' => $medicine->id, 'quantity' => 1]],
        ]);
    }

    public function test_bare_upload_cannot_unlock_rx_and_stays_pending_review(): void
    {
        Storage::fake('public');
        $patient = $this->createUser();
        $medicine = $this->rxMedicine('Amoxicillin');

        $upload = $this->actingAs($patient, 'sanctum')
            ->post('/api/pharmacy/prescriptions', [
                'prescription' => UploadedFile::fake()->image('rx.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $prescription = Prescription::findOrFail($upload->json('data.prescription_id'));
        $this->assertSame(Prescription::STATUS_PENDING_REVIEW, $prescription->status);
        $this->assertNull($prescription->verified_at);
        $this->assertNull($prescription->verified_by);

        $this->cartOrder($patient, $medicine)
            ->assertStatus(422)
            ->assertJsonPath('message', 'A verified, unexpired prescription covering all prescription medicines is required');

        $this->assertDatabaseCount('medicine_order_items', 0);
        $this->assertSame(50, $medicine->fresh()->stock_quantity);
    }

    public function test_free_text_medicine_request_stays_pending_review_and_cannot_unlock_rx(): void
    {
        $patient = $this->createUser();
        $medicine = $this->rxMedicine('Amoxicillin');

        $request = $this->actingAs($patient, 'sanctum')
            ->postJson('/api/pharmacy/medicine-requests', [
                'items' => [['name' => 'Amoxicillin', 'quantity' => 2]],
            ])
            ->assertStatus(201);

        $prescription = Prescription::findOrFail($request->json('data.prescription_id'));
        $this->assertSame(Prescription::STATUS_PENDING_REVIEW, $prescription->status);
        $this->assertSame([['name' => 'Amoxicillin', 'quantity' => 2]], $prescription->items);

        $this->cartOrder($patient, $medicine)->assertStatus(422);
        $this->assertDatabaseCount('medicine_order_items', 0);
    }

    public function test_verified_matching_prescription_unlocks_rx(): void
    {
        $patient = $this->createUser();
        $admin = $this->createAdmin();
        $medicine = $this->rxMedicine('Amoxicillin');
        $rx = $this->prescription($patient, [['name' => 'Amoxicillin']]);

        $this->cartOrder($patient, $medicine)->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/pharmacy/prescriptions/{$rx->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.status', Prescription::STATUS_ACTIVE);

        $this->assertSame(Prescription::STATUS_ACTIVE, $rx->fresh()->status);
        $this->assertNotNull($rx->fresh()->verified_at);
        $this->assertSame($admin->id, $rx->fresh()->verified_by);

        $this->cartOrder($patient, $medicine)->assertStatus(201);
        $this->assertSame(49, $medicine->fresh()->stock_quantity);
        $this->assertDatabaseHas('medicine_order_items', ['medicine_id' => $medicine->id]);
    }

    public function test_expired_prescription_is_blocked_even_when_verified(): void
    {
        $patient = $this->createUser();
        $medicine = $this->rxMedicine('Amoxicillin');
        $this->prescription($patient, [['name' => 'Amoxicillin']], [
            'status' => Prescription::STATUS_ACTIVE,
            'verified_at' => now()->subDays(60),
            'expires_at' => now()->subDay(),
        ]);

        $this->cartOrder($patient, $medicine)
            ->assertStatus(422)
            ->assertJsonPath('message', 'A verified, unexpired prescription covering all prescription medicines is required');

        $this->assertDatabaseCount('medicine_order_items', 0);
    }

    public function test_gate_requires_matching_names_and_normalizes_case_and_whitespace(): void
    {
        $patient = $this->createUser();
        $other = $this->rxMedicine('Insulin');
        $wanted = $this->rxMedicine('Amoxicillin');
        $rx = $this->prescription($patient, [['name' => 'Insulin']], [
            'status' => Prescription::STATUS_ACTIVE,
        ]);

        // A verified, unexpired prescription for a DIFFERENT drug is not enough.
        $this->cartOrder($patient, $wanted)->assertStatus(422);
        $this->assertSame(50, $other->fresh()->stock_quantity);

        // Case and surrounding/extra whitespace must not defeat coverage.
        $rx->update(['items' => [['name' => "  aMoXiCiLLiN\t"]]]);

        $this->cartOrder($patient, $wanted)->assertStatus(201);
        $this->assertSame(49, $wanted->fresh()->stock_quantity);
    }

    public function test_controlled_medicine_requires_the_same_verified_coverage(): void
    {
        $patient = $this->createUser();
        $controlled = $this->rxMedicine('Morphine', [
            'classification' => Medicine::CLASSIFICATION_CONTROLLED,
        ]);

        $this->assertTrue((bool) $controlled->fresh()->requires_prescription);
        $this->cartOrder($patient, $controlled)->assertStatus(422);

        $this->prescription($patient, [['name' => 'Morphine']], [
            'status' => Prescription::STATUS_ACTIVE,
        ]);

        $this->cartOrder($patient, $controlled)->assertStatus(201);
    }

    public function test_otc_items_are_not_dropped_from_prescription_assisted_order(): void
    {
        $patient = $this->createUser();
        $rxMedicine = $this->rxMedicine('Amoxicillin');
        $otcMedicine = $this->otcMedicine('Paracetamol');
        $rx = $this->prescription($patient, [['name' => 'Amoxicillin']], [
            'status' => Prescription::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($patient, 'sanctum')
            ->postJson("/api/prescriptions/{$rx->id}/order", [
                'items' => [
                    ['name' => 'Amoxicillin', 'quantity' => 2],
                    ['name' => 'Paracetamol', 'quantity' => 3],
                ],
            ])
            ->assertStatus(201);

        $this->assertSame(
            ['Amoxicillin', 'Paracetamol'],
            collect($response->json('matched'))->pluck('name')->all(),
        );
        $this->assertSame([], $response->json('unmatched'));
        $this->assertDatabaseCount('medicine_order_items', 2);
        $this->assertSame(48, $rxMedicine->fresh()->stock_quantity);
        $this->assertSame(47, $otcMedicine->fresh()->stock_quantity);
    }

    public function test_uncovered_rx_item_in_prescription_order_is_rejected(): void
    {
        $patient = $this->createUser();
        $this->rxMedicine('Amoxicillin');
        $rx = $this->prescription($patient, [['name' => 'Insulin']], [
            'status' => Prescription::STATUS_ACTIVE,
        ]);

        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/prescriptions/{$rx->id}/order", [
                'items' => [['name' => 'Amoxicillin', 'quantity' => 1]],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Prescription does not cover Amoxicillin');

        $this->assertDatabaseCount('medicine_orders', 0);
    }

    public function test_non_staff_cannot_verify_and_pending_review_cannot_be_ordered(): void
    {
        $patient = $this->createUser();
        $rx = $this->prescription($patient, [['name' => 'Amoxicillin']]);

        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/prescriptions/{$rx->id}/order", [
                'items' => [['name' => 'Amoxicillin']],
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Only active prescriptions can be ordered');

        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/admin/pharmacy/prescriptions/{$rx->id}/verify")
            ->assertStatus(403);

        $this->assertSame(Prescription::STATUS_PENDING_REVIEW, $rx->fresh()->status);
    }
}
