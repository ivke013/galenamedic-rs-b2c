<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;

/**
 * DefaultUsersSeeder – pri kreiranju aplikacije kreira tačno:
 * - jednog Super Admin korisnika
 * - jednog Admin korisnika
 * - po jednog korisnika sa ulogama Manager i User (demo)
 * i uklanja sve ostale korisnike koji su imali admin/Super Admin ulogu (iz prethodnih seedova).
 *
 * Admina može da kreira samo Super Admin. Običan Admin može da kreira samo niže uloge (Manager, User).
 */
class DefaultUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Očekuje se da je RolesAndPermissionsSeeder već pokrenut (DatabaseSeeder redosled).
        $superAdminUser = $this->createOrUpdateSuperAdmin();
        $adminUser = $this->createOrUpdateAdmin();

        $this->removeOtherAdminUsers([$superAdminUser->id, $adminUser->id]);

        $this->createDemoManagerAndUser();
    }

    private function createOrUpdateSuperAdmin(): User
    {
        $email = config('usermanager.default_super_admin_email', env('DEFAULT_SUPER_ADMIN_EMAIL', 'super@example.com'));
        $password = config('usermanager.default_super_admin_password', env('DEFAULT_SUPER_ADMIN_PASSWORD', 'password'));

        $user = User::withTrashed()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'password' => Hash::make($password),
            ]
        );

        if ($user->trashed()) {
            $user->restore();
        }

        $user->syncRoles(['Super Admin']);
        $user->update(['password' => Hash::make($password)]);

        return $user;
    }

    private function createOrUpdateAdmin(): User
    {
        $email = config('usermanager.default_admin_email', env('DEFAULT_ADMIN_EMAIL', 'admin@example.com'));
        $password = config('usermanager.default_admin_password', env('DEFAULT_ADMIN_PASSWORD', 'password'));

        $user = User::withTrashed()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin',
                'first_name' => 'Admin',
                'last_name' => 'Sistema',
                'password' => Hash::make($password),
            ]
        );

        if ($user->trashed()) {
            $user->restore();
        }

        $user->syncRoles(['Admin']);
        $user->update(['password' => Hash::make($password)]);

        return $user;
    }

    /**
     * Uklanja sve ostale korisnike koji imaju ulogu Super Admin ili Admin (iz starog seeda).
     */
    private function removeOtherAdminUsers(array $keepUserIds): void
    {
        $adminRoleNames = ['Super Admin', 'Admin'];

        User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $adminRoleNames))
            ->whereNotIn('id', $keepUserIds)
            ->each(function (User $user) {
                $user->syncRoles([]);
                $user->delete();
            });
    }

    private function createDemoManagerAndUser(): void
    {
        $managerEmail = config('usermanager.default_manager_email', env('DEFAULT_MANAGER_EMAIL', 'manager@example.com'));
        $userEmail = config('usermanager.default_user_email', env('DEFAULT_USER_EMAIL', 'user@example.com'));
        $password = config('usermanager.default_demo_password', env('DEFAULT_DEMO_PASSWORD', 'password'));

        $manager = User::firstOrCreate(
            ['email' => $managerEmail],
            [
                'name' => 'Manager Demo',
                'first_name' => 'Manager',
                'last_name' => 'Demo',
                'password' => Hash::make($password),
            ]
        );
        if (!$manager->hasRole('Manager')) {
            $manager->syncRoles(['Manager']);
        }

        $user = User::firstOrCreate(
            ['email' => $userEmail],
            [
                'name' => 'User Demo',
                'first_name' => 'User',
                'last_name' => 'Demo',
                'password' => Hash::make($password),
            ]
        );
        if (!$user->hasRole('User')) {
            $user->syncRoles(['User']);
        }
    }
}
