<?php

namespace Tests\Feature\Needs;

use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedRequest;
use Tests\TestCase;

/**
 * Guided request creation: pricing coherence, structured location, timing
 * flags, and admin-mediated review before any public visibility.
 */
class NeedRequestCreationTest extends TestCase
{
    private function category(): NeedCategory
    {
        return NeedCategory::create([
            'name' => 'Cleaning',
            'slug' => 'cleaning-' . uniqid(),
            'icon' => 'sparkles',
            'color' => '#10B981',
        ]);
    }

    private function basePayload(NeedCategory $category): array
    {
        return [
            'title' => 'Deep clean 3-bedroom apartment',
            'description' => 'Full deep clean including windows.',
            'category_id' => $category->id,
        ];
    }

    public function test_pricing_basis_coherence_is_enforced(): void
    {
        $category = $this->category();
        $this->actingAsUser();

        // Fixed without an amount is meaningless.
        $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'fixed',
        ])->assertStatus(422);

        // Range needs both ends.
        $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'range',
            'budget_max' => 150,
        ])->assertStatus(422);

        // Quote/Unknown-budget modes stay budget-optional.
        $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'quote',
        ])->assertStatus(201);

        $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'range',
            'budget_min' => 80,
            'budget_max' => 150,
        ])->assertStatus(201);
    }

    public function test_creation_fields_persist(): void
    {
        $category = $this->category();
        $this->actingAsUser();

        $created = $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'hourly',
            'budget_min' => 10,
            'budget_max' => 25,
            'is_remote' => true,
            'state' => 'Lagos',
            'lga' => 'Ikeja',
            'city' => 'Ikeja GRA',
            'is_asap' => true,
            'preferred_time_window' => 'Weekdays after 5pm',
        ])->assertStatus(201);

        $request = NeedRequest::findOrFail($created->json('data.id'));
        $this->assertEquals('hourly', $request->pricing_basis);
        $this->assertTrue((bool) $request->is_remote);
        $this->assertEquals('Lagos', $request->state);
        $this->assertEquals('Ikeja', $request->lga);
        $this->assertTrue((bool) $request->is_asap);
        $this->assertEquals('Weekdays after 5pm', $request->preferred_time_window);
        $this->assertEquals(NeedRequest::VISIBILITY_REVIEW, $request->visibility);
    }

    public function test_requests_enter_private_review_until_a_moderator_publishes(): void
    {
        $category = $this->category();
        $owner = $this->actingAsUser();
        $stranger = $this->actingAsUser();

        $this->actingAs($owner, 'sanctum');
        $created = $this->postJson('/api/need-requests', $this->basePayload($category) + [
            'pricing_basis' => 'quote',
            'visibility' => 'invite_only',
            'invited_provider_ids' => [$stranger->id],
            'notes' => 'Private phone 0200000000',
            'city' => 'Ikeja GRA',
        ])->assertStatus(201);
        $requestId = $created->json('data.id');

        $this->assertEquals(
            NeedRequest::VISIBILITY_REVIEW,
            NeedRequest::findOrFail($requestId)->visibility,
        );

        $this->actingAs($stranger, 'sanctum');
        $this->getJson('/api/need-requests?scope=open')->assertOk()->assertJsonMissing(['id' => $requestId]);
        $this->getJson("/api/need-requests/{$requestId}")->assertStatus(403);
        $this->postJson("/api/need-requests/{$requestId}/offers", [
            'price' => 100,
            'message' => 'Let me in.',
        ])->assertStatus(422);
    }
}
