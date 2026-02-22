<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class SyncCategoryStoreCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_sync_attaches_missing_children_to_store(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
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

        $this->assertFalse($child->stores()->where('stores.id', $store->id)->exists());

        $this->artisan('catalog:sync-category-store')->assertSuccessful();

        $this->assertTrue($child->fresh()->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_sync_with_store_option_syncs_only_that_store(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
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

        $this->artisan('catalog:sync-category-store', ['--store' => (string) $store->id])->assertSuccessful();

        $this->assertTrue($child->fresh()->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_sync_outputs_nothing_to_sync_when_all_attached(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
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
            'position' => 2,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->artisan('catalog:sync-category-store')
            ->expectsOutput('All categories already attached to their stores. Nothing to sync.')
            ->assertSuccessful();
    }
}
