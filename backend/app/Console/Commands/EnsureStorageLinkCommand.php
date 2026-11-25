<?php

namespace App\Console\Commands;

use App\Support\EnsurePublicStorageLink;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Deploy/seed guard: recreate the gitignored public/storage link without
 * invoking `artisan` from application code or from an HTTP request.
 *
 *   php artisan app:ensure-storage-link
 */
class EnsureStorageLinkCommand extends Command
{
    protected $signature = 'app:ensure-storage-link';

    protected $description = 'Ensure public/storage is linked to storage/app/public (idempotent deploy/seed guard)';

    public function handle(): int
    {
        try {
            EnsurePublicStorageLink::ensure(failLoudly: true);
        } catch (RuntimeException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info('public/storage is linked to storage/app/public.');

        return self::SUCCESS;
    }
}
