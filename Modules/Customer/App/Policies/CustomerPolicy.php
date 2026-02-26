<?php

namespace Modules\Customer\App\Policies;

use Modules\Customer\App\Models\Customer;
use Modules\UserManager\App\Models\User;

class CustomerPolicy
{
    /**
     * View list of customers (admin).
     */
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    /**
     * View single customer.
     */
    public function view(User $user, Customer $customer): bool
    {
        return $user->can('customers.view');
    }

    /**
     * Create customer.
     */
    public function create(User $user): bool
    {
        return $user->can('customers.manage');
    }

    /**
     * Update customer.
     */
    public function update(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage');
    }

    /**
     * Delete customer.
     */
    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('customers.manage');
    }
}
