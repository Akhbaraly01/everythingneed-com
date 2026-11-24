<?php

namespace Modules\Products\Services;

use Core\Services\Contracts\ProductRatingInterface;
use Modules\Products\Entities\Product;

/**
 * Owns the `products.rating` / `products.reviews_count` write so other
 * modules never touch the products table directly.
 */
class ProductRatingService implements ProductRatingInterface
{
    public function updateRating(string $id, ?float $rating, int $reviewsCount): void
    {
        Product::whereKey($id)->update([
            'rating' => $rating,
            'reviews_count' => $reviewsCount,
        ]);
    }
}
