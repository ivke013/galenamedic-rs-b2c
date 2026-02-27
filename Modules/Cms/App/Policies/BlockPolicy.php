<?php

namespace Modules\Cms\App\Policies;

use Modules\Cms\App\Models\Block;
use Modules\UserManager\App\Models\User;

class BlockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.blocks.view');
    }

    public function view(User $user, Block $block): bool
    {
        return $user->can('cms.blocks.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.blocks.create');
    }

    public function update(User $user, Block $block): bool
    {
        return $user->can('cms.blocks.update');
    }

    public function delete(User $user, Block $block): bool
    {
        return $user->can('cms.blocks.delete');
    }
}
