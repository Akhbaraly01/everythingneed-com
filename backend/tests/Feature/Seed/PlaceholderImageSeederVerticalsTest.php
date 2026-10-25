<?php

namespace Tests\Feature\Seed;

use Database\Seeders\PlaceholderImageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Admin\Entities\MediaItem;
use Tests\TestCase;

/**
 * Wave B (Home experience): the vertical placeholder seeder fills the
 * admin-created service catalogue (service_definitions.image_url) and
 * community-aid cover art (aid_requests.images), and applies REAL photos
 * dropped into database/seeders/assets/<folder>/{slug|id}.jpg ahead of
 * generated art — custom/external URLs stay untouched either way.
 */
class PlaceholderImageSeederVerticalsTest extends TestCase
{
    use RefreshDatabase;

    private string $assetsRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assetsRoot = sys_get_temp_dir().'/need-photo-assets-'.Str::lower(Str::random(8));
        mkdir($this->assetsRoot, 0777, true);
        PlaceholderImageSeeder::$assetDir = $this->assetsRoot;
    }

    protected function tearDown(): void
    {
        PlaceholderImageSeeder::$assetDir = null;

        if (is_dir($this->assetsRoot)) {
            foreach (glob($this->assetsRoot.'/{*,.*}', GLOB_BRACE | GLOB_ONLYDIR) ?: [] as $dir) {
                if (in_array(basename($dir), ['.', '..'], true)) {
                    continue;
                }
                foreach (glob($dir.'/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($dir);
            }
            @rmdir($this->assetsRoot);
        }

        parent::tearDown();
    }

    public function test_service_definitions_receive_generated_art_and_custom_images_are_untouched(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available.');
        }

        Storage::fake('public');

        $bareId = (string) Str::uuid();
        $customId = (string) Str::uuid();
        DB::table('service_definitions')->insert([
            [
                'id' => $bareId,
                'name' => 'Local Moving Service',
                'category' => 'transport',
                'image_url' => null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $customId,
                'name' => 'Custom Photography',
                'category' => 'event',
                'image_url' => 'https://cdn.example.com/custom.png',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->seed(PlaceholderImageSeeder::class);

        $relative = 'seed/services/'.$bareId.'.png';
        Storage::disk('public')->assertExists($relative);
        $bytes = Storage::disk('public')->get($relative);
        $this->assertSame("\x89PNG", substr($bytes, 0, 4));
        $this->assertSame('/storage/'.$relative, DB::table('service_definitions')->where('id', $bareId)->value('image_url'));

        $media = MediaItem::where('path', $relative)->where('disk', 'public')->firstOrFail();
        $this->assertSame('image/png', $media->mime_type);

        $this->assertSame(
            'https://cdn.example.com/custom.png',
            DB::table('service_definitions')->where('id', $customId)->value('image_url'),
        );

        // Reruns are idempotent: bytes and media rows stay singular.
        $this->seed(PlaceholderImageSeeder::class);
        $this->assertSame($bytes, Storage::disk('public')->get($relative));
        $this->assertSame(1, MediaItem::where('path', $relative)->count());
    }

    public function test_aid_requests_receive_cover_art_with_a_heart_glyph(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available.');
        }

        Storage::fake('public');
        $user = $this->createUser();

        $id = (string) Str::uuid();
        DB::table('aid_requests')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'title' => 'Clinic roof repair for the rainy season',
            'description' => 'Demo aid campaign seeded for local development.',
            'goal_amount' => 2500,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seed(PlaceholderImageSeeder::class);

        $relative = 'seed/aid/'.$id.'.png';
        Storage::disk('public')->assertExists($relative);
        $images = json_decode((string) DB::table('aid_requests')->where('id', $id)->value('images'), true);
        $this->assertSame(['/storage/'.$relative], $images);
    }

    public function test_real_asset_photos_replace_generated_art_but_never_custom_urls(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('GD extension not available.');
        }

        Storage::fake('public');

        $probeId = (string) Str::uuid();
        $customId = (string) Str::uuid();
        DB::table('service_definitions')->insert([
            [
                'id' => $probeId,
                'name' => 'Probe Widget Gamma',
                'category' => 'transport',
                'image_url' => null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => $customId,
                'name' => 'Bespoke Tailoring',
                'category' => 'event',
                'image_url' => 'https://cdn.example.com/tailoring.png',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Empty row without an asset gets generated art first.
        $this->seed(PlaceholderImageSeeder::class);
        $generated = 'seed/services/'.$probeId.'.png';
        Storage::disk('public')->assertExists($generated);

        // Drop real photos into the isolated assets root, keyed by slug.
        $dir = $this->assetsRoot.'/services';
        mkdir($dir, 0777, true);
        $jpeg = $this->jpegBytes(64, 48);
        file_put_contents($dir.'/probe-widget-gamma.jpg', $jpeg);
        file_put_contents($dir.'/bespoke-tailoring.jpg', $this->jpegBytes(32, 32));

        $this->seed(PlaceholderImageSeeder::class);

        $photoRelative = 'seed/services/'.$probeId.'.jpg';
        $this->assertSame('/storage/'.$photoRelative, DB::table('service_definitions')->where('id', $probeId)->value('image_url'));
        $this->assertSame($jpeg, (string) Storage::disk('public')->get($photoRelative));
        Storage::disk('public')->assertMissing($generated);

        $media = MediaItem::where('path', $photoRelative)->where('disk', 'public')->firstOrFail();
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame('photo', $media->meta['source'] ?? null);
        $this->assertSame(64, (int) $media->width);
        $this->assertSame(48, (int) $media->height);

        $this->assertSame(
            'https://cdn.example.com/tailoring.png',
            DB::table('service_definitions')->where('id', $customId)->value('image_url'),
        );

        // Reruns keep the photo (meta.source = photo) without rewriting.
        $this->seed(PlaceholderImageSeeder::class);
        $this->assertSame($jpeg, (string) Storage::disk('public')->get($photoRelative));
        $this->assertSame(1, MediaItem::where('path', $photoRelative)->count());
    }

    private function jpegBytes(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagejpeg($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }
}
