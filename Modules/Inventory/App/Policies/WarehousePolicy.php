<?php

namespace Modules\Inventory\App\Policies;

use Modules\Inventory\App\Models\Warehouse;
use Modules\UserManager\App\Models\User;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $user->can('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.manage');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $user->can('inventory.manage');
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $user->can('inventory.manage');
    }
}
