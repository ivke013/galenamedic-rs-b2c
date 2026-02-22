<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Http\Requests\StoreCategoryRequest;
use Modules\Catalog\App\Models\Category;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreCategoryRequestTest extends TestCase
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

    private function createRequest(array $data, bool $withPermission = true): StoreCategoryRequest
    {
        $user = User::factory()->create();
        if ($withPermission) {
            $adminRole = Role::where('name', 'Admin')->first();
            $user->assignRole($adminRole);
        }

        $request = StoreCategoryRequest::create(route('catalog.categories.store'), 'POST', $data);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_authorize_denies_for_guest(): void
    {
        $root = Category::where('is_default', true)->first();
        $request = StoreCategoryRequest::create(route('catalog.categories.store'), 'POST', ['name' => 'Test', 'parent_id' => $root?->id]);
        $request->setContainer($this->app);
        $request->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => null);

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_denies_without_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $request = $this->createRequest(['name' => 'Test', 'parent_id' => $root?->id], false);
        $this->assertFalse($request->authorize());
    }

    public function test_authorize_allows_with_create_permission(): void
    {
        $root = Category::where('is_default', true)->first();
        $request = $this->createRequest(['name' => 'Test', 'parent_id' => $root?->id], true);
        $this->assertTrue($request->authorize());
    }

    public function test_rules_require_name(): void
    {
        $request = $this->createRequest([], true);
        $validator = $this->app['validator']->make([], $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_rules_validate_parent_id_exists(): void
    {
        $request = $this->createRequest([
            'name' => 'Test',
            'parent_id' => 999999,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('parent_id', $validator->errors()->toArray());
    }

    public function test_rules_validate_store_id_exists(): void
    {
        $root = Category::where('is_default', true)->first();
        $request = $this->createRequest([
            'name' => 'Test',
            'parent_id' => $root?->id,
            'store_id' => 999999,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('store_id', $validator->errors()->toArray());
    }

    public function test_rules_validate_image_media_id_exists(): void
    {
        $root = Category::where('is_default', true)->first();
        $request = $this->createRequest([
            'name' => 'Test',
            'parent_id' => $root?->id,
            'image_media_id' => 999999,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('image_media_id', $validator->errors()->toArray());
    }

    public function test_rules_accept_valid_data(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $request = $this->createRequest([
            'name' => 'Valid Category',
            'parent_id' => $root?->id,
            'store_id' => (string) $store?->id,
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }

    public function test_rules_accept_nullable_fields(): void
    {
        $request = $this->createRequest([
            'name' => 'Valid Category',
        ], true);
        $validator = $this->app['validator']->make($request->all(), $request->rules());
        $this->assertFalse($validator->fails());
    }
}
