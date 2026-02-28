<?php

namespace Modules\Cms\App\Policies;

use Modules\Cms\App\Models\BlogCategory;
use Modules\UserManager\App\Models\User;

class BlogCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.blog.categories.view');
    }

    public function view(User $user, BlogCategory $category): bool
    {
        return $user->can('cms.blog.categories.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.blog.categories.create');
    }

    public function update(User $user, BlogCategory $category): bool
    {
        return $user->can('cms.blog.categories.update');
    }

    public function delete(User $user, BlogCategory $category): bool
    {
        return $user->can('cms.blog.categories.delete');
    }
}
