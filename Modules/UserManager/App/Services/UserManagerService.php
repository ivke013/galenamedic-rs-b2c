<?php

namespace Modules\UserManager\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\UserManager\App\Models\User;

class UserManagerService
{
    /**
     * Bazni query sa filterima (zajednički za paginate i export).
     */
    private function baseQuery(array $filters): Builder
    {
        return User::query()
            ->with(['roles', 'latestSession'])
            ->when(!empty($filters['search']), fn (Builder $q) => $q->where(function (Builder $q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term);
            }))
            ->when(!empty($filters['role']), fn (Builder $q) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $filters['role'])))
            ->when(isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null, fn (Builder $q) => $q->where('status', (int) $filters['status']))
            ->when(!empty($filters['email_verification']), function (Builder $q) use ($filters) {
                if ($filters['email_verification'] === 'verified') {
                    $q->whereNotNull('email_verified_at');
                } elseif ($filters['email_verification'] === 'not_verified') {
                    $q->whereNull('email_verified_at');
                }
            })
            ->when(!empty($filters['created_from']), fn (Builder $q) => $q->whereDate('created_at', '>=', $filters['created_from']))
            ->when(!empty($filters['created_to']), fn (Builder $q) => $q->whereDate('created_at', '<=', $filters['created_to']))
            ->orderBy('created_at', 'desc');
    }

    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->baseQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Svi filtrirani korisnici (za export, bez paginacije).
     */
    public function export(array $filters): Collection
    {
        return $this->baseQuery($filters)->get();
    }
}
