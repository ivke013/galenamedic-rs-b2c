<?php

namespace Modules\Orders\App\Policies;

use Modules\Orders\App\Models\Invoice;
use Modules\UserManager\App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('orders.view');
    }

    /**
     * Create invoice for an order. Admin/manager only.
     */
    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('orders.manage');
    }
}
