<?php

namespace Tests\Feature\Products;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Products\Entities\Product;
use Modules\Products\Support\ProductDiscoveryFilters;
use Modules\Vendors\Entities\Vendor;
use Tests\TestCase;

/**
 * Phase 16 / G1 regression coverage.
 *
 * Marketplace-standard discovery filters (price range, condition, stock,
 * rating, subcategory) must behave identically on the JSON API and the
 * Inertia catalogue page, must be safe against hostile query strings, and
 * must be backed by truthful facet metadata.
 */
class ProductDiscoveryFiltersTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createUser();
        $this->vendor = $this->createVendor($this->owner);
    }

    /** @param array<string, mixed> $attributes */
    private function product(array $attributes = []): Product
    {
        return Product::factory()->create(array_merge(
            ['vendor_id' => $this->vendor->id],
            $attributes,
        ));
    }

    /** @return list<string> */
    private function names(string $query = ''): array
    {
        $names = collect($this->getJson('/api/products?per_page=100'.$query)->assertOk()->json('data'))
            ->pluck('name')->all();

        // Sort client-side so assertions never depend on created_at ties.
        sort($names);

        return $names;
    }

    // ── Price range ────────────────────────────────────────────────────────

    public function test_price_range_filter_is_inclusive_on_both_bounds(): void
    {
        $this->product(['name' => 'Cheap', 'price' => 10]);
        $this->product(['name' => 'Mid', 'price' => 50]);
        $this->product(['name' => 'Expensive', 'price' => 200]);

        $this->assertSame(['Expensive', 'Mid'], $this->names('&min_price=50&max_price=200'));
        $this->assertSame(['Cheap', 'Expensive', 'Mid'], $this->names('&min_price=0&max_price=500'));
    }

    public function test_reversed_price_range_is_normalised_and_invalid_values_ignored(): void
    {
        $this->product(['name' => 'Cheap', 'price' => 10]);
        $this->product(['name' => 'Expensive', 'price' => 200]);

        // Swapping the boxes is normalised: without the swap this would be
        // `price >= 200 AND price <= 10` (impossible) and return nothing.
        $this->assertSame(['Cheap', 'Expensive'], $this->names('&min_price=200&max_price=10'));

        // Non-numeric / negative / absurd values are dropped, never injected.
        $this->assertSame(['Cheap', 'Expensive'], $this->names('&min_price=oops&max_price=-5'));
        $this->assertSame(['Cheap', 'Expensive'], $this->names('&min_price=1%3BDROP%20TABLE%20products'));
        $this->assertSame(['Cheap', 'Expensive'], $this->names('&min_price=999999999999999'));
    }

    // ── Condition ──────────────────────────────────────────────────────────

    public function test_condition_filter_accepts_single_and_multiple_values(): void
    {
        $this->product(['name' => 'New item', 'condition' => 'new']);
        $this->product(['name' => 'Used item', 'condition' => 'used']);
        $this->product(['name' => 'Refurb item', 'condition' => 'refurbished']);
        $this->product(['name' => 'Parts item', 'condition' => 'for_parts']);

        $this->assertSame(['Used item'], $this->names('&condition=used'));
        $this->assertSame(['Parts item', 'Used item'], $this->names('&condition=used,for_parts'));
        $this->assertSame(
            ['New item', 'Parts item', 'Refurb item', 'Used item'],
            $this->names('&condition=not-a-real-condition')
        );
        $this->assertSame(['Used item'], $this->names('&condition[]=used'));
    }

    // ── Availability + rating ──────────────────────────────────────────────

    public function test_in_stock_filter_excludes_zero_quantity_rows(): void
    {
        $this->product(['name' => 'Available', 'stock_quantity' => 7]);
        $this->product(['name' => 'Sold out', 'stock_quantity' => 0]);

        $this->assertSame(['Available'], $this->names('&in_stock=1'));
        $this->assertSame(['Available', 'Sold out'], $this->names('&in_stock=0'));
    }

    public function test_min_rating_filter_excludes_unrated_and_low_rated_rows(): void
    {
        $this->product(['name' => 'Excellent', 'rating' => 4.8]);
        $this->product(['name' => 'Average', 'rating' => 3.2]);
        $this->product(['name' => 'Unrated', 'rating' => null]);

        $this->assertSame(['Excellent'], $this->names('&min_rating=4'));
        $this->assertSame(['Average', 'Excellent'], $this->names('&min_rating=3'));
        // Out-of-range values are clamped to 5 (not ignored): an impossible
        // threshold must not silently widen back into "show everything".
        $this->assertSame([], $this->names('&min_rating=999'));
        $this->assertSame(['Average', 'Excellent', 'Unrated'], $this->names('&min_rating=not-a-number'));
    }

    // ── Subcategory + combination ──────────────────────────────────────────

    public function test_subcategory_filter_is_case_insensitive_and_combines_with_other_filters(): void
    {
        $this->product(['name' => 'Match', 'subcategory' => 'Laptops', 'price' => 500, 'condition' => 'used', 'rating' => 4.5, 'stock_quantity' => 3]);
        $this->product(['name' => 'Wrong price', 'subcategory' => 'Laptops', 'price' => 1500, 'condition' => 'used', 'rating' => 4.5, 'stock_quantity' => 3]);
        $this->product(['name' => 'Wrong condition', 'subcategory' => 'Laptops', 'price' => 500, 'condition' => 'new', 'rating' => 4.5, 'stock_quantity' => 3]);
        $this->product(['name' => 'Wrong subcategory', 'subcategory' => 'Phones', 'price' => 500, 'condition' => 'used', 'rating' => 4.5, 'stock_quantity' => 3]);

        // Case-insensitive: all three "Laptops" rows match, "Phones" does not.
        $this->assertSame(['Match', 'Wrong condition', 'Wrong price'], $this->names('&subcategory=laptops'));
        $this->assertSame(
            ['Match'],
            $this->names('&subcategory=Laptops&min_price=100&max_price=600&condition=used&min_rating=4&in_stock=1')
        );

        // ILIKE wildcards from user input must not broaden the match.
        $this->assertSame([], $this->names('&subcategory=%25'));
    }

    // ── Facets ─────────────────────────────────────────────────────────────

    public function test_facets_metadata_is_truthful_and_excludes_hidden_products(): void
    {
        $this->product(['name' => 'Live', 'price' => 20, 'condition' => 'used', 'category' => 'Electronics', 'subcategory' => 'Laptops']);
        $this->product(['name' => 'Live 2', 'price' => 80, 'condition' => 'new', 'category' => 'Books']);
        $this->product(['name' => 'Hidden', 'price' => 99999, 'condition' => 'for_parts', 'is_active' => false]);

        $facets = $this->getJson('/api/products')->assertOk()->json('facets');

        $this->assertSame(20.0, (float) $facets['price']['min']);
        $this->assertSame(80.0, (float) $facets['price']['max']);
        $this->assertSame(['new', 'used'], array_column($facets['conditions'], 'value'));
        $this->assertContains('Electronics', $facets['categories']);
        $this->assertContains('Laptops', $facets['subcategories']);
        $this->assertSame([4, 3, 2, 1], $facets['ratings']);
    }

    // ── Inertia catalogue page ─────────────────────────────────────────────

    public function test_catalogue_page_applies_the_same_filters_and_echoes_normalised_values(): void
    {
        $this->product(['name' => 'Cheap used laptop', 'price' => 40, 'condition' => 'used', 'subcategory' => 'Laptops', 'stock_quantity' => 2, 'rating' => 5.0]);
        $this->product(['name' => 'Expensive new laptop', 'price' => 900, 'condition' => 'new', 'subcategory' => 'Laptops', 'rating' => 4.0]);

        $this->get('/products?min_price=10&max_price=100&condition=used&in_stock=1&min_rating=9&subcategory=laptops&sort=price_asc')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->component('products/Index')
                    ->where('products.meta.total', 1)
                    ->where('products.data.0.name', 'Cheap used laptop')
                    ->where('filters.min_price', 10)
                    ->where('filters.max_price', 100)
                    ->where('filters.condition', 'used')
                    ->where('filters.in_stock', true)
                    ->where('filters.min_rating', 5)
                    ->where('filters.subcategory', 'laptops')
                    ->where('filters.sort', 'price_asc')
                    ->has('facets.conditions')
                    ->has('facets.categories');
            });
    }

    public function test_catalogue_page_ignores_invalid_brand_and_does_not_echo_raw_tokens(): void
    {
        $this->product(['name' => 'Safe product']);

        $this->get('/products?brand_id=not-a-uuid&condition=bad-value&subcategory='.str_repeat('x', 500))
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->component('products/Index')
                    ->where('products.meta.total', 1)
                    ->where('filters.brand_id', null)
                    ->where('filters.condition', null)
                    ->where('filters.subcategory', null);
            });
    }

    // ── Admin/vendor manageability ─────────────────────────────────────────

    public function test_condition_is_exposed_and_can_be_validated_and_updated(): void
    {
        $product = $this->product(['name' => 'Conditioned item', 'condition' => 'new']);

        $this->getJson('/api/products?per_page=100')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Conditioned item', 'condition' => 'new']);

        $this->actingAs($this->owner, 'sanctum');

        $this->putJson("/api/products/{$product->id}", ['condition' => 'refurbished'])
            ->assertOk()
            ->assertJsonPath('data.condition', 'refurbished');
        $this->assertSame('refurbished', $product->fresh()->condition);

        $this->putJson("/api/products/{$product->id}", ['condition' => 'mint'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['condition']);

        $this->assertSame('refurbished', $product->fresh()->condition);
    }

    public function test_new_product_can_be_created_with_a_condition(): void
    {
        $this->actingAs($this->owner, 'sanctum');

        $this->postJson('/api/products', [
            'vendor_id' => $this->vendor->id,
            'name' => 'Refurbished phone',
            'category' => 'Electronics',
            'price' => 199.99,
            'stock_quantity' => 4,
            'condition' => 'refurbished',
        ])->assertStatus(201)->assertJsonPath('data.condition', 'refurbished');

        $this->postJson('/api/products', [
            'vendor_id' => $this->vendor->id,
            'name' => 'Invalid condition',
            'category' => 'Electronics',
            'price' => 10,
            'stock_quantity' => 1,
            'condition' => 'broken',
        ])->assertStatus(422)->assertJsonValidationErrors(['condition']);
    }

    public function test_condition_constants_are_the_single_source_of_truth(): void
    {
        $this->assertSame(
            ['new', 'used', 'refurbished', 'for_parts'],
            ProductDiscoveryFilters::CONDITIONS
        );
        $this->assertSame(
            ['New', 'Used', 'Refurbished', 'For parts'],
            array_values(ProductDiscoveryFilters::CONDITION_LABELS)
        );
    }
}
