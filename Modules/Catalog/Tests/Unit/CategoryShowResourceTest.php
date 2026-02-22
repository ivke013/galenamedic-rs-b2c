<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Catalog\App\Http\Resources\CategoryShowResource;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryShowResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_to_array_includes_basic_fields(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test Category', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test-category',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $resource = new CategoryShowResource($category, $store->id, [], null, [], null);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertSame($category->id, $array['id']);
        $this->assertSame($category->parent_id, $array['parent_id']);
        $this->assertSame('Test Category', $array['name']);
        $this->assertSame('test-category', $array['slug']);
        $this->assertTrue($array['enabled']);
        $this->assertSame('products_and_page', $array['display_mode']);
        $this->assertSame('position', $array['sort_by']);
    }

    public function test_to_array_includes_custom_attributes(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $category->customAttributes()->create(['attribute_code' => 'custom_1', 'value' => 'value1']);

        $resource = new CategoryShowResource($category->load('customAttributes'), $store->id);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertArrayHasKey('custom_attributes', $array);
        $this->assertSame('value1', $array['custom_attributes']['custom_1']);
    }

    public function test_with_store_context_resolves_breadcrumb(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);
        $child->stores()->attach($store->id, [
            'slug' => 'parent/child',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $resource = CategoryShowResource::withStoreContext($child, $store->id);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertNotEmpty($array['breadcrumb']);
        $this->assertCount(3, $array['breadcrumb']);
        $this->assertSame($root->name, $array['breadcrumb'][0]['name']);
        $this->assertSame($parent->name, $array['breadcrumb'][1]['name']);
        $this->assertSame($child->name, $array['breadcrumb'][2]['name']);
    }

    public function test_with_store_context_includes_root_and_stores_in_tree(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $store->update(['root_category_id' => $root->id]);
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $resource = CategoryShowResource::withStoreContext($category, $store->id);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertNotNull($array['root_category']);
        $this->assertSame($root->id, $array['root_category']['id']);
        $this->assertIsArray($array['stores_in_tree']);
    }
}
