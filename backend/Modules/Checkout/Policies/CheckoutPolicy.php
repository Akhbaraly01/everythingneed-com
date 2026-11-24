<?php

namespace Modules\Checkout\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Checkout\Entities\Cart;

/**
 * G11: policy-level guard for the checkout action itself.
 *
 * The checkout step is the highest-value mutation in the commerce flow
 * (it reserves stock and creates an order), so it must not rely solely on
 * "auth:sanctum". A suspended account, a foreign cart, or an empty cart
 * is rejected here before any money or inventory is touched.
 */
class CheckoutPolicy
{
    use HandlesAuthorization;

    private function isTradableAccount(User $user): bool
    {
        return $user->suspended_at === null && $user->deleted_at === null;
    }

    private function canCheckout(User $user, ?Cart $cart = null): bool
    {
        if (! $this->isTradableAccount($user)) {
            return false;
        }

        return $cart === null || (string) $cart->user_id === (string) $user->id;
    }

    public function view(User $user, ?Cart $cart = null): bool
    {
        return $this->canCheckout($user, $cart);
    }

    public function place(User $user, ?Cart $cart = null): bool
    {
        if (! $this->canCheckout($user, $cart)) {
            return false;
        }

        // Class-level checks only assert the account state; the concrete
        // cart is checked by PlaceProductOrder. When a cart is supplied,
        // refuse an empty basket explicitly.
        return $cart === null || $cart->items()->exists();
    }

    public function pay(User $user, ?Cart $cart = null): bool
    {
        return $this->canCheckout($user, $cart);
    }
}
