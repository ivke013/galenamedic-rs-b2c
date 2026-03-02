<?php

namespace Modules\Inventory\App\Policies;

use Modules\Inventory\App\Models\InventoryStock;
use Modules\UserManager\App\Models\User;

class InventoryStockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function view(User $user, InventoryStock $stock): bool
    {
        return $user->can('inventory.view');
    }
}
