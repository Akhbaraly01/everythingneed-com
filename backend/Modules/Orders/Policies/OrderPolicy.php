<?php

namespace Modules\Orders\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Orders\Entities\Order;
use Modules\Orders\Entities\OrderItem;

/**
 * G12: this policy now governs the marketplace commerce Order, not the
 * legacy pharmacy MedicineOrder (which has its own MedicineOrderPolicy).
 *
 * The rules mirror ProductOrderController's previous inline checks so the
 * controller stays the owner of HTTP response shapes while authorization
 * becomes explicit, registered and independently testable.
 */
class OrderPolicy
{
    use HandlesAuthorization;

    private const ADMIN_ROLES = ['super_admin', 'administrator'];

    private function isTradableAccount(User $user): bool
    {
        return $user->suspended_at === null && $user->deleted_at === null;
    }

    private function hasAdminRole(User $user): bool
    {
        foreach (self::ADMIN_ROLES as $role) {
            if ($user->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    private function isVendorOf(User $user, Order $order): bool
    {
        $vendorId = $user->vendor?->id;

        return $vendorId !== null
            && OrderItem::where('order_id', $order->id)
                ->where('vendor_id', $vendorId)
                ->exists();
    }

    public function viewAny(User $user): bool
    {
        return $this->isTradableAccount($user);
    }

    /**
     * Customer, the vendor fulfilling one of the order's lines, or staff.
     */
    public function view(User $user, Order $order): bool
    {
        if (! $this->isTradableAccount($user)) {
            return false;
        }

        return (string) $order->user_id === (string) $user->id
            || $this->isVendorOf($user, $order)
            || $this->hasAdminRole($user);
    }

    public function track(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function create(User $user): bool
    {
        return $this->isTradableAccount($user);
    }

    /**
     * Access only. Whether the order is in a cancellable/completable state
     * is a business rule and stays in the controller (422, not 403).
     */
    public function cancel(User $user, Order $order): bool
    {
        if (! $this->isTradableAccount($user)) {
            return false;
        }

        return (string) $order->user_id === (string) $user->id
            || $this->hasAdminRole($user);
    }

    public function complete(User $user, Order $order): bool
    {
        return $this->isTradableAccount($user)
            && (string) $order->user_id === (string) $user->id;
    }
}
