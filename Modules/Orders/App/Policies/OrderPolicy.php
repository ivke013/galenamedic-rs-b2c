<?php

namespace Modules\Orders\App\Policies;

use Modules\Orders\App\Models\Order;
use Modules\UserManager\App\Models\User;

class OrderPolicy
{
    /**
     * View list of orders (admin).
     */
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    /**
     * Create new order from admin.
     */
    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    /**
     * View single order.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->can('orders.view');
    }

    /**
     * Update order (status, etc.) or create invoice/shipment. Admin/manager only.
     */
    public function update(User $user, Order $order): bool
    {
        return $user->can('orders.manage');
    }

    /**
     * Add note to order history. Allowed for support (orders.view + orders.add_note).
     */
    public function addNote(User $user, Order $order): bool
    {
        return $user->can('orders.view') && ($user->can('orders.manage') || $user->can('orders.add_note'));
    }
}
