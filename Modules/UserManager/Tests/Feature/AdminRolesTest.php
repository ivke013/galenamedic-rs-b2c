<?php

namespace Modules\UserManager\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feature tests for admin roles page: /admin/roles
 * Covers: display, CRUD, permissions, validations, protection, Admin vs Super Admin.
 */
class AdminRolesTest extends TestCase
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
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    protected function seedRolesAndPermissions(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view', 'users.create', 'users.update', 'users.delete',
            'admin_management.admin.view', 'admin_management.admin.create',
            'admin_management.admin.update', 'admin_management.admin.delete',
            'admin_management.super_admin.view', 'admin_management.super_admin.create',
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
        ]);
        $this->manager->assignRole('Manager');

        $this->user = User::factory()->create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
        ]);
        $this->user->assignRole('User');
    }

    // --- Access & permissions ---

    public function test_guest_cannot_access_roles_index(): void
    {
        $response = $this->get(route('admin.roles.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_roles_index_requires_roles_view_permission(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.roles.index'));
        $response->assertForbidden();
    }

    public function test_roles_index_displays_for_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::roles.index');
    }

    public function test_roles_index_displays_for_admin_with_roles_view(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::roles.index');
    }

    public function test_roles_index_displays_for_manager_with_roles_view(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->get(route('admin.roles.index'));
        $response->assertOk();
    }

    public function test_roles_index_displays_all_roles_with_fields(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));
        $response->assertOk();
        foreach (['Super Admin', 'Admin', 'Manager', 'User'] as $roleName) {
            $response->assertSee($roleName, false);
        }
        $response->assertSee(__('usermanager::usermanager.roles_list'), false);
        $response->assertSee(__('usermanager::usermanager.permissions'), false);
    }

    public function test_add_role_button_displays_when_user_has_roles_create(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.add_new_role'), false);
    }

    public function test_add_role_button_hidden_when_user_lacks_roles_create(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertDontSee(__('usermanager::usermanager.add_new_role'), false);
    }

    public function test_edit_button_displays_for_admin_role_when_admin_has_roles_update(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.edit_role_button'), false);
    }

    public function test_delete_button_displayed_for_deletable_role_when_admin_has_roles_delete(): void
    {
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee('Editor', false);
        $response->assertSee(__('usermanager::usermanager.delete'), false);
    }

    // --- CRUD: Create ---

    public function test_create_requires_roles_create_permission(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->get(route('admin.roles.create'));
        $response->assertForbidden();
    }

    public function test_store_requires_roles_create_permission(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $response = $this->actingAs($this->manager)->post(route('admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['users.view'],
        ]);
        $response->assertForbidden();
    }

    public function test_store_creates_role_with_valid_data(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['users.view', 'users.update'],
        ]);
        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHas('success');

        $role = Role::where('name', 'Editor')->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('users.view'));
        $this->assertTrue($role->hasPermissionTo('users.update'));
        $this->assertFalse($role->hasPermissionTo('users.create'));
    }

    public function test_store_validates_required_name(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => '',
            'permissions' => [],
        ]);
        $response->assertSessionHasErrors('name');
        $response->assertRedirect();
    }

    public function test_store_validates_unique_name(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'Admin',
            'permissions' => [],
        ]);
        $response->assertSessionHasErrors('name');
        $response->assertRedirect();
    }

    public function test_store_validates_permissions_exist(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['nonexistent.permission'],
        ]);
        $response->assertSessionHasErrors('permissions.0');
        $response->assertRedirect();
    }

    public function test_store_accepts_empty_permissions(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'Guest',
            'permissions' => [],
        ]);
        $response->assertRedirect(route('admin.roles.index'));
        $role = Role::where('name', 'Guest')->first();
        $this->assertNotNull($role);
        $this->assertCount(0, $role->permissions);
    }

    // --- CRUD: Edit / Update ---

    public function test_edit_requires_roles_update_permission(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->manager)->get(route('admin.roles.edit', $managerRole));
        $response->assertForbidden();
    }

    public function test_edit_super_admin_role_forbidden_for_admin(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $response = $this->actingAs($this->admin)->get(route('admin.roles.edit', $superAdminRole));
        $response->assertForbidden();
    }

    public function test_edit_admin_role_allowed_for_admin(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $response = $this->actingAs($this->admin)->get(route('admin.roles.edit', $adminRole));
        $response->assertOk();
        $response->assertViewIs('usermanager::roles.edit');
    }

    public function test_edit_super_admin_role_allowed_for_super_admin(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.edit', $superAdminRole));
        $response->assertOk();
    }

    public function test_edit_displays_form_with_role_data(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->admin)->get(route('admin.roles.edit', $managerRole));
        $response->assertOk();
        $response->assertSee('Manager', false);
    }

    public function test_update_requires_roles_update_permission(): void
    {
        $this->manager->givePermissionTo('roles.view');
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->manager)->put(route('admin.roles.update', $managerRole), [
            'name' => 'Manager Updated',
            'permissions' => ['users.view'],
        ]);
        $response->assertForbidden();
    }

    public function test_update_super_admin_role_forbidden_for_admin(): void
    {
        $superAdminRole = Role::where('name', 'Super Admin')->first();
        $response = $this->actingAs($this->admin)->put(route('admin.roles.update', $superAdminRole), [
            'name' => 'Super Admin',
            'permissions' => array_column(Permission::all()->toArray(), 'name'),
        ]);
        $response->assertForbidden();
    }

    public function test_update_modifies_role_data(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->admin)->put(route('admin.roles.update', $managerRole), [
            'name' => 'Team Lead',
            'permissions' => ['users.view', 'users.create'],
        ]);
        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHas('success');

        $managerRole->refresh();
        $this->assertEquals('Team Lead', $managerRole->name);
        $this->assertTrue($managerRole->hasPermissionTo('users.view'));
        $this->assertTrue($managerRole->hasPermissionTo('users.create'));
    }

    public function test_update_validates_unique_name_excluding_current(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->admin)->put(route('admin.roles.update', $managerRole), [
            'name' => 'Manager',
            'permissions' => ['users.view'],
        ]);
        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHas('success');
    }

    public function test_update_validates_unique_name_conflict(): void
    {
        $managerRole = Role::where('name', 'Manager')->first();
        $response = $this->actingAs($this->admin)->put(route('admin.roles.update', $managerRole), [
            'name' => 'Admin',
            'permissions' => ['users.view'],
        ]);
        $response->assertSessionHasErrors('name');
    }

    // --- CRUD: Delete ---

    public function test_destroy_requires_roles_delete_permission(): void
    {
        $this->manager->givePermissionTo('roles.view', 'roles.update');
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $response = $this->actingAs($this->manager)->delete(route('admin.roles.destroy', $editorRole));
        $response->assertForbidden();
    }

    public function test_destroy_deletes_role_when_authorized(): void
    {
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $editorRole->givePermissionTo('users.view');
        $response = $this->actingAs($this->admin)->delete(route('admin.roles.destroy', $editorRole));
        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHas('success');
        $this->assertNull(Role::find($editorRole->id));
    }

    public function test_destroy_admin_role_forbidden_for_admin(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $response = $this->actingAs($this->admin)->delete(route('admin.roles.destroy', $adminRole));
        $response->assertForbidden();
        $this->assertNotNull(Role::find($adminRole->id));
    }

    public function test_destroy_admin_role_allowed_for_super_admin(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $this->admin->removeRole('Admin');
        $response = $this->actingAs($this->superAdmin)->delete(route('admin.roles.destroy', $adminRole));
        $response->assertRedirect(route('admin.roles.index'));
        $response->assertSessionHas('success');
        $this->assertNull(Role::find($adminRole->id));
    }

    // --- Permissions: Admin vs Super Admin ---

    public function test_super_admin_sees_admin_management_permissions_in_form(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertSee(__('usermanager::usermanager.permission_groups.admin_management'), false);
    }

    public function test_admin_does_not_see_admin_management_permissions_in_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.roles.index'));
        $response->assertOk();
        $response->assertDontSee(__('usermanager::usermanager.permission_groups.admin_management'), false);
    }

    public function test_admin_cannot_change_admin_management_permissions_on_update(): void
    {
        $adminRole = Role::where('name', 'Admin')->first();
        $adminRole->givePermissionTo('admin_management.admin.view');
        $currentPerms = $adminRole->permissions->pluck('name')->toArray();

        $response = $this->actingAs($this->admin)->put(route('admin.roles.update', $adminRole), [
            'name' => 'Admin',
            'permissions' => ['users.view', 'users.create'],
        ]);
        $response->assertRedirect(route('admin.roles.index'));

        $adminRole->refresh();
        $adminRole->load('permissions');
        $this->assertTrue($adminRole->hasPermissionTo('admin_management.admin.view'));
        $this->assertTrue($adminRole->hasPermissionTo('users.view'));
        $this->assertTrue($adminRole->hasPermissionTo('users.create'));
    }

    public function test_super_admin_can_assign_admin_management_permissions(): void
    {
        $editorRole = Role::create(['name' => 'Editor', 'guard_name' => 'web']);
        $response = $this->actingAs($this->superAdmin)->put(route('admin.roles.update', $editorRole), [
            'name' => 'Editor',
            'permissions' => ['users.view', 'admin_management.admin.view'],
        ]);
        $response->assertRedirect(route('admin.roles.index'));

        $editorRole->refresh();
        $this->assertTrue($editorRole->hasPermissionTo('admin_management.admin.view'));
    }
}
