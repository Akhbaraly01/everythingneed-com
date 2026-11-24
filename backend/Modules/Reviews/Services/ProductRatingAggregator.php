<?php

namespace Modules\Reviews\Services;

use Core\Services\Contracts\ProductRatingInterface;
use Modules\Reviews\Entities\Review;

/**
 * Keeps `products.rating` / `products.reviews_count` derived from the live
 * (approved) product reviews instead of hand-maintained seed values.
 *
 * Called after every create / update / delete / moderation transition that
 * touches a `product` review, so discovery, the product page, JSON-LD and
 * home rails all read the same aggregate.
 */
class ProductRatingAggregator
{
    public function __construct(
        private ProductRatingInterface $products
    ) {}

    public function sync(string $productId): void
    {
        $stats = Review::query()
            ->where('reviewable_type', 'product')
            ->where('reviewable_id', $productId)
            ->whereIn('status', Review::VISIBLE_STATUSES)
            ->selectRaw('count(*) as reviews_total, avg(rating) as rating_average')
            ->first();

        $total = (int) ($stats->reviews_total ?? 0);

        $this->products->updateRating(
            $productId,
            $total > 0 ? round((float) ($stats->rating_average ?? 0), 1) : null,
            $total
        );
    }
}
