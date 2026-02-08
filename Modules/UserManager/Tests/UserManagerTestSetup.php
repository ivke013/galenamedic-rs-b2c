<?php

namespace Modules\UserManager\Tests;

use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait UserManagerTestSetup
{
    protected User $superAdmin;

    protected User $admin;

    protected User $manager;

    protected User $user;

    protected function seedRolesAndPermissions(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'admin_management.admin.view', 'admin_management.admin.create',
            'admin_management.admin.update', 'admin_management.admin.delete',
            'admin_management.super_admin.view', 'admin_management.super_admin.create',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete',
        ];
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);

        $superAdminRole->syncPermissions(Permission::all());
        $adminRole->syncPermissions(['users.view', 'users.create', 'users.update', 'users.delete', 'roles.view', 'roles.create', 'roles.update', 'roles.delete', 'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete']);
        $managerRole->syncPermissions(['users.view']);
        $userRole->syncPermissions([]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    protected function seedAllPermissionsAndRoles(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'admin_management.admin.view', 'admin_management.admin.create',
            'admin_management.admin.update', 'admin_management.admin.delete',
            'admin_management.super_admin.view', 'admin_management.super_admin.create',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete',
            'settings.store.*', 'settings.theme.*', 'settings.localization.*',
        ];
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);

        $superAdminRole->syncPermissions(Permission::all());
        $adminRole->syncPermissions([
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.create', 'permissions.update', 'permissions.delete',
            'settings.store.*', 'settings.theme.*',
        ]);
        $managerRole->syncPermissions(['users.view']);
        $userRole->syncPermissions([]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    protected function createTestUsers(): void
    {
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'super@example.com',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@example.com',
        ]);
        $this->admin->assignRole('Admin');

        $this->manager = User::factory()->create([
            'name' => 'Manager Demo',
            'first_name' => 'Manager',
            'last_name' => 'Demo',
            'email' => 'manager@example.com',
            'status' => UserStatus::Active,
        ]);
        $this->manager->assignRole('Manager');

        $this->user = User::factory()->create([
            'name' => 'Regular User',
            'first_name' => 'Regular',
            'last_name' => 'User',
            'email' => 'user@example.com',
            'status' => UserStatus::Active,
        ]);
        $this->user->assignRole('User');
    }
}
