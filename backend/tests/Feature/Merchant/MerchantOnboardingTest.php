<?php

namespace Tests\Feature\Merchant;

use App\Models\UserRole;
use Tests\TestCase;

class MerchantOnboardingTest extends TestCase
{
    public function test_authenticated_user_can_apply_and_gains_merchant_access(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/merchant/catalog')->assertStatus(403);

        $this->postJson('/api/merchant/profile', [
            'business_name' => 'New Buyer Wholesale',
            'business_type' => 'wholesaler',
            'contact_email' => $user->email,
        ])->assertStatus(201)
            ->assertJsonPath('data.verification_status', 'pending');

        $this->assertTrue(
            UserRole::where('user_id', $user->id)->where('role', 'merchant')->exists(),
            'Merchant role should be assigned on application.',
        );

        $this->getJson('/api/merchant/catalog')->assertStatus(200);
        $this->getJson('/api/merchant/profile')->assertStatus(200);

        $this->postJson('/api/merchant/profile', [
            'business_name' => 'Duplicate Buyer',
        ])->assertStatus(422);
    }

    public function test_verified_merchant_keeps_merchant_role_after_admin_verification(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $admin = $this->createAdmin();
        $merchant = $this->createUser();

        $this->actingAs($merchant, 'sanctum');
        $profileId = $this->postJson('/api/merchant/profile', [
            'business_name' => 'Verify Me Ltd',
            'business_type' => 'distributor',
        ])->assertStatus(201)->json('data.id');

        $this->actingAs($admin, 'sanctum');
        $this->postJson("/api/admin/merchant/profiles/{$profileId}/verify")
            ->assertStatus(200)
            ->assertJsonPath('data.verification_status', 'verified');

        $this->assertTrue(
            UserRole::where('user_id', $merchant->id)->where('role', 'merchant')->exists(),
        );
    }
}
