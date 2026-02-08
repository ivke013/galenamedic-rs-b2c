<?php

namespace Modules\UserManager\App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\UserManager\App\Models\User;

/**
 * Servis za listu korisnika: paginacija i izvoz sa filterima (pretraga, uloga, status, verifikacija, datumi) i sortiranjem.
 */
class UserManagerService
{
    /** Zajednički query sa filterima i sortiranjem (koristi se za paginate i export). */
    private function baseQuery(array $filters): Builder
    {
        $query = User::query()
            ->with(['roles', 'latestSession']);

        // trashed: '' = samo aktivni, 'with' = uključi obrisane, 'only' = samo obrisani
        $trashed = $filters['trashed'] ?? $filters['with_deleted'] ?? '';
        if ($trashed === 'with' || $trashed === '1' || $trashed === true) {
            $query->withTrashed();
        } elseif ($trashed === 'only') {
            $query->onlyTrashed();
        }

        return $query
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
            ->when(!empty($filters['sort']), function (Builder $q) use ($filters) {
                $column = $filters['sort'];
                $dir = strtolower($filters['sort_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
                $allowed = ['name', 'email', 'role', 'status', 'email_verified_at', 'last_login', 'created_at'];
                if (! in_array($column, $allowed, true)) {
                    $column = 'created_at';
                    $dir = 'desc';
                }
                if ($column === 'name') {
                    $q->orderBy('first_name', $dir)->orderBy('last_name', $dir)->orderBy('name', $dir);
                } elseif ($column === 'role') {
                    // U bazi je model_type = 'App\Models\User' (morph map u AppServiceProvider)
                    $q->orderByRaw(
                        '(SELECT MIN(r.name) FROM model_has_roles mhr INNER JOIN roles r ON r.id = mhr.role_id WHERE mhr.model_id = users.id AND mhr.model_type = ?) ' . $dir,
                        ['App\Models\User']
                    );
                } elseif ($column === 'email_verified_at') {
                    $q->orderByRaw('email_verified_at IS NULL ' . ($dir === 'asc' ? 'ASC' : 'DESC'))
                        ->orderBy('email_verified_at', $dir);
                } elseif ($column === 'last_login') {
                    // Poslednje logovanje = MAX(last_activity) iz user_sessions; korisnici bez sesije na kraj
                    $sub = '(SELECT MAX(us.last_activity) FROM user_sessions us WHERE us.user_id = users.id)';
                    $q->orderByRaw($sub . ' IS NULL ASC')->orderByRaw($sub . ' ' . $dir);
                } else {
                    $q->orderBy($column, $dir);
                }
            })
            ->when(empty($filters['sort']), fn (Builder $q) => $q->orderBy('created_at', 'desc'));
    }

    /** Paginirana lista korisnika sa filterima i sortiranjem. */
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
