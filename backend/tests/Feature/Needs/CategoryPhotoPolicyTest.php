<?php

namespace Tests\Feature\Needs;

use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Entities\NeedRequest;
use Tests\TestCase;

/**
 * Spec: "he can even upload a picture but its optional it depend on that
 * particular service if image upload is required".
 *
 * Verifies the per-category switch is configurable, exposed publicly, and
 * enforced server-side both on direct submission and on draft -> submit.
 */
class CategoryPhotoPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    private function category(bool $requiresImage = false): NeedCategory
    {
        return NeedCategory::create([
            'name' => 'Vehicle Bodywork',
            'slug' => 'photo-policy-'.uniqid(),
            'icon' => 'wrench',
            'color' => '#DC2626',
            'is_active' => true,
            'requires_image' => $requiresImage,
        ]);
    }

    private function payload(NeedCategory $category, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Repair a dented panel',
            'description' => 'Rear quarter panel damaged, need a quote.',
            'category_id' => $category->id,
        ], $overrides);
    }

    public function test_admin_can_configure_both_category_switches(): void
    {
        $this->actingAsUser('needs_admin');

        $created = $this->postJson('/api/admin/needs/categories', [
            'name' => 'Bodywork',
            'slug' => 'bodywork-'.uniqid(),
            'requires_image' => true,
            'requires_verified_provider' => true,
        ])->assertStatus(201);

        // Both switches used to be validated but silently dropped on create.
        $this->assertTrue($created->json('data.requires_image'));
        $this->assertTrue($created->json('data.requires_verified_provider'));

        $id = $created->json('data.id');
        $updated = $this->putJson("/api/admin/needs/categories/{$id}", [
            'requires_image' => false,
        ])->assertOk();
        $this->assertFalse($updated->json('data.requires_image'));
        $this->assertTrue($updated->json('data.requires_verified_provider'));
    }

    public function test_public_category_endpoint_exposes_the_photo_policy(): void
    {
        $category = $this->category(true);

        $this->getJson("/api/need-categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.requires_image', true);

        $this->getJson('/api/need-categories')
            ->assertOk()
            ->assertJsonFragment(['slug' => $category->slug, 'requires_image' => true]);
    }

    public function test_photo_required_category_rejects_submission_without_an_image(): void
    {
        $category = $this->category(true);
        $this->actingAsUser();

        $this->postJson('/api/need-requests', $this->payload($category))
            ->assertStatus(422)
            ->assertJsonPath('errors.images.0', "'{$category->name}' requests need at least one photo so providers can quote accurately");

        // Nothing was persisted.
        $this->assertSame(0, NeedRequest::query()->count());

        // An empty-string image is not a photo.
        $this->postJson('/api/need-requests', $this->payload($category, ['images' => ['']]))
            ->assertStatus(422);
    }

    public function test_photo_required_category_accepts_submission_with_an_image(): void
    {
        $category = $this->category(true);
        $this->actingAsUser();

        $this->postJson('/api/need-requests', $this->payload($category, [
            'images' => ['/seed/vehicle-damage.jpg'],
        ]))->assertStatus(201)
            ->assertJsonPath('data.images.0', '/seed/vehicle-damage.jpg');

        $this->assertSame(1, NeedRequest::query()->count());
    }

    public function test_categories_without_the_switch_remain_optional(): void
    {
        $category = $this->category(false);
        $this->actingAsUser();

        $this->postJson('/api/need-requests', $this->payload($category))
            ->assertStatus(201);
    }

    public function test_draft_is_allowed_without_a_photo_but_cannot_be_submitted_until_one_exists(): void
    {
        $category = $this->category(true);
        $this->actingAsUser();

        $created = $this->postJson('/api/need-requests', $this->payload($category, [
            'save_as_draft' => true,
        ]))->assertStatus(201);

        $id = $created->json('data.id');
        $this->assertSame(NeedRequest::STATUS_DRAFT, NeedRequest::findOrFail($id)->status);

        // The draft -> submit transition is guarded too (not only POST).
        $this->postJson("/api/need-requests/{$id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('message', 'A photo is required for this category');
        $this->assertSame(NeedRequest::STATUS_DRAFT, NeedRequest::findOrFail($id)->status);

        $this->putJson("/api/need-requests/{$id}", [
            'images' => ['/seed/vehicle-damage.jpg'],
        ])->assertOk();

        $this->postJson("/api/need-requests/{$id}/submit")->assertOk();
        $this->assertSame(NeedRequest::STATUS_PENDING, NeedRequest::findOrFail($id)->status);
    }
}
