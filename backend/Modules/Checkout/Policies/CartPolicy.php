<?php

namespace Modules\Checkout\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Checkout\Entities\Cart;

/**
 * G11: explicit, testable authorization for the cart surface.
 *
 * Route middleware (auth:sanctum) only proves that *someone* is signed in.
 * This policy owns the two invariants that actually matter: the actor's
 * account must still be usable, and the cart being touched must belong to
 * that actor. Keeping them here means they also hold when a cart operation
 * is invoked outside an HTTP request (jobs, commands, future transports).
 */
class CartPolicy
{
    use HandlesAuthorization;

    /**
     * A suspended or soft-deleted account may not trade, even if a session
     * or token was issued before the suspension landed.
     */
    private function isTradableAccount(User $user): bool
    {
        return $user->suspended_at === null && $user->deleted_at === null;
    }

    private function owns(User $user, ?Cart $cart): bool
    {
        return $cart === null || (string) $cart->user_id === (string) $user->id;
    }

    private function canMutate(User $user, ?Cart $cart = null): bool
    {
        return $this->isTradableAccount($user) && $this->owns($user, $cart);
    }

    public function viewAny(User $user): bool
    {
        return $this->isTradableAccount($user);
    }

    public function view(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }

    public function create(User $user): bool
    {
        return $this->isTradableAccount($user);
    }

    public function addItem(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }

    public function updateItem(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }

    public function removeItem(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }

    public function clear(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }

    public function applyCoupon(User $user, ?Cart $cart = null): bool
    {
        return $this->canMutate($user, $cart);
    }
}
