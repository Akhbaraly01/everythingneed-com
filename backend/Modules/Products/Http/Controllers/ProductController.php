<?php

namespace Modules\Products\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Products\Services\ProductService;
use Modules\Products\Services\ProductRecommendationService;
use Modules\Products\Services\TrendingService;
use Modules\Products\Http\Requests\StoreProductRequest;
use Modules\Products\Http\Resources\ProductResource;
use Modules\Products\Entities\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $productService,
        private ProductRecommendationService $recommendations,
        private TrendingService $trendingService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'category', 'vendor_id', 'brand_id', 'is_active', 'sort']);

        // G5: /api/products?featured=true|false|1|0 surfaces the admin's
        // pinned products. Normalise before it reaches ProductService so
        // the string "false" is not treated as truthy.
        if ($request->has('featured')) {
            $filters['featured'] = filter_var(
                $request->query('featured'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) ?? false;
        }

        // G1: normalise the discovery filters once, identically on the API
        // and the Inertia catalogue page. Invalid/clamped values are dropped
        // here so no raw query-string value can reach the builder.
        $filters = array_merge(
            $filters,
            \Modules\Products\Support\ProductDiscoveryFilters::fromRequest($request)
        );

        // Public catalogue: only live products (archived/hidden/draft rows must
        // never leak into storefront listings). The products console managers
        // (same roles as the routes/web.php /admin/products gate) keep their
        // filters so the management view can surface every publication state.
        if (!$this->isCatalogueManager($request)) {
            $filters['is_active'] = true;
        }

        $products = $this->productService->getProducts(
            $filters,
            max(1, (int) $request->get('page', 1)),
            max(1, min(100, (int) $request->get('per_page', 15)))
        );

        return response()->json([
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
            // Bounded facet metadata so a client can build real filter UI
            // without a second discovery endpoint.
            'facets' => $this->productService->facets(),
        ]);
    }

    private function isCatalogueManager(Request $request): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->hasRole('administrator')
            || $user->hasRole('platform_ops');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $product = $this->productService->getProduct($id);

        // G15: a product that the public listing hides must not be reachable
        // by guessing its UUID on the detail endpoint. Catalogue managers
        // and the owning vendor keep access so the admin/vendor consoles can
        // still edit archived or unapproved rows.
        if (!$product || !$this->canViewProduct($request, $product)) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        return response()->json([
            'data' => new ProductResource($product),
        ]);
    }

    private function canViewProduct(Request $request, Product $product): bool
    {
        if ($product->is_active && $product->approved_at !== null) {
            return true;
        }

        $user = $request->user();
        if ($user === null) {
            return false;
        }

        if ($this->isCatalogueManager($request)) {
            return true;
        }

        return $product->vendor_id !== null
            && $user->vendor !== null
            && (string) $product->vendor_id === (string) $user->vendor->id;
    }

    /**
     * G2 + G3: record a product detail view.
     *
     * Fire-and-forget from the frontend: records in recently_viewed
     * (per user or anonymous session), fires a product_view analytics
     * event, and bumps the denormalised view_count. The trending_score
     * is refreshed on schedule, not per-request.
     *
     * Returns 204 so the client doesn't need to handle a body.
     */
    public function recordView(Request $request, string $id): JsonResponse
    {
        $product = $this->productService->getProduct($id);

        if (!$product || !$this->canViewProduct($request, $product)) {
            return response()->json(null, 204);
        }

        $userId = $request->user()?->id;
        $sessionId = $this->sessionFingerprint($request);

        $this->trendingService->recordView($id, $userId, $sessionId);

        return response()->json(null, 204);
    }

    /**
     * Stable per-session fingerprint for anonymous trending/recently-viewed.
     */
    private function sessionFingerprint(Request $request): string
    {
        $ip = $request->ip() ?? '0.0.0.0';
        $ua = mb_substr($request->userAgent() ?? '', 0, 200);

        return substr(hash('sha256', $ip . '|' . $ua), 0, 64);
    }

    /**
     * Ranked recommendations for a product: "related" (same shelf) and
     * "more" (discovery across the catalogue). Only live products are
     * ever returned.
     */
    public function related(Request $request, string $id): JsonResponse
    {
        $product = $this->productService->getProduct($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $limit = (int) $request->get('limit', 12);
        $limit = max(4, min(24, $limit));

        $result = $this->recommendations->forProduct($product, $limit, $limit);

        return response()->json([
            'related' => ProductResource::collection($result['related'])->resolve(),
            'more' => ProductResource::collection($result['more'])->resolve(),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $vendor = \Modules\Vendors\Entities\Vendor::find($request->validated('vendor_id'));

        if (!$vendor || ($vendor->user_id !== $request->user()->id && !$this->isAdmin($request))) {
            return response()->json(['message' => 'You may only create products for your own vendor account'], 403);
        }

        $data = $request->validated();

        if ($this->isAdmin($request)) {
            // Admins choose the publication state (spec 37: Draft/Published/
            // Hidden/Archived); only Published is live on the marketplace.
            $state = $data['publication_state'] ?? 'published';
            $data['publication_state'] = $state;
            $data['is_active'] = $state === 'published';
            $data['approved_at'] = now();
        } else {
            // Vendor submissions enter the admin approval queue, hidden until then.
            $data['publication_state'] = 'draft';
            $data['is_active'] = false;
            $data['approved_at'] = null;
            // Merchandising flags are catalogue-admin decisions, never vendor-set.
            unset($data['featured']);
        }

        $product = $this->productService->create($data);

        $this->auditProduct('create', $product->id, $request, null, [
            'name' => $product->name, 'price' => $product->price, 'is_active' => (bool) $product->is_active,
        ]);

        return response()->json([
            'message' => $data['approved_at']
                ? 'Product created successfully'
                : 'Product submitted for approval',
            'data' => new ProductResource($product),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $product = \Modules\Products\Entities\Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $vendor = \Modules\Vendors\Entities\Vendor::find($product->vendor_id);

        if (!$vendor || ($vendor->user_id !== $request->user()->id && !$this->isAdmin($request))) {
            return response()->json(['message' => 'You do not own this product'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'slug' => 'sometimes|nullable|string|max:160|unique:products,slug,'.$id,
            'description' => 'sometimes|nullable|string|max:2000',
            'category' => 'sometimes|string|max:100',
            'subcategory' => 'sometimes|nullable|string|max:100',
            'condition' => 'sometimes|string|in:'.implode(',', \Modules\Products\Support\ProductDiscoveryFilters::CONDITIONS),
            'sku' => 'sometimes|nullable|string|max:64',
            'price' => 'sometimes|numeric|min:0',
            'compare_price' => 'sometimes|nullable|numeric|min:0',
            'currency' => 'sometimes|nullable|string|size:3',
            'tax_rate' => 'sometimes|nullable|numeric|min:0|max:100',
            'discount_percent' => 'sometimes|nullable|numeric|min:0|max:100',
            'featured' => 'sometimes|boolean',
            'publication_state' => 'sometimes|string|in:draft,published,hidden,archived',
            'specifications' => 'sometimes|nullable|array',
            'attributes' => 'sometimes|nullable|array',
            'shipping' => 'sometimes|nullable|array',
            'image_url' => 'sometimes|nullable|url|max:500',
            'images' => 'sometimes|nullable|array',
            'video_url' => 'sometimes|nullable|url|max:500',
            'production_video_url' => 'sometimes|nullable|url|max:500',
            'stock_quantity' => 'sometimes|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'variants' => 'sometimes|nullable|array',
            'variants.*.name' => 'required|string|max:120',
            'variants.*.sku' => 'nullable|string|max:64',
            'variants.*.price' => 'required|numeric|min:0',
            'variants.*.stock_quantity' => 'nullable|integer|min:0',
            'variants.*.attributes' => 'nullable|array',
            'variants.*.is_active' => 'nullable|boolean',
        ]);

        $payload = collect($request->all())
            ->only([
                'name', 'slug', 'description', 'category', 'subcategory', 'condition', 'sku',
                'price', 'compare_price', 'currency', 'tax_rate', 'discount_percent',
                'featured', 'publication_state', 'specifications', 'attributes',
                'shipping', 'image_url', 'images', 'video_url', 'production_video_url',
                'stock_quantity', 'is_active',
                'variants',
            ])
            ->filter(fn ($v) => $v !== null)
            ->all();

        // Publication controls are admin-only (spec 37): a vendor owner must
        // not be able to self-publish or hide via update - submissions stay in
        // the approval queue until an admin decides. Merchandising flags
        // (featured) are catalogue-admin decisions for the same reason.
        if (!$this->isAdmin($request)) {
            unset($payload['publication_state'], $payload['is_active'], $payload['featured']);
        }

        // The publication state drives marketplace visibility (spec 37).
        if (array_key_exists('publication_state', $payload)) {
            $payload['is_active'] = $payload['publication_state'] === 'published';
        }

        $updated = $this->productService->update($id, $payload);

        $fresh = \Modules\Products\Entities\Product::find($id);
        $this->auditProduct('update', $id, $request, [
            'name' => $product->name, 'price' => $product->price, 'is_active' => (bool) $product->is_active,
        ], [
            'name' => $fresh->name, 'price' => $fresh->price, 'is_active' => (bool) $fresh->is_active,
        ]);

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => new ProductResource($updated),
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $product = \Modules\Products\Entities\Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $vendor = \Modules\Vendors\Entities\Vendor::find($product->vendor_id);

        if (!$vendor || ($vendor->user_id !== $request->user()->id && !$this->isAdmin($request))) {
            return response()->json(['message' => 'You do not own this product'], 403);
        }

        $this->productService->archive($id);

        $this->auditProduct('delete', $id, $request, [
            'name' => $product->name, 'price' => $product->price, 'archived' => false,
        ], ['archived' => true]);

        return response()->json([
            'message' => 'Product archived successfully',
        ]);
    }

    /**
     * Product/price changes are sensitive (spec §66). Audit failures never
     * block the mutation itself.
     */
    private function auditProduct(string $action, string $productId, Request $request, ?array $old, ?array $new): void
    {
        try {
            app(\Core\Services\Contracts\AuditServiceInterface::class)->log([
                'action'       => $action,
                'entity_type'  => 'product',
                'entity_id'    => $productId,
                'performed_by' => $request->user()?->id,
                'old_values'   => $old,
                'new_values'   => $new,
            ]);
        } catch (\Throwable) {
            // Audit failures must not break product mutations.
        }
    }

    private function isAdmin(Request $request): bool
    {
        // Same management surface as the /admin/products console gate
        // (routes/web.php): the seeded console roles and any custom role
        // granted products.products.manage.
        return $request->user()->hasRole('super_admin')
            || $request->user()->hasRole('administrator')
            || $request->user()->hasRole('platform_ops')
            || $request->user()->hasPermission('products.products.manage');
    }

    /**
     * The current user's comparison list (Engagement is the source of truth).
     */
    public function comparison(Request $request): JsonResponse
    {
        $ids = \Modules\Engagement\Entities\ProductComparison::where('user_id', $request->user()?->id ?? null)
            ->pluck('product_id');
        $products = \Modules\Products\Entities\Product::whereIn('id', $ids)->get();

        return response()->json(['data' => $products]);
    }

    /**
     * Home infinite feed (Home rebuild): lightweight marketplace card shape
     * (same contract as HomePageController::marketplaceData products) so the
     * storefront can append pages without a client-side adapter.
     */
    public function homeFeed(Request $request): JsonResponse
    {
        // Keep this ceiling in lockstep with HomePageController::productsPerBatch()
        // (4..100). A lower cap here would make the first paint (up to 100)
        // inconsistent with every subsequent "See More" batch.
        $perPage = max(1, min(100, (int) $request->get('per_page', 12)));

        $products = $this->productService->getActiveProducts(
            max(1, (int) $request->get('page', 1)),
            $perPage
        );

        $cards = collect($products->items())->map(fn ($product) => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'originalPrice' => $product->compare_price !== null ? (float) $product->compare_price : null,
            'rating' => $product->rating !== null ? (float) $product->rating : null,
            'image' => $product->image_url ?? ($product->images[0] ?? null),
            'category' => $product->category,
            'vendor' => $product->vendor->store_name ?? null,
            'type' => 'product',
            'link' => "/products/{$product->id}",
        ])->all();

        return response()->json([
            'data' => $cards,
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }
}
