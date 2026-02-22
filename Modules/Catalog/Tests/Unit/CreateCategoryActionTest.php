<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Actions\CreateCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Media\App\Services\MediaService;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CreateCategoryActionTest extends TestCase
{
    use RefreshDatabase;

    private CreateCategoryAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(CreateCategoryAction::class);
    }

    public function test_execute_creates_category_with_parent(): void
    {
        $root = Category::where('is_default', true)->first();
        $data = [
            'parent_id' => $root->id,
            'name' => 'New Category',
        ];

        $category = $this->action->execute($data);

        $this->assertInstanceOf(Category::class, $category);
        $this->assertSame('New Category', $category->name);
        $this->assertSame($root->id, $category->parent_id);
        $this->assertDatabaseHas('categories', ['name' => 'New Category', 'parent_id' => $root->id]);
    }

    public function test_execute_attaches_category_to_stores_from_parent_tree(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $store->update(['root_category_id' => $root->id]);
        $data = [
            'parent_id' => $root->id,
            'name' => 'Attached Category',
        ];

        $category = $this->action->execute($data);

        $this->assertTrue($category->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_execute_attaches_to_requested_store_if_not_in_tree(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $store->update(['root_category_id' => $root->id]);
        $data = [
            'parent_id' => $root->id,
            'name' => 'Store Specific',
            'store_id' => $store->id,
        ];

        $category = $this->action->execute($data);

        $this->assertTrue($category->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_execute_with_null_parent_creates_root_child(): void
    {
        $data = [
            'parent_id' => null,
            'name' => 'Root Child',
        ];

        $category = $this->action->execute($data);

        $this->assertNull($category->parent_id);
        $this->assertDatabaseHas('categories', ['name' => 'Root Child', 'parent_id' => null]);
    }
}
