<?php

namespace Tests\Feature\Needs;

use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedProviderProfile;
use Tests\TestCase;

/**
 * Provider directory: the invite picker may only advertise bookable
 * providers, never suspended accounts or reviewer-only evidence.
 */
class NeedProviderDirectoryTest extends TestCase
{
    private function category(string $name = 'Cleaning'): NeedCategory
    {
        return NeedCategory::create([
            'name' => $name,
            'slug' => strtolower($name).'-'.uniqid(),
            'icon' => 'sparkles',
            'color' => '#10B981',
        ]);
    }

    private function profile(string $userId, array $attributes = []): NeedProviderProfile
    {
        return NeedProviderProfile::create(array_merge([
            'user_id' => $userId,
            'display_name' => 'Provider '.substr($userId, 0, 8),
            'status' => NeedProviderProfile::STATUS_APPROVED,
            'is_available' => true,
            'category_ids' => [],
            'service_areas' => [],
        ], $attributes));
    }

    public function test_directory_lists_only_approved_available_providers(): void
    {
        $caller = $this->actingAsUser();

        $approved = $this->createUser();
        $paused = $this->createUser();
        $submitted = $this->createUser();
        $suspended = $this->createUser();

        $this->profile($approved->id, ['display_name' => 'Approved Ada']);
        $this->profile($paused->id, ['display_name' => 'Paused Pat', 'is_available' => false]);
        $this->profile($submitted->id, [
            'display_name' => 'Submitted Sam',
            'status' => NeedProviderProfile::STATUS_SUBMITTED,
        ]);
        $this->profile($suspended->id, [
            'display_name' => 'Suspended Sue',
            'status' => NeedProviderProfile::STATUS_SUSPENDED,
        ]);

        $response = $this->getJson('/api/need-providers')->assertOk();

        $response->assertJsonFragment(['user_id' => $approved->id, 'display_name' => 'Approved Ada']);
        $response->assertJsonMissing(['user_id' => $paused->id]);
        $response->assertJsonMissing(['user_id' => $submitted->id]);
        $response->assertJsonMissing(['user_id' => $suspended->id]);
        $response->assertJsonMissing(['user_id' => $caller->id]);
    }

    public function test_directory_searches_names_and_filters_by_category(): void
    {
        $this->actingAsUser();
        $category = $this->category();
        $otherCategory = $this->category('Plumbing');

        $alice = $this->createUser();
        $bob = $this->createUser();
        $generalist = $this->createUser();

        $this->profile($alice->id, [
            'display_name' => 'Alice Expert',
            'bio' => 'Deep cleaning specialist',
            'category_ids' => [$category->id],
        ]);
        $this->profile($bob->id, [
            'display_name' => 'Bob Builder',
            'bio' => 'General repairs',
            'category_ids' => [$otherCategory->id],
        ]);
        $this->profile($generalist->id, [
            'display_name' => 'Gina Generalist',
            'category_ids' => [],
        ]);

        $this->getJson('/api/need-providers?q=alice')
            ->assertOk()
            ->assertJsonFragment(['user_id' => $alice->id])
            ->assertJsonMissing(['user_id' => $bob->id]);

        $this->getJson('/api/need-providers?category_id='.$category->id)
            ->assertOk()
            ->assertJsonFragment(['user_id' => $alice->id])
            ->assertJsonFragment(['user_id' => $generalist->id])
            ->assertJsonMissing(['user_id' => $bob->id]);
    }

    public function test_ids_resolve_paused_providers_but_never_suspended(): void
    {
        $this->actingAsUser();

        $paused = $this->createUser();
        $suspended = $this->createUser();
        $this->profile($paused->id, [
            'display_name' => 'Paused Pat',
            'is_available' => false,
        ]);
        $this->profile($suspended->id, [
            'display_name' => 'Suspended Sue',
            'status' => NeedProviderProfile::STATUS_SUSPENDED,
        ]);

        $response = $this->getJson('/api/need-providers?ids='.$paused->id.','.$suspended->id)
            ->assertOk()
            ->assertJsonFragment(['user_id' => $paused->id, 'is_available' => false]);

        $response->assertJsonMissing(['user_id' => $suspended->id]);
    }

    public function test_directory_requires_authentication(): void
    {
        $this->getJson('/api/need-providers')->assertStatus(401);
        $this->get('/needs/providers')->assertRedirect('/login');
    }

    public function test_directory_page_renders_for_authenticated_users(): void
    {
        $this->actingAsUser();

        $this->get('/needs/providers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('needs/Providers'));
    }

    public function test_saving_providers_is_scoped_and_suspension_hides_details(): void
    {
        $caller = $this->actingAsUser();
        $provider = $this->createUser();
        $this->profile($provider->id, ['display_name' => 'Saved Sandra']);

        // Own provider profile can never be bookmarked.
        $this->postJson('/api/needs/saved', [
            'item_type' => 'provider',
            'item_id' => $caller->id,
        ])->assertStatus(422);

        // Only approved providers are saveable (submitted reviewers are not).
        $pending = $this->createUser();
        $this->profile($pending->id, [
            'display_name' => 'Pending Priya',
            'status' => NeedProviderProfile::STATUS_SUBMITTED,
        ]);
        $this->postJson('/api/needs/saved', [
            'item_type' => 'provider',
            'item_id' => $pending->id,
        ])->assertStatus(404);

        $savedId = $this->postJson('/api/needs/saved', [
            'item_type' => 'provider',
            'item_id' => $provider->id,
        ])->assertStatus(201)->json('data.id');

        // Idempotent re-save.
        $this->postJson('/api/needs/saved', [
            'item_type' => 'provider',
            'item_id' => $provider->id,
        ])->assertStatus(201)->assertJsonPath('data.id', $savedId);

        $this->getJson('/api/needs/saved')
            ->assertOk()
            ->assertJsonFragment([
                'item_type' => 'provider',
                'display_name' => 'Saved Sandra',
            ]);

        // Suspension hides profile details but keeps the row removable.
        NeedProviderProfile::where('user_id', $provider->id)
            ->update(['status' => NeedProviderProfile::STATUS_SUSPENDED]);
        $this->getJson('/api/needs/saved')
            ->assertOk()
            ->assertJsonPath('data.0.provider', null);

        $this->deleteJson("/api/needs/saved/{$savedId}")->assertOk();
    }
}
