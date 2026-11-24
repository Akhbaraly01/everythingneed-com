<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Modules\Checkout\Entities\Cart;
use Modules\Checkout\Entities\Checkout;
use Modules\Checkout\Policies\CartPolicy;
use Modules\Checkout\Policies\CheckoutPolicy;
use Modules\Orders\Entities\MedicineOrder;
use Modules\Orders\Entities\Order;
use Modules\Orders\Policies\MedicineOrderPolicy;
use Modules\Orders\Policies\OrderPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * G11 / G12: commerce policies are registered explicitly instead of
     * relying on namespace guessing. Module models live under
     * Modules\{Module}\Entities, which Laravel's default App\Policies
     * convention does not resolve reliably.
     *
     * OrderPolicy now targets the marketplace Order; the legacy pharmacy
     * MedicineOrder keeps its original rules in MedicineOrderPolicy.
     */
    protected $policies = [
        Cart::class => CartPolicy::class,
        Checkout::class => CheckoutPolicy::class,
        Order::class => OrderPolicy::class,
        MedicineOrder::class => MedicineOrderPolicy::class,
    ];

    public function boot(): void
    {
        //
    }
}
