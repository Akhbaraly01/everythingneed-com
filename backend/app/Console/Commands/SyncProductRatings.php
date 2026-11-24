<?php

namespace App\Console\Commands;

use Core\Services\Contracts\ProductRatingInterface;
use Illuminate\Console\Command;
use Modules\Reviews\Entities\Review;

/**
 * Recomputes products.rating / products.reviews_count from the approved
 * product reviews. Idempotent; products without visible reviews are reset
 * to NULL rating / 0 count so seeded placeholder aggregates cannot survive.
 */
class SyncProductRatings extends Command
{
    protected $signature = 'products:sync-ratings {--chunk=200}';

    protected $description = 'Recompute product rating aggregates from approved reviews';

    public function handle(ProductRatingInterface $ratings): int
    {
        $aggregate = Review::query()
            ->where('reviewable_type', 'product')
            ->whereIn('status', Review::VISIBLE_STATUSES)
            ->selectRaw('reviewable_id, count(*) as reviews_total, avg(rating) as rating_average')
            ->groupBy('reviewable_id')
            ->cursor();

        $seen = 0;
        foreach ($aggregate as $row) {
            $ratings->updateRating(
                (string) $row->reviewable_id,
                (float) $row->rating_average !== 0.0 ? round((float) $row->rating_average, 1) : null,
                (int) $row->reviews_total,
            );
            $seen++;
        }

        // Any product carrying a non-zero aggregate with no visible review is
        // stale seed data: reset it honestly.
        $reviewedIds = Review::query()
            ->where('reviewable_type', 'product')
            ->whereIn('status', Review::VISIBLE_STATUSES)
            ->distinct()
            ->pluck('reviewable_id')
            ->all();

        $reset = \Modules\Products\Entities\Product::query()
            ->whereNotIn('id', $reviewedIds ?: ['00000000-0000-0000-0000-000000000000'])
            ->where(function ($q) {
                $q->whereNotNull('rating')->orWhere('reviews_count', '>', 0);
            })
            ->update(['rating' => null, 'reviews_count' => 0]);

        $this->info("Synced {$seen} product aggregates; reset {$reset} stale rows.");

        return self::SUCCESS;
    }
}
