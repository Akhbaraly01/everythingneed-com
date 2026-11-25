<?php

namespace Database\Seeders\Support;

use RuntimeException;

/**
 * Shared preconditions for the image seeders.
 *
 * Kept in one place so both seeders fail identically when a fresh database
 * cannot actually be seeded: a missing GD extension used to make them return
 * silently, leaving dead external image URLs in the database.
 */
final class SeederPreconditions
{
    /**
     * Known-dead external placeholder hosts. These are not "custom images" —
     * they are the old faker-generated URLs that 404 forever, so a seed run
     * must replace them with local /storage/seed/... files.
     */
    private const DEAD_HOST_PATTERN = '~^https?://[^/]*(?:via\.placeholder\.com|placehold\.it|placehold\.co|dummyimage\.com|placeimg\.com|loremflickr\.com|fakeimg\.pl)~i';

    /**
     * True when the seeder may render artwork. In testing a missing GD is
     * tolerated (coverage of that path is explicit in the Seed tests); in
     * every other environment it is a hard, actionable error.
     */
    public static function requireGd(string $feature, ?bool $available = null): bool
    {
        if ($available ?? extension_loaded('gd')) {
            return true;
        }

        if (app()->environment('testing')) {
            return false;
        }

        throw new RuntimeException(
            "The GD extension is required to seed {$feature}. Install/enable php-gd and re-run `php artisan db:seed`."
        );
    }

    /** Whether a URL points at one of the known dead placeholder services. */
    public static function isDeadExternalImageUrl(?string $url): bool
    {
        $url = trim((string) $url);

        return $url !== '' && preg_match(self::DEAD_HOST_PATTERN, $url) === 1;
    }
}
