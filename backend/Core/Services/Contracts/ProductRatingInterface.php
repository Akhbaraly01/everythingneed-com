<?php

namespace Core\Services\Contracts;

/**
 * Catalogue rating projection across module boundaries.
 * Implemented by Modules\Products.
 */
interface ProductRatingInterface
{
    /**
     * Persist the derived rating aggregate for one product.
     * Missing/soft-deleted products are left untouched.
     */
    public function updateRating(string $id, ?float $rating, int $reviewsCount): void;
}
