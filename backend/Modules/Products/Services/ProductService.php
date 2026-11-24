<?php

namespace Modules\Products\Services;

use Modules\Products\Actions\CreateProduct;
use Modules\Products\Actions\UpdateProduct;
use Modules\Products\Actions\ArchiveProduct;
use Modules\Products\Actions\UpdateStock;
use Modules\Products\Entities\Product;

class ProductService
{
    public function __construct(
        private CreateProduct $createProduct,
        private UpdateProduct $updateProduct,
        private ArchiveProduct $archiveProduct,
        private UpdateStock $updateStock,
    ) {}

    public function create(array $data): object
    {
        return $this->createProduct->execute($data);
    }

    public function update(string $productId, array $data): object
    {
        return $this->updateProduct->execute($productId, $data);
    }

    public function archive(string $productId): object
    {
        return $this->archiveProduct->execute($productId);
    }

    public function updateStock(string $productId, int $quantity): object
    {
        return $this->updateStock->execute($productId, $quantity);
    }

    public function getProduct(string $productId): ?Product
    {
        return Product::with(['vendor', 'reviews', 'variants'])->find($productId);
    }

    public function getProducts(array $filters = [], int $page = 1, int $perPage = 15): object
    {
        $query = Product::with(['vendor', 'variants']);

        if (!empty($filters['search'])) {
            $query->where('name', 'ilike', "%{$filters['search']}%");
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['vendor_id'])) {
            $query->where('vendor_id', $filters['vendor_id']);
        }

        if (!empty($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        // G5: the storefront honours the Super Admin's featured toggle.
        // `featured=false` is a deliberate request for non-pinned rows, so
        // the filter is driven by isset(), not by truthiness.
        if (isset($filters['featured'])) {
            $query->where('featured', (bool) $filters['featured']);
        }

        // G1: price range, condition, stock, rating and subcategory filters.
        // The scope is shared with the Inertia catalogue page.
        $query->applyDiscoveryFilters($filters);

        // Public listings never surface unapproved submissions.
        if (empty($filters['include_unapproved'])) {
            $query->whereNotNull('approved_at');
        }

        $query->applySort($filters['sort'] ?? null);

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * G1: bounded facet metadata for the storefront filter panel. Only live,
     * approved products contribute, so the UI never offers a value that
     * yields an empty result set. Cheap aggregate queries (indexed columns).
     *
     * @return array<string, mixed>
     */
    public function facets(): array
    {
        try {
            $live = \Illuminate\Support\Facades\DB::table('products')
                ->where('is_active', true)
                ->whereNotNull('approved_at')
                ->whereNull('deleted_at');

            $bounds = (clone $live)
                ->selectRaw('min(price) as min_price, max(price) as max_price')
                ->first();

            $conditions = (clone $live)
                ->select('condition', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
                ->groupBy('condition')
                ->orderBy('condition')
                ->get()
                ->map(fn ($row) => [
                    'value' => (string) $row->condition,
                    'label' => \Modules\Products\Support\ProductDiscoveryFilters::CONDITION_LABELS[$row->condition] ?? ucfirst(str_replace('_', ' ', (string) $row->condition)),
                    'count' => (int) $row->total,
                ])->values()->all();

            $categories = (clone $live)
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->limit(60)
                ->pluck('category')->values()->all();

            $subcategories = (clone $live)
                ->whereNotNull('subcategory')
                ->where('subcategory', '!=', '')
                ->distinct()
                ->orderBy('subcategory')
                ->limit(80)
                ->pluck('subcategory')->values()->all();

            $brands = \Illuminate\Support\Facades\DB::table('brands')
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->whereIn('id', (clone $live)->whereNotNull('brand_id')->distinct()->pluck('brand_id'))
                ->orderBy('name')
                ->limit(60)
                ->get(['id', 'name'])
                ->map(fn ($row) => ['id' => (string) $row->id, 'name' => (string) $row->name])
                ->all();

            return [
                'price' => [
                    'min' => (float) ($bounds->min_price ?? 0),
                    'max' => (float) ($bounds->max_price ?? 0),
                ],
                'conditions' => $conditions,
                'categories' => $categories,
                'subcategories' => $subcategories,
                'brands' => $brands,
                'ratings' => [4, 3, 2, 1],
            ];
        } catch (\Throwable) {
            return [
                'price' => ['min' => 0.0, 'max' => 0.0],
                'conditions' => [], 'categories' => [], 'subcategories' => [],
                'brands' => [], 'ratings' => [4, 3, 2, 1],
            ];
        }
    }

    public function getActiveProducts(int $page = 1, int $perPage = 15): object
    {
        return $this->getProducts(['is_active' => true], $page, $perPage);
    }
}
