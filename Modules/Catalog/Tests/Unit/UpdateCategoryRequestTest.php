<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Http\Requests\UpdateCategoryRequest;
use Modules\Catalog\App\Models\Category;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UpdateCategoryRequestTest extends TestCase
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

    private function createRequest(Category $category, array $data, bool $withPermission = true): UpdateCategoryRequest
    {
        $user = User::factory()->create();
        if ($withPermission) {
            $adminRole = Role::where('name', 'Admin')->first();
            $user->assignRole($adminRole);
        }

        $request = UpdateCategoryRequest::create(route('catalog.categories.update', $category), 'PUT', $data);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(function () use ($category, $request) {
            $route = new \Illuminate\Routing\Route(['PUT'], 'admin/catalog/categories/{category}', []);
            $route->bind($request);
            $route->setParameter('category', $category);
            return $route;
        });

        return $request;
    }

    public function test_authorize_denies_for_guest(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = UpdateCategoryRequest::create(route('catalog.categories.update', $category), 'PUT', ['name' => 'Updated']);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => null);
        $request->setRouteResolver(function () use ($category, $request) {
            $route = new \Illuminate\Routing\Route(['PUT'], 'admin/catalog/categories/{category}', []);
            $route->bind($request);
            $route->setParameter('category', $category);
            return $route;
        });

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_denies_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, ['name' => 'Updated'], false);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_allows_with_update_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, ['name' => 'Updated'], true);
        $this->assertTrue($request->authorize());
    }

    public function test_rules_require_name(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, [], true);
        $validator = $this->app['validator']->make([], $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_rules_validate_display_mode_in(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, [
            'name' => 'Test',
            'display_mode' => 'invalid_mode',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('display_mode', $validator->errors()->toArray());
    }

    public function test_rules_validate_sort_by_in(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, [
            'name' => 'Test',
            'sort_by' => 'invalid_sort',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('sort_by', $validator->errors()->toArray());
    }

    public function test_rules_validate_subcategory_columns_min_max(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $request = $this->createRequest($category, [
            'name' => 'Test',
            'subcategory_columns' => 1,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('subcategory_columns', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_data(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $store = Store::first();
        $request = $this->createRequest($category, [
            'name' => 'Updated Name',
            'store_id' => (string) $store?->id,
            'slug' => 'updated-slug',
            'enabled' => true,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
            'subcategory_columns' => 3,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }
}
