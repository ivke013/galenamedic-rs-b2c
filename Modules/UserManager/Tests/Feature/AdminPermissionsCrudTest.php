<?php

namespace Modules\UserManager\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\UserManager\App\Models\User;
use Modules\UserManager\Tests\UserManagerTestSetup;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Tests\WithStore;

/**
 * Feature tests for admin permissions CRUD: /admin/permissions
 */
class AdminPermissionsCrudTest extends TestCase
{
    use RefreshDatabase, UserManagerTestSetup, WithStore;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createDefaultStore();
        Theme::set('admin-default');
        $this->seedRolesAndPermissions();
        $this->createTestUsers();
    }

    public function test_guest_cannot_access_permissions_index(): void
    {
        $response = $this->get(route('admin.permissions.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_permissions_index_requires_permissions_view_permission(): void
    {
        $this->user->givePermissionTo('users.view');
        $response = $this->actingAs($this->user)->get(route('admin.permissions.index'));
        $response->assertForbidden();
    }

    public function test_permissions_index_displays_for_super_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.permissions.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::permissions.index');
    }

    public function test_permissions_index_displays_for_admin_with_permission(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.permissions.index'));
        $response->assertOk();
        $response->assertViewIs('usermanager::permissions.index');
    }

    public function test_permissions_index_displays_permissions(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.permissions.index'));
        $response->assertOk();
        $permissions = $response->viewData('permissions');
        $this->assertGreaterThan(0, $permissions->total());
        $response->assertSee(__('usermanager::usermanager.permissions_list'), false);
    }

    public function test_permissions_index_search_filters_results(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.permissions.index', ['q' => 'users']));
        $response->assertOk();
        $permissions = $response->viewData('permissions');
        foreach ($permissions as $p) {
            $this->assertStringContainsString('users', $p->name);
        }
    }

    public function test_create_requires_permissions_create_permission(): void
    {
        $this->manager->givePermissionTo('permissions.view');
        $response = $this->actingAs($this->manager)->get(route('admin.permissions.create'));
        $response->assertForbidden();
    }

    public function test_create_page_displays_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.permissions.create'));
        $response->assertOk();
        $response->assertViewIs('usermanager::permissions.create');
        $response->assertSee(__('usermanager::usermanager.add_permission'), false);
    }

    public function test_store_creates_permission_with_valid_data(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.permissions.store'), [
            'name' => 'catalog.view',
            'guard_name' => 'web',
        ]);
        $response->assertRedirect(route('admin.permissions.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('permissions', ['name' => 'catalog.view', 'guard_name' => 'web']);
    }

    public function test_store_validates_required_name(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.permissions.store'), [
            'name' => '',
            'guard_name' => 'web',
        ]);
        $response->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_name(): void
    {
        Permission::create(['name' => 'duplicate.perm', 'guard_name' => 'web']);
        $response = $this->actingAs($this->admin)->post(route('admin.permissions.store'), [
            'name' => 'duplicate.perm',
            'guard_name' => 'web',
        ]);
        $response->assertSessionHasErrors('name');
    }

    public function test_edit_requires_permissions_update_permission(): void
    {
        $perm = Permission::where('name', 'users.view')->first();
        $this->manager->givePermissionTo('permissions.view');
        $response = $this->actingAs($this->manager)->get(route('admin.permissions.edit', $perm));
        $response->assertForbidden();
    }

    public function test_edit_displays_form_with_permission_data(): void
    {
        $perm = Permission::where('name', 'users.view')->first();
        $response = $this->actingAs($this->admin)->get(route('admin.permissions.edit', $perm));
        $response->assertOk();
        $response->assertViewIs('usermanager::permissions.edit');
        $response->assertSee('users.view', false);
    }

    public function test_update_modifies_permission(): void
    {
        $perm = Permission::create(['name' => 'custom.perm', 'guard_name' => 'web']);
        $response = $this->actingAs($this->admin)->put(route('admin.permissions.update', $perm), [
            'name' => 'custom.updated',
            'guard_name' => 'web',
        ]);
        $response->assertRedirect(route('admin.permissions.index'));
        $response->assertSessionHas('success');
        $perm->refresh();
        $this->assertEquals('custom.updated', $perm->name);
    }

    public function test_update_validates_unique_name_excluding_current(): void
    {
        $perm = Permission::create(['name' => 'custom.perm', 'guard_name' => 'web']);
        $response = $this->actingAs($this->admin)->put(route('admin.permissions.update', $perm), [
            'name' => 'custom.perm',
            'guard_name' => 'web',
        ]);
        $response->assertRedirect(route('admin.permissions.index'));
        $response->assertSessionHas('success');
    }

    public function test_destroy_requires_permissions_delete_permission(): void
    {
        $perm = Permission::create(['name' => 'temp.perm', 'guard_name' => 'web']);
        $this->manager->givePermissionTo('permissions.view', 'permissions.update');
        $response = $this->actingAs($this->manager)->delete(route('admin.permissions.destroy', $perm));
        $response->assertForbidden();
    }

    public function test_destroy_deletes_permission(): void
    {
        $perm = Permission::create(['name' => 'temp.perm', 'guard_name' => 'web']);
        $response = $this->actingAs($this->admin)->delete(route('admin.permissions.destroy', $perm));
        $response->assertRedirect(route('admin.permissions.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('permissions', ['name' => 'temp.perm']);
    }

    public function test_permissions_index_pagination(): void
    {
        for ($i = 0; $i < 20; $i++) {
            Permission::firstOrCreate(['name' => 'pagination.perm' . $i, 'guard_name' => 'web']);
        }
        $response = $this->actingAs($this->superAdmin)->get(route('admin.permissions.index', ['per_page' => 5]));
        $response->assertOk();
        $permissions = $response->viewData('permissions');
        $this->assertLessThanOrEqual(5, $permissions->count());
        $this->assertTrue($permissions->hasPages());
    }
}
