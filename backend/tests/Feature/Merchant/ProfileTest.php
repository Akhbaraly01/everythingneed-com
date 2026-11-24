<?php

namespace Tests\Feature\Merchant;

use Modules\Merchant\Entities\MerchantProfile;
use Tests\TestCase;

class MerchantProfileTest extends TestCase
{
    public function test_merchant_creates_profile_pending_verification(): void
    {
        $user = $this->actingAsAdmin();

        $response = $this->postJson('/api/merchant/profile', [
            'business_name' => 'Accra Whole Foods',
            'business_type' => 'wholesaler',
            'tax_id' => 'GH-123456',
            'contact_email' => 'buyer@example.com',
        ]);

        $response->assertStatus(201);
        $this->assertSame('pending', $response->json('data.verification_status'));
        $this->assertDatabaseHas('merchant_profiles', [
            'user_id' => $user->id,
            'business_name' => 'Accra Whole Foods',
            'verification_status' => 'pending',
        ]);
    }

    public function test_duplicate_profile_is_rejected(): void
    {
        $user = $this->actingAsAdmin();
        MerchantProfile::create([
            'user_id' => $user->id,
            'business_name' => 'Existing',
            'business_type' => 'retailer',
            'verification_status' => 'pending',
        ]);

        $this->postJson('/api/merchant/profile', [
            'business_name' => 'Duplicate',
        ])->assertStatus(422);
    }
}


