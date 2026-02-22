<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Actions\RestoreCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class RestoreCategoryActionTest extends TestCase
{
    use RefreshDatabase;

    private RestoreCategoryAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(RestoreCategoryAction::class);
    }

    public function test_execute_restores_soft_deleted_category(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'To Restore', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'to-restore',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $category->delete();
        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        $result = $this->action->execute($category);

        $this->assertTrue($result);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'deleted_at' => null]);
    }

    public function test_execute_returns_true_when_category_not_trashed(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Active', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'active',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $result = $this->action->execute($category);

        $this->assertTrue($result);
    }

    public function test_execute_restores_children_recursively(): void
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
        $parent->delete();
        $child->delete();

        $this->action->execute($parent);

        $this->assertDatabaseHas('categories', ['id' => $parent->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('categories', ['id' => $child->id, 'deleted_at' => null]);
    }
}
