<?php

namespace Tests\Feature\Seed;

use App\Support\EnsurePublicStorageLink;
use Database\Seeders\Support\SeederPreconditions;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * Deploy/seed preconditions: the gitignored public/storage link must be
 * recreated idempotently (and fail loudly when it cannot be) and the image
 * seeders must never silently skip a database because GD is unavailable.
 */
class StorageLinkAndSeederGuardsTest extends TestCase
{
    /** @var array<int, string> */
    private array $tempDirs = [];

    private ?string $tempLink = null;

    private string $originalEnv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalEnv = (string) $this->app['env'];
    }

    protected function tearDown(): void
    {
        if ($this->tempLink !== null) {
            $this->removePath($this->tempLink);
        }
        foreach ($this->tempDirs as $dir) {
            $this->removePath($dir);
        }
        $this->app->detectEnvironment(fn () => $this->originalEnv);

        parent::tearDown();
    }

    public function test_ensure_creates_a_missing_link_and_is_idempotent(): void
    {
        [$target, $link] = $this->makeLinkPair();

        $this->assertTrue(EnsurePublicStorageLink::ensure($link, $target, true));
        $this->assertFileExists($link);
        $this->assertSame(realpath($target), realpath($link));

        // Re-running must not attempt to recreate or overwrite the link.
        $this->assertTrue(EnsurePublicStorageLink::ensure($link, $target, true));
        $this->assertSame(realpath($target), realpath($link));
    }

    public function test_ensure_fails_loudly_when_link_path_is_occupied_outside_testing(): void
    {
        [$target, $link] = $this->makeLinkPair();
        file_put_contents($link, 'a plain file is not a storage link');
        $this->tempLink = $link;

        $this->app->detectEnvironment(fn () => 'production');

        try {
            EnsurePublicStorageLink::ensure($link, $target, true);
            $this->fail('Expected the deploy guard to throw outside testing.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('does not resolve to storage/app/public', $e->getMessage());
        }
    }

    public function test_ensure_is_graceful_in_testing_when_the_link_is_broken(): void
    {
        [$target, $link] = $this->makeLinkPair();
        file_put_contents($link, 'broken');
        $this->tempLink = $link;

        // `php artisan test` boots the app from .env before phpunit.xml is
        // applied, so pin the environment to exercise the graceful path.
        $this->app->detectEnvironment(fn () => 'testing');
        $this->assertFalse(EnsurePublicStorageLink::ensure($link, $target));
    }

    public function test_public_storage_link_resolves_files_written_to_the_public_disk(): void
    {
        EnsurePublicStorageLink::ensure(failLoudly: true);

        $name = 'seed/__link_probe_'.Str::lower(Str::random(10)).'.txt';
        $absolute = storage_path('app/public/'.$name);
        file_put_contents($absolute, 'link-ok');

        try {
            $this->assertFileExists($absolute);
            $this->assertFileExists(public_path('storage/'.$name));
            $this->assertSame('link-ok', file_get_contents(public_path('storage/'.$name)));
            $this->assertStringStartsWith('/storage/seed/', '/storage/'.$name);
        } finally {
            @unlink($absolute);
        }
    }

    public function test_gd_guard_throws_outside_testing_and_is_graceful_in_testing(): void
    {
        $this->assertTrue(SeederPreconditions::requireGd('product images', true));

        $this->app->detectEnvironment(fn () => 'production');
        try {
            SeederPreconditions::requireGd('product images', false);
            $this->fail('Expected the GD guard to throw outside testing.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('GD extension', $e->getMessage());
            $this->assertStringContainsString('product images', $e->getMessage());
        }

        $this->app->detectEnvironment(fn () => 'testing');
        $this->assertFalse(SeederPreconditions::requireGd('product images', false));
    }

    public function test_dead_placeholder_hosts_are_detected_without_flagging_custom_urls(): void
    {
        $this->assertTrue(SeederPreconditions::isDeadExternalImageUrl(
            'https://via.placeholder.com/640x480.png/0000ee?text=scholarship'
        ));
        $this->assertTrue(SeederPreconditions::isDeadExternalImageUrl('http://dummyimage.com/600x400.png'));
        $this->assertFalse(SeederPreconditions::isDeadExternalImageUrl('https://cdn.example.com/custom.png'));
        $this->assertFalse(SeederPreconditions::isDeadExternalImageUrl('/storage/seed/products/1.png'));
        $this->assertFalse(SeederPreconditions::isDeadExternalImageUrl(null));
    }

    /** @return array{0: string, 1: string} */
    private function makeLinkPair(): array
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'en-storage-link-'.Str::lower(Str::random(10));
        mkdir($root, 0777, true);
        $this->tempDirs[] = $root;

        $target = $root.DIRECTORY_SEPARATOR.'target';
        mkdir($target);
        $this->tempLink = $root.DIRECTORY_SEPARATOR.'link';

        return [$target, $this->tempLink];
    }

    private function removePath(string $path): void
    {
        if (is_link($path)) {
            @unlink($path);

            return;
        }
        if (is_dir($path)) {
            foreach (glob($path.DIRECTORY_SEPARATOR.'*') ?: [] as $child) {
                $this->removePath($child);
            }
            @rmdir($path);

            return;
        }
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}
