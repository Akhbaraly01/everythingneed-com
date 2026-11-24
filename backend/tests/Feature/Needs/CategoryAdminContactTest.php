<?php

namespace Tests\Feature\Needs;

use App\Models\UserRole;
use Modules\Needs\Entities\NeedCategory;
use Modules\Needs\Services\CategoryAdminResolver;
use Tests\TestCase;

/**
 * Spec: "a request ... should be seen by the admin of that category" and
 * "they will contact the admin by live chat or fill the request form".
 *
 * These tests pin the public contact contract (safe metadata only), the
 * resolution precedence, and the admin assignment console.
 */
class CategoryAdminContactTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
    }

    private function category(string $name, ?NeedCategory $parent = null): NeedCategory
    {
        return NeedCategory::create([
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(),
            'icon' => 'tag',
            'color' => '#2563EB',
            'is_active' => true,
            'parent_id' => $parent?->id,
        ]);
    }

    private function scopedRole(\App\Models\User $user, string $role, NeedCategory $category): UserRole
    {
        return UserRole::create([
            'user_id' => $user->id,
            'role' => $role,
            'category_id' => $category->id,
        ]);
    }

    public function test_public_contact_endpoint_is_anonymous_and_leaks_no_private_fields(): void
    {
        $category = $this->category('Flight Services');
        $admin = $this->createUser(['name' => 'Ada Categoryowner']);
        $this->scopedRole($admin, 'category_admin', $category);

        $response = $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'category' => ['id', 'name', 'slug'],
                    'admins' => [['id', 'name', 'role', 'role_label', 'scope']],
                    'request_url',
                ],
            ]);

        $this->assertSame($category->slug, $response->json('data.category.slug'));
        $this->assertSame('/needs/request?category='.$category->slug, $response->json('data.request_url'));
        $this->assertSame($admin->id, $response->json('data.admins.0.id'));
        $this->assertSame('Category Admin', $response->json('data.admins.0.role_label'));
        $this->assertSame('category', $response->json('data.admins.0.scope'));

        // Only public-safe keys. No email, phone, permissions or role matrix.
        $this->assertSame(
            ['id', 'name', 'role', 'role_label', 'scope'],
            array_keys($response->json('data.admins.0')),
        );
        $this->assertStringNotContainsString($admin->email, $response->getContent());
        $this->assertStringNotContainsString('permissions', $response->getContent());
    }

    public function test_unknown_category_slug_returns_not_found(): void
    {
        $this->getJson('/api/need-categories/definitely-not-a-category/admins')
            ->assertStatus(404);
    }

    public function test_exact_owner_outranks_ancestor_and_platform_fallback_is_not_additive(): void
    {
        $parent = $this->category('Transportation');
        $child = $this->category('Flight Services', $parent);

        $platform = $this->createUser();
        $this->assignRole($platform, 'needs_admin');

        $ancestor = $this->createUser();
        $this->scopedRole($ancestor, 'marketplace_admin', $parent);

        $exact = $this->createUser();
        $this->scopedRole($exact, 'category_admin', $child);

        $admins = $this->getJson("/api/need-categories/{$child->slug}/admins")
            ->assertOk()
            ->json('data.admins');

        $this->assertSame($exact->id, $admins[0]['id'], 'Exact-category owner must be first.');
        $this->assertSame($ancestor->id, $admins[1]['id'], 'Ancestor owner must be second.');
        $this->assertNotContains($platform->id, array_column($admins, 'id'), 'Platform fallback is a fallback, not an extra admin.');
    }

    public function test_ancestor_owner_covers_a_child_category_with_no_owner(): void
    {
        $parent = $this->category('Vehicles');
        $child = $this->category('Vehicle Repair', $parent);
        $owner = $this->createUser();
        $this->scopedRole($owner, 'marketplace_admin', $parent);

        $admins = $this->getJson("/api/need-categories/{$child->slug}/admins")
            ->assertOk()
            ->json('data.admins');

        $this->assertCount(1, $admins);
        $this->assertSame($owner->id, $admins[0]['id']);
        $this->assertSame('category', $admins[0]['scope']);
    }

    public function test_platform_needs_admin_is_the_fallback_for_an_unassigned_category(): void
    {
        $category = $this->category('Building Materials');
        $fallback = $this->createUser();
        $this->assignRole($fallback, 'needs_admin');

        $admins = $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->json('data.admins');

        $this->assertCount(1, $admins);
        $this->assertSame($fallback->id, $admins[0]['id']);
        $this->assertSame('platform', $admins[0]['scope']);
    }

    public function test_category_with_no_admins_returns_an_empty_list_not_an_error(): void
    {
        $category = $this->category('Unowned Vertical');

        $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->assertJsonPath('data.admins', [])
            ->assertJsonPath('data.request_url', '/needs/request?category='.$category->slug);
    }

    public function test_inactive_and_suspended_admins_are_never_shown(): void
    {
        $category = $this->category('Home Services');
        $inactive = $this->createUser(['is_active' => false]);
        $suspended = $this->createUser(['suspended_at' => now()]);
        $this->scopedRole($inactive, 'category_admin', $category);
        $this->scopedRole($suspended, 'category_admin', $category);

        $admins = $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->json('data.admins');

        $this->assertSame([], $admins);
    }

    public function test_resolver_deduplicates_a_user_with_multiple_category_roles(): void
    {
        $category = $this->category('Delivery');
        $admin = $this->createUser();
        $this->scopedRole($admin, 'category_admin', $category);
        $this->scopedRole($admin, 'needs_admin', $category);

        $admins = (new CategoryAdminResolver())->forCategory($category);

        $this->assertCount(1, $admins);
        $this->assertSame($admin->id, $admins[0]['id']);
    }

    public function test_needs_admin_can_assign_list_and_remove_a_category_admin(): void
    {
        $category = $this->category('Flight Services');
        $assignee = $this->createUser();
        $this->actingAsUser('needs_admin');

        $created = $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => $assignee->id,
            'role' => 'category_admin',
        ])->assertStatus(201);

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $assignee->id,
            'role' => 'category_admin',
            'category_id' => $category->id,
            'deleted_at' => null,
        ]);
        $this->assertSame($assignee->id, $created->json('data.admins.0.id'));

        // Idempotent: re-assigning the same role must not duplicate the row.
        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => $assignee->id,
            'role' => 'category_admin',
        ])->assertOk();
        $this->assertSame(1, UserRole::query()
            ->where('user_id', $assignee->id)
            ->where('category_id', $category->id)
            ->where('role', 'category_admin')
            ->count());

        // The assignment is visible to the public contact card.
        $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->assertJsonPath('data.admins.0.id', $assignee->id);

        // Admin console lists the assignment with the category name.
        $this->getJson('/api/admin/needs/categories/admins')
            ->assertOk()
            ->assertJsonFragment(['user_id' => $assignee->id, 'category_name' => $category->name])
            ->assertJsonFragment(['assignable_roles' => CategoryAdminResolver::CATEGORY_ROLES]);

        $this->deleteJson("/api/admin/needs/categories/{$category->id}/admins/{$assignee->id}")
            ->assertOk();

        $this->assertSoftDeleted('user_roles', [
            'user_id' => $assignee->id,
            'category_id' => $category->id,
            'role' => 'category_admin',
        ]);

        $admins = $this->getJson("/api/need-categories/{$category->slug}/admins")
            ->assertOk()
            ->json('data.admins');
        $this->assertNotContains($assignee->id, array_column($admins, 'id'));
    }

    public function test_assignment_defaults_to_category_admin_and_validates_payloads(): void
    {
        $category = $this->category('Agriculture');
        $assignee = $this->createUser();
        $this->actingAsUser('needs_admin');

        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [])
            ->assertStatus(422);

        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => $assignee->id,
            'role' => 'not_a_role',
        ])->assertStatus(422);

        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => '00000000-0000-4000-8000-000000000000',
        ])->assertStatus(422);

        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => $assignee->id,
        ])->assertStatus(201);

        $this->assertDatabaseHas('user_roles', [
            'user_id' => $assignee->id,
            'role' => 'category_admin',
            'category_id' => $category->id,
        ]);
    }

    public function test_regular_customer_cannot_manage_or_even_list_assignments(): void
    {
        $category = $this->category('Real Estate');
        $assignee = $this->createUser();
        $this->actingAsUser();

        $this->getJson('/api/admin/needs/categories/admins')->assertStatus(403);
        $this->postJson("/api/admin/needs/categories/{$category->id}/admins", [
            'user_id' => $assignee->id,
        ])->assertStatus(403);
        $this->deleteJson("/api/admin/needs/categories/{$category->id}/admins/{$assignee->id}")
            ->assertStatus(403);

        // But the anonymous-safe public card still works for that customer.
        $this->getJson("/api/need-categories/{$category->slug}/admins")->assertOk();
    }
}
