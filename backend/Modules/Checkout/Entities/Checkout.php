<?php

namespace Modules\Checkout\Entities;

/**
 * G11: a policy target, not a database entity.
 *
 * Checkout is an action spanning cart + order + payment, so there is no
 * single Eloquent row to attach a policy to. Laravel's Gate resolves
 * policies from any class-string argument, so this marker gives the
 * dedicated CheckoutPolicy an idiomatic, discoverable subject:
 *
 *     Gate::authorize('place', Checkout::class);
 *
 * Keeping it in Entities/ (rather than inventing a table) preserves the
 * modular-monolith convention without adding schema that nothing owns.
 */
final class Checkout
{
    private function __construct()
    {
    }
}
