<?php

namespace App\Support;

use RuntimeException;

/**
 * Idempotent deploy/seed guard for the public/storage -> storage/app/public link.
 *
 * A clean checkout has no public/storage (it is gitignored), so every
 * /storage/... URL 404s even though the files exist on the public disk. Laravel
 * ships `storage:link`, but that must never be invoked from an HTTP request.
 * This class performs the equivalent check directly and is safe to call from
 * a service provider's console boot or from an artisan command.
 */
final class EnsurePublicStorageLink
{
    /**
     * Ensure the link exists and resolves to the public disk root.
     *
     * @param  string|null  $link  link path (defaults to public/storage)
     * @param  string|null  $target  target directory (defaults to storage/app/public)
     * @param  bool|null  $failLoudly  defaults to true outside the testing environment
     */
    public static function ensure(?string $link = null, ?string $target = null, ?bool $failLoudly = null): bool
    {
        $link ??= public_path('storage');
        $target ??= storage_path('app/public');
        $failLoudly ??= ! app()->environment('testing');

        if (! is_dir($target) && ! @mkdir($target, 0777, true) && ! is_dir($target)) {
            return self::fail($failLoudly, "Storage target [$target] does not exist and could not be created.");
        }

        $targetReal = realpath($target);
        if ($targetReal === false) {
            return self::fail($failLoudly, "Storage target [$target] could not be resolved.");
        }

        // On Windows a directory junction reports is_link() === false, so
        // existence + realpath equality is the portable check. file_exists()
        // also catches a plain directory or a stray file at the link path.
        if (file_exists($link)) {
            $linkReal = realpath($link);
            if ($linkReal !== false && $linkReal === $targetReal) {
                return true;
            }

            return self::fail(
                $failLoudly,
                "[$link] exists but does not resolve to storage/app/public. Remove it and run `php artisan storage:link`."
            );
        }

        try {
            // Filesystem::link() handles POSIX symlinks and Windows /J junctions.
            @app('files')->link($target, $link);
        } catch (\Throwable $e) {
            return self::fail($failLoudly, "Unable to create [$link]: {$e->getMessage()}");
        }

        clearstatcache(true, $link);
        $linkReal = file_exists($link) ? realpath($link) : false;
        if ($linkReal === false || $linkReal !== $targetReal) {
            return self::fail(
                $failLoudly,
                "Unable to create [$link] (symlink or Windows junction unavailable). Run `php artisan storage:link` as a user with permission to create links."
            );
        }

        return true;
    }

    private static function fail(bool $failLoudly, string $message): bool
    {
        if ($failLoudly) {
            throw new RuntimeException($message);
        }

        return false;
    }
}
