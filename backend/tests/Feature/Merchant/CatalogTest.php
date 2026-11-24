<?php

namespace Tests\Feature\Merchant;

use Modules\Merchant\Entities\MerchantCatalogPrice;
use Modules\Merchant\Entities\MerchantProfile;
use Modules\Products\Entities\Product;
use Tests\TestCase;

class MerchantCatalogTest extends TestCase
{
    public function test_authenticated_merchant_sees_catalog_with_wholesale_overlay(): void
    {
        $user = $this->actingAsAdmin();
        $vendor = $this->createVendor($user);
        MerchantProfile::create([
            'user_id' => $user->id,
            'business_name' => 'Wholesale Buyer',
            'business_type' => 'wholesaler',
            'pricing_group' => 'wholesale',
            'verification_status' => 'verified',
        ]);

        $regular = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'price' => 100.00,
            'stock_quantity' => 50,
        ]);
        $wholesale = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'price' => 100.00,
            'stock_quantity' => 50,
        ]);
        MerchantCatalogPrice::create([
            'product_id' => $wholesale->id,
            'merchant_group' => 'wholesale',
            'min_quantity' => 1,
            'price' => 75.00,
        ]);

        $response = $this->getJson('/api/merchant/catalog');
        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));

        $byId = collect($response->json('data'))->keyBy('id');
        $this->assertEqualsWithDelta(100.0, (float) $byId[$regular->id]['unit_price'], 0.001);
        $this->assertEqualsWithDelta(75.0, (float) $byId[$wholesale->id]['unit_price'], 0.001);
        $this->assertEqualsWithDelta(75.0, (float) $byId[$wholesale->id]['wholesale_price'], 0.001);
        $this->assertSame(1, (int) $byId[$wholesale->id]['wholesale_min_quantity']);
    }

    public function test_unauthenticated_user_cannot_access_merchant_catalog(): void
    {
        $this->getJson('/api/merchant/catalog')->assertStatus(401);
    }

    public function test_user_without_merchant_permission_is_denied(): void
    {
        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/merchant/catalog')->assertStatus(403);
    }
}


