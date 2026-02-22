<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\CategoryStore;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_pivot_has_category_and_store_relations(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test-slug',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $categoryStore = CategoryStore::query()
            ->where('category_id', $category->id)
            ->where('store_id', $store->id)
            ->first();

        $this->assertInstanceOf(CategoryStore::class, $categoryStore);
        $this->assertSame('test-slug', $categoryStore->slug);
        $this->assertNotNull($categoryStore->category);
        $this->assertNotNull($categoryStore->store);
    }
}
