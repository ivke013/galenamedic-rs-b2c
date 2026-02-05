<?php

namespace Modules\UserManager\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\UserManager\App\Models\User;

class UserManagerService
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->when(!empty($filters['search']), fn (Builder $q) => $q->where(function (Builder $q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term);
            }))
            ->when(!empty($filters['role']), fn (Builder $q) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $filters['role'])))
            ->when(!empty($filters['two_step']), fn (Builder $q) => $q->whereNotNull('two_factor_confirmed_at'))
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }
}
