<?php

namespace Modules\Orders\App\Policies;

use Modules\Orders\App\Models\Shipment;
use Modules\UserManager\App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->can('orders.view');
    }

    /**
     * Create shipment. Admin/manager only.
     */
    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->can('orders.manage');
    }
}
