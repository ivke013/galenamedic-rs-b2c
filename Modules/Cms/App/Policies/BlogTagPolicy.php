<?php

namespace Modules\Cms\App\Policies;

use Modules\Cms\App\Models\BlogTag;
use Modules\UserManager\App\Models\User;

class BlogTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.blog.tags.view');
    }

    public function view(User $user, BlogTag $tag): bool
    {
        return $user->can('cms.blog.tags.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.blog.tags.create');
    }

    public function update(User $user, BlogTag $tag): bool
    {
        return $user->can('cms.blog.tags.update');
    }

    public function delete(User $user, BlogTag $tag): bool
    {
        return $user->can('cms.blog.tags.delete');
    }
}
