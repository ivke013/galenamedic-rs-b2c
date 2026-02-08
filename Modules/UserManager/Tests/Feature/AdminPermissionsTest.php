<?php

namespace Modules\UserManager\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Enums\UserStatus;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature tests for all permissions in UserManager and related modules.
 * Tests each permission gate, inheritance, Admin vs Super Admin, admin_management, settings.
 */
class AdminPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected User $manager;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Theme::set('admin-default');
        $this->seedAllPermissionsAndRoles();
        $this->createTestUsers();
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
            'email' => 'super@example.com',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $this->admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
        $this->admin->assignRole('Admin');

        $this->manager = User::factory()->create([
            'name' => 'Manager Demo',
            'email' => 'manager@example.com',
            'status' => UserStatus::Active,
        ]);
        $this->manager->assignRole('Manager');

        $this->user = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'status' => UserStatus::Active,
        ]);
        $this->user->assignRole('User');
    }

    // --- users.view ---

    public function test_users_view_gates_index(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.users.index'));
        $response->assertForbidden();
    }

    public function test_users_view_gates_show(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.users.show', $this->manager));
        $response->assertForbidden();
    }

    public function test_users_view_gates_activity(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.users.activity', $this->manager));
        $response->assertForbidden();
    }

    public function test_users_view_gates_export(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.users.export'));
        $response->assertForbidden();
    }

    public function test_users_view_allows_manager(): void
    {
        $response = $this->actingAs($this->manager)->get(route('admin.users.index'));
        $response->assertOk();
    }

    // --- users.create ---

    public function test_users_create_gates_create_page(): void
    {
        $response = $this->actingAs($this->manager)->get(route('admin.users.create'));
        $response->assertForbidden();
    }

    public function test_users_create_gates_store(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'role' => 'User',
        ]);
        $response->assertForbidden();
    }

    public function test_users_create_allows_admin(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'role' => 'User',
        ]);
        $response->assertRedirect();
    }

    // --- users.update ---

    public function test_users_update_gates_edit(): void
    {
        $response = $this->actingAs($this->manager)->get(route('admin.users.edit', $this->user));
        $response->assertForbidden();
    }

    public function test_users_update_gates_update(): void
    {
        $response = $this->actingAs($this->manager)->put(route('admin.users.update', $this->user), [
            'name' => 'Updated',
            'email' => $this->user->email,
            'status' => UserStatus::Active->value,
        ]);
        $response->assertForbidden();
    }

    public function test_users_update_gates_toggle_status(): void
    {
        $response = $this->actingAs($this->manager)->post(route('admin.users.toggle-status', $this->user));
        $response->assertForbidden();
    }

    public function test_users_update_allows_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $this->user));
        $response->assertOk();
    }

    // --- users.delete ---

    public function test_users_delete_gates_destroy(): void
    {
        $target = User::factory()->create(['email' => 'target@example.com']);
        $target->assignRole('User');

        $response = $this->actingAs($this->manager)->delete(route('admin.users.destroy', $target));
        $response->assertForbidden();
    }

    public function test_users_delete_allows_admin(): void
    {
        $target = User::factory()->create(['email' => 'target@example.com']);
        $target->assignRole('User');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $target));
        $response->assertRedirect();
    }

    // --- roles.view ---

    public function test_roles_view_gates_index(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.roles.index'));
        $response->assertForbidden();
    }

    public function test_roles_view_allows_manager_with_permission(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->get(route('admin.roles.index'));
        $response->assertOk();
    }

    // --- roles.create ---

    public function test_roles_create_gates_create(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->get(route('admin.roles.create'));
        $response->assertForbidden();
    }

    public function test_roles_create_gates_store(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->post(route('admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => [],
        ]);
        $response->assertForbidden();
    }

    // --- roles.update ---

    public function test_roles_update_gates_edit(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->manager)->get(route('admin.roles.edit', $managerRole));
        $response->assertForbidden();
    }

    public function test_roles_update_gates_update(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->manager)->put(route('admin.roles.update', $managerRole), [
            'name' => 'Team Lead',
            'permissions' => ['users.view'],
        ]);
        $response->assertForbidden();
    }

    // --- roles.delete ---

    public function test_roles_delete_gates_destroy(): void
    {
        $this->manager->givePermissionTo('roles.view', 'roles.update');
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);

        $response = $this->actingAs($this->manager)->delete(route('admin.roles.destroy', $editorRole));
        $response->assertForbidden();
    }

    // --- Super Admin bypass ---

    public function test_super_admin_bypasses_users_view(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.index'));
        $response->assertOk();
    }

    public function test_super_admin_bypasses_users_create(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.users.store'), [
            'name' => 'SA Created',
            'email' => 'sacreated@example.com',
            'role' => 'User',
        ]);
        $response->assertRedirect();
    }

    public function test_super_admin_bypasses_roles_view(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));
        $response->assertOk();
    }

    public function test_super_admin_bypasses_roles_create(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.roles.store'), [
            'name' => 'SA Role',
            'permissions' => [],
        ]);
        $response->assertRedirect();
    }

    // --- admin_management.admin.view ---

    public function test_admin_without_admin_management_admin_view_cannot_view_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $otherAdmin));
        $response->assertForbidden();
    }

    public function test_admin_with_admin_management_admin_view_can_view_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');
        $this->admin->givePermissionTo('admin_management.admin.view');

        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $otherAdmin));
        $response->assertRedirect(route('admin.user-profile.overview.user', $otherAdmin));
    }

    // --- admin_management.admin.update ---

    public function test_admin_without_admin_management_admin_update_cannot_edit_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $otherAdmin));
        $response->assertForbidden();
    }

    public function test_admin_with_admin_management_admin_update_can_edit_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');
        $this->admin->givePermissionTo('admin_management.admin.update');

        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $otherAdmin));
        $response->assertOk();
    }

    // --- admin_management.admin.delete ---

    public function test_admin_without_admin_management_admin_delete_cannot_delete_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $otherAdmin));
        $response->assertForbidden();
    }

    public function test_admin_with_admin_management_admin_delete_can_delete_admin_user(): void
    {
        $otherAdmin = User::factory()->create(['email' => 'otheradmin@example.com']);
        $otherAdmin->assignRole('Admin');
        $this->admin->givePermissionTo('admin_management.admin.delete');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $otherAdmin));
        $response->assertRedirect();
    }

    // --- admin_management.super_admin.view ---

    public function test_admin_cannot_view_super_admin_due_to_role_hierarchy(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_admin_with_super_admin_view_permission_still_cannot_view_super_admin(): void
    {
        $this->admin->givePermissionTo('admin_management.super_admin.view');
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $response = $this->actingAs($this->admin)->get(route('admin.users.show', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_super_admin_can_view_super_admin(): void
    {
        $otherSuperAdmin = User::factory()->create(['email' => 'super2@example.com']);
        $otherSuperAdmin->assignRole('Super Admin');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.users.show', $otherSuperAdmin));
        $response->assertRedirect(route('admin.user-profile.overview.user', $otherSuperAdmin));
    }

    // --- admin_management: Super Admin cannot be edited/deleted by Admin ---

    public function test_admin_cannot_edit_super_admin_even_with_permissions(): void
    {
        $this->admin->givePermissionTo('admin_management.super_admin.view');

        $response = $this->actingAs($this->admin)->get(route('admin.users.edit', $this->superAdmin));
        $response->assertForbidden();
    }

    public function test_admin_cannot_delete_super_admin(): void
    {
        $this->admin->givePermissionTo('admin_management.admin.delete');

        $response = $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->superAdmin));
        $response->assertForbidden();
    }

    // --- Permission inheritance ---

    public function test_user_role_has_no_permissions(): void
    {
        $this->assertFalse($this->user->can('users.view'));
        $this->assertFalse($this->user->can('roles.view'));
    }

    public function test_manager_inherits_users_view_from_role(): void
    {
        $this->assertTrue($this->manager->can('users.view'));
        $this->assertFalse($this->manager->can('users.create'));
    }

    public function test_admin_inherits_users_and_roles_permissions(): void
    {
        $this->assertTrue($this->admin->can('users.view'));
        $this->assertTrue($this->admin->can('users.create'));
        $this->assertTrue($this->admin->can('roles.view'));
        $this->assertTrue($this->admin->can('roles.create'));
    }

    // --- settings permissions (Settings module uses canany; tested in Settings module) ---

    public function test_admin_has_settings_store_permission(): void
    {
        $this->assertTrue($this->admin->can('settings.store.*'));
    }

    public function test_manager_does_not_have_settings_permission(): void
    {
        $this->assertFalse($this->manager->can('settings.store.*'));
    }

    // --- Permission groups visibility in roles form ---

    public function test_admin_management_group_hidden_from_admin_in_roles_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertDontSee(__('usermanager::usermanager.permission_groups.admin_management'), false);
    }

    public function test_admin_management_group_visible_to_super_admin_in_roles_form(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.permission_groups.admin_management'), false);
    }

    public function test_users_group_visible_to_admin_in_roles_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.permission_groups.users'), false);
    }

    // --- Direct permission check ---

    public function test_permission_exists_and_can_be_checked(): void
    {
        $perm = Permission::where('name', 'users.view')->first();
        $this->assertNotNull($perm);
        $this->assertEquals('users.view', $perm->name);
    }

    public function test_role_has_synced_permissions(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $perms = $adminRole->permissions->pluck('name')->toArray();
        $this->assertContains('users.view', $perms);
        $this->assertContains('roles.view', $perms);
    }
}
