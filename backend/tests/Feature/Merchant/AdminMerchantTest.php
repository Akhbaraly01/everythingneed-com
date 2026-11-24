<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use Modules\Merchant\Entities\MerchantProfile;
use Tests\TestCase;

class AdminMerchantTest extends TestCase
{
    private function makeProfile(array $overrides = []): MerchantProfile
    {
        $user = User::factory()->create();

        return MerchantProfile::create(array_merge([
            'user_id' => $user->id,
            'business_name' => 'Business ' . $user->id,
            'business_type' => 'wholesaler',
            'pricing_group' => 'wholesale',
            'verification_status' => 'pending',
        ], $overrides));
    }

    public function test_super_admin_lists_and_verifies_merchant_profiles(): void
    {
        $admin = $this->actingAsAdmin();

        $this->makeProfile(['business_type' => 'wholesaler']);
        $this->makeProfile(['business_type' => 'retailer']);

        $list = $this->getJson('/api/admin/merchant/profiles');
        $list->assertStatus(200);
        $this->assertCount(2, $list->json('data'));

        $profile = MerchantProfile::first();
        $verify = $this->postJson('/api/admin/merchant/profiles/' . $profile->id . '/verify');
        $verify->assertStatus(200);
        $this->assertSame('verified', $verify->json('data.verification_status'));

        $suspend = $this->postJson('/api/admin/merchant/profiles/' . $profile->id . '/suspend');
        $suspend->assertStatus(200);
        $this->assertSame('suspended', $suspend->json('data.verification_status'));
    }

    public function test_super_admin_can_manage_suppliers(): void
    {
        $this->actingAsAdmin();

        $create = $this->postJson('/api/admin/merchant/suppliers', [
            'user_id' => User::factory()->create()->id,
            'business_name' => 'Accra Farm Supplies',
            'business_type' => 'supplier',
        ]);
        $create->assertStatus(201);

        $list = $this->getJson('/api/admin/merchant/suppliers');
        $list->assertStatus(200);
        $this->assertCount(1, $list->json('data'));
    }

    public function test_non_admin_cannot_access_admin_merchant_routes(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/admin/merchant/profiles')->assertStatus(403);
    }
}
