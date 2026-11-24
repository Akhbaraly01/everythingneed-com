<?php

namespace Modules\Orders\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Orders\Entities\MedicineOrder;

/**
 * G12: the legacy pharmacy order keeps its original rules after
 * OrderPolicy was re-pointed at the marketplace commerce Order entity.
 * Nothing is silently dropped — both order families now have an
 * explicit, registered policy.
 */
class MedicineOrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('super_admin') || $user->hasRole('customer_service');
    }

    public function view(User $user, MedicineOrder $order): bool
    {
        return $user->id === $order->user_id
            || $user->hasRole('super_admin')
            || $user->hasRole('customer_service');
    }

    public function create(User $user): bool
    {
        return $user->suspended_at === null;
    }

    public function cancel(User $user, MedicineOrder $order): bool
    {
        return $user->id === $order->user_id
            && in_array($order->status, ['pending', 'confirmed'], true);
    }
}
