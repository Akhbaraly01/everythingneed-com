<?php

namespace Modules\Merchant\Services;

use Modules\Merchant\Entities\MerchantCatalogPrice;
use Modules\Merchant\Entities\MerchantProfile;
use Modules\Products\Entities\Product;

class MerchantPricingService
{
    public function unitPrice(Product $product, int $quantity, ?string $pricingGroup = null): float
    {
        if ($pricingGroup) {
            $tier = MerchantCatalogPrice::where('product_id', $product->getKey())
                ->where('merchant_group', $pricingGroup)
                ->where('min_quantity', '<=', max(1, $quantity))
                ->where(function ($q) {
                    $q->whereNull('effective_to')
                      ->orWhere('effective_to', '>=', now()->toDateString());
                })
                ->orderByDesc('min_quantity')
                ->first();
            if ($tier) {
                return (float) $tier->price;
            }
        }
        return (float) $product->price;
    }

    public function pricingGroupForUser(string $userId): ?string
    {
        return MerchantProfile::where('user_id', $userId)
            ->where('verification_status', 'verified')
            ->value('pricing_group');
    }
}
