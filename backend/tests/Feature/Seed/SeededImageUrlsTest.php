<?php

namespace Tests\Feature\Seed;

use App\Support\EnsurePublicStorageLink;
use Database\Seeders\PlaceholderImageSeeder;
use Database\Seeders\ProductImageSeeder;
use Database\Seeders\Support\SeederPreconditions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Products\Entities\Product;
use Tests\TestCase;

/**
 * End-to-end seed image contract: a fresh seed writes files onto the public
 * disk, /storage/... URLs resolve through the public/storage link, and no
 * product or service row is left pointing at a dead external placeholder.
 */
class SeededImageUrlsTest extends TestCase
{
    private const DEAD_URL = 'https://via.placeholder.com/640x480.png/0000ee?text=scholarship';

    /** @var array<int, string> */
    private array $written = [];

    protected function tearDown(): void
    {
        ProductImageSeeder::$photoDir = null;
        PlaceholderImageSeeder::$assetDir = null;

        foreach ($this->written as $relative) {
            Storage::disk('public')->delete($relative);
        }

        parent::tearDown();
    }

    public function test_seeded_image_paths_exist_and_urls_resolve_via_public_storage_link(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available.');
        }

        EnsurePublicStorageLink::ensure(failLoudly: true);

        [$productUrl, $serviceUrl] = $this->seedProbeRows();

        foreach ([$productUrl, $serviceUrl] as $url) {
            $this->assertStringStartsWith('/storage/seed/', $url);

            $relative = substr($url, strlen('/storage/'));
            $this->written[] = $relative;

            $this->assertTrue(
                Storage::disk('public')->exists($relative),
                "Seeded file [$relative] is missing from the public disk."
            );
            $this->assertFileExists(
                public_path('storage/'.$relative),
                "Seeded URL [$url] does not resolve through public/storage."
            );
        }
    }

    public function test_no_product_or_service_row_retains_a_dead_external_placeholder_host(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available.');
        }

        [$productUrl, $serviceUrl] = $this->seedProbeRows();
        $this->assertFalse(SeederPreconditions::isDeadExternalImageUrl($productUrl));
        $this->assertFalse(SeederPreconditions::isDeadExternalImageUrl($serviceUrl));

        foreach (DB::table('products')->pluck('image_url')->all() as $url) {
            $this->assertFalse(
                SeederPreconditions::isDeadExternalImageUrl($url),
                "Product row still points at dead host [$url]."
            );
        }
        foreach (DB::table('service_definitions')->pluck('image_url')->all() as $url) {
            $this->assertFalse(
                SeederPreconditions::isDeadExternalImageUrl($url),
                "Service row still points at dead host [$url]."
            );
        }
    }

    /** @return array{0: string, 1: string} */
    private function seedProbeRows(): array
    {
        $vendor = $this->createVendor($this->createUser());
        $product = Product::factory()->create([
            'vendor_id' => $vendor->id,
            'name' => 'Seeded link probe '.Str::random(6),
            'category' => 'electronics',
            'image_url' => self::DEAD_URL,
        ]);

        $serviceId = (string) Str::uuid();
        DB::table('service_definitions')->insert([
            'id' => $serviceId,
            'name' => 'Seeded service probe '.Str::random(6),
            'category' => 'transport',
            'image_url' => self::DEAD_URL,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(ProductImageSeeder::class);
        $this->seed(PlaceholderImageSeeder::class);

        return [
            (string) $product->fresh()->image_url,
            (string) DB::table('service_definitions')->where('id', $serviceId)->value('image_url'),
        ];
    }
}
