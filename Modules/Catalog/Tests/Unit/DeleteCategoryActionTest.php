<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Actions\DeleteCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class DeleteCategoryActionTest extends TestCase
{
    use RefreshDatabase;

    private DeleteCategoryAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(DeleteCategoryAction::class);
    }

    public function test_execute_soft_deletes_category(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'To Delete', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'to-delete',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $result = $this->action->execute($category);

        $this->assertTrue($result);
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_execute_throws_when_deleting_default_category(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Default');

        $default = Category::where('is_default', true)->first();
        $this->action->execute($default);
    }

    public function test_execute_throws_when_deleting_root_category(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Root');

        $root = Category::create(['name' => 'Root', 'parent_id' => null]);

        $this->action->execute($root);
    }

    public function test_execute_throws_when_category_has_products(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('product');

        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'With Products', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'with-products',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $product = \Modules\Catalog\App\Models\Product::create([
            'sku' => 'TEST-001',
            'type' => 'simple',
            'price' => 1000,
        ]);
        $category->products()->attach($product->id, ['position' => 0]);

        $this->action->execute($category);
    }
}
