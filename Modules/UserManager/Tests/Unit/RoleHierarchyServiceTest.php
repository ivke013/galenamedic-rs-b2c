<?php

namespace Modules\UserManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\App\Services\RoleHierarchyService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleHierarchyServiceTest extends TestCase
{
    use RefreshDatabase;

    protected RoleHierarchyService $service;

    protected User $superAdmin;

    protected User $admin;

    protected User $manager;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'admin_management.admin.view', 'admin_management.admin.update', 'admin_management.admin.delete',
            'admin_management.super_admin.view',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
        ];
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);

        $superAdminRole->syncPermissions(Permission::all());
        $adminRole->syncPermissions(['users.view', 'users.create', 'users.update', 'users.delete', 'roles.view', 'roles.create', 'roles.update', 'roles.delete']);
        $managerRole->syncPermissions(['users.view']);
        $userRole->syncPermissions([]);

        $this->superAdmin = User::factory()->create(['email' => 'super@example.com']);
        $this->superAdmin->assignRole('Super Admin');

        $this->admin = User::factory()->create(['email' => 'admin@example.com']);
        $this->admin->assignRole('Admin');

        $this->manager = User::factory()->create(['email' => 'manager@example.com']);
        $this->manager->assignRole('Manager');

        $this->user = User::factory()->create(['email' => 'user@example.com']);
        $this->user->assignRole('User');

        $this->service = app(RoleHierarchyService::class);
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function test_get_level_returns_highest_role_level(): void
    {
        $this->assertEquals(400, $this->service->getLevel($this->superAdmin));
        $this->assertEquals(300, $this->service->getLevel($this->admin));
        $this->assertEquals(200, $this->service->getLevel($this->manager));
        $this->assertEquals(100, $this->service->getLevel($this->user));
    }

    public function test_get_level_user_without_roles_returns_zero(): void
    {
        $noRole = User::factory()->create();
        $this->assertEquals(0, $this->service->getLevel($noRole));
    }

    public function test_is_super_admin(): void
    {
        $this->assertTrue($this->service->isSuperAdmin($this->superAdmin));
        $this->assertFalse($this->service->isSuperAdmin($this->admin));
    }

    public function test_can_view_user_super_admin_can_view_all(): void
    {
        $this->assertTrue($this->service->canViewUser($this->superAdmin, $this->admin));
        $this->assertTrue($this->service->canViewUser($this->superAdmin, $this->user));
    }

    public function test_can_view_user_actor_can_view_self(): void
    {
        $this->assertTrue($this->service->canViewUser($this->admin, $this->admin));
    }

    public function test_can_view_user_admin_can_view_lower_level(): void
    {
        $this->assertTrue($this->service->canViewUser($this->admin, $this->manager));
        $this->assertTrue($this->service->canViewUser($this->admin, $this->user));
    }

    public function test_can_view_user_admin_cannot_view_super_admin(): void
    {
        $this->assertFalse($this->service->canViewUser($this->admin, $this->superAdmin));
    }

    public function test_can_view_user_admin_with_permission_can_view_admin(): void
    {
        $this->admin->givePermissionTo('admin_management.admin.view');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $this->assertTrue($this->service->canViewUser($this->admin, $otherAdmin));
    }

    public function test_can_act_on_super_admin_can_act_on_all(): void
    {
        $this->assertTrue($this->service->canActOn($this->superAdmin, $this->admin));
        $this->assertTrue($this->service->canActOn($this->superAdmin, $this->user));
    }

    public function test_can_act_on_admin_can_act_on_lower_level(): void
    {
        $this->assertTrue($this->service->canActOn($this->admin, $this->manager));
        $this->assertTrue($this->service->canActOn($this->admin, $this->user));
    }

    public function test_can_act_on_admin_cannot_act_on_super_admin(): void
    {
        $this->assertFalse($this->service->canActOn($this->admin, $this->superAdmin));
    }

    public function test_can_act_on_admin_with_permission_can_act_on_admin(): void
    {
        $this->admin->givePermissionTo('admin_management.admin.update');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $this->assertTrue($this->service->canActOn($this->admin, $otherAdmin));
    }

    public function test_can_delete_user_super_admin_cannot_be_deleted(): void
    {
        $this->assertFalse($this->service->canDeleteUser($this->admin, $this->superAdmin));
        $this->assertFalse($this->service->canDeleteUser($this->superAdmin, $this->superAdmin));
    }

    public function test_can_delete_user_super_admin_can_delete_admin(): void
    {
        $this->assertTrue($this->service->canDeleteUser($this->superAdmin, $this->admin));
    }

    public function test_can_delete_user_admin_can_delete_lower_level(): void
    {
        $this->assertTrue($this->service->canDeleteUser($this->admin, $this->manager));
        $this->assertTrue($this->service->canDeleteUser($this->admin, $this->user));
    }

    public function test_can_delete_user_admin_without_permission_cannot_delete_admin(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $this->assertFalse($this->service->canDeleteUser($this->admin, $otherAdmin));
    }

    public function test_can_delete_user_admin_with_permission_can_delete_admin(): void
    {
        $this->admin->givePermissionTo('admin_management.admin.delete');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $this->assertTrue($this->service->canDeleteUser($this->admin, $otherAdmin));
    }

    public function test_can_modify_role_super_admin_can_modify_all(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $adminRole = Role::where('name', 'Admin')->first();
        $managerRole = Role::where('name', 'Manager')->first();

        $this->assertTrue($this->service->canModifyRole($this->superAdmin, $superAdminRole));
        $this->assertTrue($this->service->canModifyRole($this->superAdmin, $adminRole));
        $this->assertTrue($this->service->canModifyRole($this->superAdmin, $managerRole));
    }

    public function test_can_modify_role_admin_cannot_modify_super_admin_role(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $this->assertFalse($this->service->canModifyRole($this->admin, $superAdminRole));
    }

    public function test_can_modify_role_admin_can_modify_admin_role(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $this->assertTrue($this->service->canModifyRole($this->admin, $adminRole));
    }

    public function test_can_modify_role_admin_can_modify_manager_role(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $this->assertTrue($this->service->canModifyRole($this->admin, $managerRole));
    }

    public function test_can_modify_role_null_actor_returns_false(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $this->assertFalse($this->service->canModifyRole(null, $managerRole));
    }

    public function test_can_delete_role_super_admin_can_delete_all(): void
    {
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $this->assertTrue($this->service->canDeleteRole($this->superAdmin, $editorRole));
    }

    public function test_can_delete_role_admin_cannot_delete_admin_role(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $this->assertFalse($this->service->canDeleteRole($this->admin, $adminRole));
    }

    public function test_can_delete_role_admin_cannot_delete_super_admin_role(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $this->assertFalse($this->service->canDeleteRole($this->admin, $superAdminRole));
    }

    public function test_can_delete_role_admin_can_delete_manager_role(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $this->assertTrue($this->service->canDeleteRole($this->admin, $managerRole));
    }

    public function test_assignable_role_names_super_admin_gets_all(): void
    {
        $allRoles = ['Super Admin' => 'Super Admin', 'Admin' => 'Admin', 'Manager' => 'Manager', 'User' => 'User'];
        $assignable = $this->service->assignableRoleNames($this->superAdmin, $allRoles);
        $this->assertEquals(['Super Admin', 'Admin', 'Manager', 'User'], $assignable);
    }

    public function test_assignable_role_names_admin_excludes_admin_and_super_admin(): void
    {
        $allRoles = ['Super Admin' => 'Super Admin', 'Admin' => 'Admin', 'Manager' => 'Manager', 'User' => 'User'];
        $assignable = $this->service->assignableRoleNames($this->admin, $allRoles);
        $this->assertNotContains('Admin', $assignable);
        $this->assertNotContains('Super Admin', $assignable);
        $this->assertContains('Manager', $assignable);
        $this->assertContains('User', $assignable);
    }

    public function test_assignable_role_names_empty_input_returns_empty(): void
    {
        $this->assertEquals([], $this->service->assignableRoleNames($this->admin, []));
    }

    public function test_filter_assignable_roles_returns_filtered_array(): void
    {
        $allRoles = ['Super Admin' => 'Super Admin', 'Admin' => 'Admin', 'Manager' => 'Manager', 'User' => 'User'];
        $filtered = $this->service->filterAssignableRoles($this->admin, $allRoles);
        $this->assertArrayNotHasKey('Admin', $filtered);
        $this->assertArrayNotHasKey('Super Admin', $filtered);
        $this->assertArrayHasKey('Manager', $filtered);
        $this->assertArrayHasKey('User', $filtered);
    }
}
