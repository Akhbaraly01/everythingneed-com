<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RuntimeException;

/**
 * Copy committed seed imagery from the public disk back into the repository's
 * seeder asset folder so a fresh `db:seed` can reproduce the real photos.
 *
 *   php artisan app:seed-assets            copy files that are not in assets yet
 *   php artisan app:seed-assets --force    overwrite existing asset files
 *
 * Idempotent by default: files already present under database/seeders/assets
 * are skipped. This is the on-demand alternative to committing a second copy
 * of the (large) seed image tree.
 */
class SeedAssetsCommand extends Command
{
    protected $signature = 'app:seed-assets
        {--force : Overwrite existing files in database/seeders/assets}';

    protected $description = 'Sync storage/app/public/seed/** into database/seeders/assets/** (idempotent)';

    public function handle(): int
    {
        $source = storage_path('app/public/seed');
        $destination = base_path('database/seeders/assets');

        if (! is_dir($source)) {
            $this->components->error("Seed image source [$source] does not exist.");

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        $copied = 0;
        $skipped = 0;
        $bytes = 0;

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)
            );
        } catch (\Throwable $e) {
            throw new RuntimeException("Unable to read [$source]: {$e->getMessage()}");
        }

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if (! $file->isFile()) {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($source) + 1);
            $target = $destination.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);

            if (is_file($target) && ! $force) {
                $skipped++;

                continue;
            }

            $directory = dirname($target);
            if (! is_dir($directory) && ! @mkdir($directory, 0777, true) && ! is_dir($directory)) {
                throw new RuntimeException("Unable to create asset directory [$directory].");
            }

            $size = (int) $file->getSize();
            if (! @copy($file->getPathname(), $target)) {
                throw new RuntimeException("Unable to copy [{$file->getPathname()}] to [$target].");
            }

            $copied++;
            $bytes += $size;
        }

        $this->components->info(sprintf(
            'Seed assets synced: %d copied (%s), %d skipped, source %s.',
            $copied,
            number_format($bytes / 1048576, 2).' MB',
            $skipped,
            $source
        ));

        return self::SUCCESS;
    }
}
