<?php

namespace Tests\Feature\Pharmacy;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Orders\Entities\MedicineOrder;
use Modules\Pharmacy\Entities\Prescription;
use Tests\TestCase;

/**
 * Pharmaceutical Services: customers can send a free-text medicine list
 * (with an optional prescription photo/PDF) without picking catalogue items.
 */
class MedicineRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_submit_medicine_requests(): void
    {
        $this->postJson('/api/pharmacy/medicine-requests', [
            'items' => [['name' => 'Paracetamol']],
        ])->assertUnauthorized();
    }

    public function test_customer_can_submit_a_medicine_list_without_a_file(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/pharmacy/medicine-requests', [
                'items' => [
                    ['name' => '  Paracetamol  ', 'quantity' => 2],
                    ['name' => 'Vitamin C'],
                ],
                'notes' => 'Please advise on dosage.',
                'delivery_address' => '12 Healing St',
            ])
            ->assertStatus(201);

        $response->assertJsonPath('data.status', 'pending');
        $response->assertJsonPath('data.total_amount', '0.00');
        $this->assertStringStartsWith('MED-', $response->json('data.order_number'));

        $prescription = Prescription::findOrFail($response->json('data.prescription_id'));
        $this->assertSame($user->id, $prescription->patient_id);
        $this->assertSame(Prescription::STATUS_PENDING_REVIEW, $prescription->status);
        $this->assertSame([
            ['name' => 'Paracetamol', 'quantity' => 2],
            ['name' => 'Vitamin C', 'quantity' => 1],
        ], $prescription->items);

        $this->assertDatabaseHas('medicine_orders', [
            'id' => $response->json('data.id'),
            'user_id' => $user->id,
            'prescription_id' => $prescription->id,
            'delivery_address' => '12 Healing St',
            'total_amount' => 0,
            'status' => 'pending',
        ]);
    }

    public function test_customer_can_attach_a_prescription_image_to_the_request(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->post('/api/pharmacy/medicine-requests', [
                'items' => [['name' => 'Amoxicillin', 'dosage' => '500mg']],
                'prescription' => UploadedFile::fake()->image('rx.jpg'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(201);

        $order = MedicineOrder::findOrFail($response->json('data.id'));
        $this->assertNotNull($order->prescription_url);
        Storage::disk('public')->assertExists($order->prescription_url);
        $this->assertSame('pending', $order->status);
    }

    public function test_items_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/pharmacy/medicine-requests', ['items' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/pharmacy/medicine-requests', [
                'items' => [['name' => '']],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.name');
    }
}
