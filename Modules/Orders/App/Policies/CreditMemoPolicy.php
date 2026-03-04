<?php

namespace Modules\Orders\App\Policies;

use Modules\Orders\App\Models\CreditMemo;
use Modules\UserManager\App\Models\User;

class CreditMemoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, CreditMemo $creditMemo): bool
    {
        return $user->can('orders.view');
    }

    public function create(User $user): bool
    {
        return $user->can('orders.manage');
    }

    public function update(User $user, CreditMemo $creditMemo): bool
    {
        return $user->can('orders.manage');
    }
}
