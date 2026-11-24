<?php

namespace Modules\Merchant\Services;

use Modules\Merchant\Entities\MerchantCatalogPrice;
use Modules\Merchant\Entities\MerchantProfile;
use Modules\Products\Services\ProductService;

class MerchantCatalogService
{
    public function __construct(private ProductService $products) {}

    public function profile(string $userId): ?MerchantProfile
    {
        return MerchantProfile::where('user_id', $userId)->first();
    }

    public function catalog(array $filters = [], int $page = 1, int $perPage = 20, ?string $pricingGroup = null): object
    {
        $result = $this->products->getProducts(array_merge($filters, [
            'is_active' => true,
            'include_unapproved' => false,
        ]), $page, $perPage);

        $prices = $pricingGroup
            ? MerchantCatalogPrice::where('merchant_group', $pricingGroup)
                ->whereNull('effective_to')
                ->orWhere('effective_to', '>=', now()->toDateString())
                ->get()
                ->keyBy('product_id')
            : collect();

        $items = $result->getCollection()->map(function ($product) use ($prices) {
            $wholesale = $prices->get($product->getKey());
            return [
                'id' => $product->getKey(),
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'category' => $product->category,
                'image_url' => $product->image_url,
                'price' => (float) $product->price,
                'compare_price' => $product->compare_price ? (float) $product->compare_price : null,
                'stock_quantity' => (int) $product->stock_quantity,
                'is_active' => (bool) $product->is_active,
                'wholesale_price' => $wholesale ? (float) $wholesale->price : null,
                'wholesale_min_quantity' => $wholesale ? (int) $wholesale->min_quantity : null,
                'unit_price' => $wholesale ? (float) $wholesale->price : (float) $product->price,
                'vendor' => optional($product->vendor),
            ];
        });

        return (object) [
            'data' => $items,
            'meta' => [
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'per_page' => $result->perPage(),
                'total' => $result->total(),
            ],
        ];
    }

    public function show(string $productId, ?string $pricingGroup = null): ?array
    {
        $product = \Modules\Products\Entities\Product::find($productId);
        if (! $product || ! $product->is_active || is_null($product->approved_at)) {
            return null;
        }
        $wholesale = $pricingGroup
            ? MerchantCatalogPrice::where('product_id', $productId)
                ->where('merchant_group', $pricingGroup)
                ->where(function ($q) {
                    $q->whereNull('effective_to')
                      ->orWhere('effective_to', '>=', now()->toDateString());
                })
                ->orderBy('min_quantity', 'asc')
                ->first()
            : null;
        return [
            'id' => $product->getKey(),
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'category' => $product->category,
            'subcategory' => $product->subcategory,
            'description' => $product->description,
            'image_url' => $product->image_url,
            'price' => (float) $product->price,
            'compare_price' => $product->compare_price ? (float) $product->compare_price : null,
            'stock_quantity' => (int) $product->stock_quantity,
            'is_active' => (bool) $product->is_active,
            'wholesale_price' => $wholesale ? (float) $wholesale->price : null,
            'wholesale_min_quantity' => $wholesale ? (int) $wholesale->min_quantity : null,
            'unit_price' => $wholesale ? (float) $wholesale->price : (float) $product->price,
            'vendor' => optional($product->vendor),
        ];
    }
}
