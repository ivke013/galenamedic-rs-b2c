<?php

namespace Modules\Cms\App\Policies;

use Modules\Cms\App\Models\BlogPost;
use Modules\UserManager\App\Models\User;

class BlogPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.blog.view');
    }

    public function view(User $user, BlogPost $post): bool
    {
        return $user->can('cms.blog.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.blog.create');
    }

    public function update(User $user, BlogPost $post): bool
    {
        return $user->can('cms.blog.update');
    }

    public function delete(User $user, BlogPost $post): bool
    {
        return $user->can('cms.blog.delete');
    }
}
