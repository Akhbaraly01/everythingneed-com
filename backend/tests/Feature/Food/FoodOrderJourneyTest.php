<?php

namespace Tests\Feature\Food;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Food\Entities\FoodOrder;
use Modules\Food\Entities\MenuItem;
use Modules\Food\Entities\Restaurant;
use Tests\TestCase;

/**
 * Plan 012 (food journey): the delivery phone and the order notes used to be
 * accepted and then dropped, and the order detail endpoint returned no line
 * items, so the tracker could never show what was ordered.
 */
class FoodOrderJourneyTest extends TestCase
{
    use RefreshDatabase;

    private function restaurantWithMenu(): array
    {
        $restaurant = Restaurant::create([
            'name' => 'Plan 012 Kitchen',
            'cuisine_type' => 'local',
            'address' => '12 Food St',
            'city' => 'Accra',
            'is_active' => true,
        ]);

        $item = MenuItem::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Jollof Rice',
            'price' => 22.50,
            'category' => 'mains',
            'is_available' => true,
        ]);

        return [$restaurant, $item];
    }

    public function test_the_delivery_phone_and_notes_are_persisted(): void
    {
        $user = User::factory()->create();
        [$restaurant, $item] = $this->restaurantWithMenu();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
            'delivery_address' => '5 Independence Ave',
            'phone' => '+233 20 000 0000',
            'notes' => 'Ring the bell twice.',
        ])->assertStatus(201);

        $order = FoodOrder::findOrFail($response->json('data.id'));
        $this->assertSame('+233 20 000 0000', $order->phone);
        $this->assertSame('Ring the bell twice.', $order->notes);
        $this->assertSame('5 Independence Ave', $order->delivery_address);
    }

    public function test_the_order_detail_returns_the_line_items_with_their_names(): void
    {
        $user = User::factory()->create();
        [$restaurant, $item] = $this->restaurantWithMenu();

        $placed = $this->actingAs($user, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [[
                'menu_item_id' => $item->id,
                'quantity' => 2,
                'special_instructions' => 'Extra spicy',
            ]],
            'delivery_address' => '5 Independence Ave',
            'phone' => '+233 20 000 0000',
        ])->assertStatus(201);

        $detail = $this->actingAs($user, 'sanctum')->getJson('/api/food/orders/'.$placed->json('data.id'))
            ->assertStatus(200);

        $this->assertSame('Jollof Rice', $detail->json('data.items.0.menu_item.name'));
        $this->assertSame(2, $detail->json('data.items.0.quantity'));
        $this->assertSame('Extra spicy', $detail->json('data.items.0.special_instructions'));
        $this->assertSame('+233 20 000 0000', $detail->json('data.phone'));
        $this->assertSame('45.00', $detail->json('data.total_amount'));
    }

    public function test_another_customers_food_order_is_not_readable(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        [$restaurant, $item] = $this->restaurantWithMenu();

        $placed = $this->actingAs($owner, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            'delivery_address' => '5 Independence Ave',
        ])->assertStatus(201);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/food/orders/'.$placed->json('data.id'))
            ->assertStatus(404);
    }

    public function test_a_scheduled_slot_inside_the_hour_is_rejected(): void
    {
        $user = User::factory()->create();
        [$restaurant, $item] = $this->restaurantWithMenu();

        $this->actingAs($user, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            'delivery_address' => '5 Independence Ave',
            'scheduled_for' => now()->addMinutes(30)->toIso8601String(),
        ])->assertStatus(422)->assertJsonValidationErrors(['scheduled_for']);

        $this->assertSame(0, FoodOrder::count());
    }

    public function test_a_scheduled_slot_in_the_next_hours_is_accepted(): void
    {
        $user = User::factory()->create();
        [$restaurant, $item] = $this->restaurantWithMenu();

        $this->actingAs($user, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            'delivery_address' => '5 Independence Ave',
            'scheduled_for' => now()->addHours(3)->toIso8601String(),
        ])->assertStatus(201);

        $this->assertSame(1, FoodOrder::count());
    }

    public function test_a_deactivated_restaurant_is_hidden_from_the_public(): void
    {
        [$restaurant, $item] = $this->restaurantWithMenu();
        $restaurant->update(['is_active' => false]);

        $this->getJson("/api/restaurants/{$restaurant->id}")->assertStatus(404);
        $this->getJson("/api/restaurants/{$restaurant->id}/menu")->assertStatus(404);

        // The owner still sees their own restaurant.
        $owner = User::factory()->create();
        $restaurant->update(['user_id' => $owner->id]);
        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/restaurants/{$restaurant->id}")
            ->assertStatus(200);
    }

    public function test_a_suspended_account_cannot_order_food(): void
    {
        $user = User::factory()->create(['suspended_at' => now()]);
        [$restaurant, $item] = $this->restaurantWithMenu();

        $this->actingAs($user, 'sanctum')->postJson('/api/food/orders', [
            'restaurant_id' => $restaurant->id,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            'delivery_address' => '5 Independence Ave',
        ])->assertStatus(403);

        $this->assertSame(0, FoodOrder::count());
    }
}
