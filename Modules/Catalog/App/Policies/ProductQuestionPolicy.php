<?php

namespace Modules\Catalog\App\Policies;

use Modules\UserManager\App\Models\User;
use Modules\Catalog\App\Models\ProductQuestion;

class ProductQuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ProductQuestion $question): bool
    {
        return true;
    }

    public function answer(User $user, ProductQuestion $question): bool
    {
        return true;
    }

    public function update(User $user, ProductQuestion $question): bool
    {
        return $this->answer($user, $question);
    }
}
