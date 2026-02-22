<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Policies\CategoryPolicy;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
    }

    private function createUserWithPermission(string $permission): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'TestRole', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user->assignRole($role);
        return $user;
    }

    private function createUserWithoutCatalogPermissions(): User
    {
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Viewer', 'guard_name' => 'web']);
        $role->syncPermissions(['users.view']);
        $user->assignRole($role);
        return $user;
    }

    public function test_view_any_denied_without_permission(): void
    {
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->viewAny($user));
    }

    public function test_view_any_allowed_with_permission(): void
    {
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.view');
        $this->assertTrue($policy->viewAny($user));
    }

    public function test_view_denied_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->view($user, $category));
    }

    public function test_view_allowed_with_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.view');
        $this->assertTrue($policy->view($user, $category));
    }

    public function test_create_denied_without_permission(): void
    {
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->create($user));
    }

    public function test_create_allowed_with_permission(): void
    {
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.create');
        $this->assertTrue($policy->create($user));
    }

    public function test_update_denied_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->update($user, $category));
    }

    public function test_update_allowed_with_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.update');
        $this->assertTrue($policy->update($user, $category));
    }

    public function test_delete_denied_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->delete($user, $category));
    }

    public function test_delete_allowed_with_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.delete');
        $this->assertTrue($policy->delete($user, $category));
    }

    public function test_restore_denied_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->delete();
        $category = Category::withTrashed()->find($category->id);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithoutCatalogPermissions();
        $this->assertFalse($policy->restore($user, $category));
    }

    public function test_restore_allowed_with_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->delete();
        $category = Category::withTrashed()->find($category->id);
        $policy = new CategoryPolicy();
        $user = $this->createUserWithPermission('catalog.categories.restore');
        $this->assertTrue($policy->restore($user, $category));
    }

    public function test_index_forbidden_for_guest(): void
    {
        $response = $this->get(route('catalog.categories.index'));

        $response->assertRedirect();
    }
}
