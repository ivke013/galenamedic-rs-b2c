<?php

namespace Modules\Cms\App\Policies;

use Modules\Cms\App\Models\Menu;
use Modules\UserManager\App\Models\User;

class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.menus.view');
    }

    public function view(User $user, Menu $menu): bool
    {
        return $user->can('cms.menus.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.menus.create');
    }

    public function update(User $user, Menu $menu): bool
    {
        return $user->can('cms.menus.update');
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->can('cms.menus.delete');
    }
}
