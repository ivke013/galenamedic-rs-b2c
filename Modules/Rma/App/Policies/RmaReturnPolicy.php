<?php

namespace Modules\Rma\App\Policies;

use Modules\Rma\App\Models\RmaReturn;
use Modules\UserManager\App\Models\User;

class RmaReturnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, RmaReturn $rma): bool
    {
        return $user->can('orders.view');
    }

    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function update(User $user, RmaReturn $rma): bool
    {
        return $user->can('orders.manage');
    }
}
