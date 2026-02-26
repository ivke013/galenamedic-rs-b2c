<?php

namespace Modules\Catalog\App\Policies;

use Modules\UserManager\App\Models\User;
use Modules\Catalog\App\Models\Product;

class ProductPolicy
{
    /**
     * Determine whether the user can update the product.
     * Products use permission: null in menu - any authenticated user can edit.
     */
    public function update(User $user, Product $product): bool
    {
        return true;
    }
}
