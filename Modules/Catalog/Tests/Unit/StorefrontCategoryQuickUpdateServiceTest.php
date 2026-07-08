<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Catalog\App\Services\StorefrontCategoryQuickUpdateService;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Tests\TestCase;

class StorefrontCategoryQuickUpdateServiceTest extends TestCase
{
    use RefreshDatabase;

    private StorefrontCategoryQuickUpdateService $service;

    private CategoryService $categoryService;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(StorefrontCategoryQuickUpdateService::class);
        $this->categoryService = $this->app->make(CategoryService::class);
        $this->store = Store::first();
    }

    public function test_updates_name_and_pivot_fields(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Old Name', 'parent_id' => $root->id]);
        $this->categoryService->attachToStore($category, $this->store->id, [
            'slug' => 'old-slug',
            'position' => 1,
            'h1_override' => null,
        ]);

        $this->service->update($category, $this->store->id, [
            'name' => 'New Name',
            'h1_override' => 'Custom H1',
            'enabled' => false,
            'include_in_menu' => true,
        ]);

        $category->refresh();
        $this->assertSame('New Name', $category->name);
        $pivot = $category->storePivot($this->store->id);
        $this->assertFalse((bool) $pivot->is_active);
        $this->assertTrue((bool) $pivot->include_in_menu);
        $this->assertSame('Custom H1', $category->getH1Override($this->store->id));
    }

    public function test_slug_change_syncs_url_rewrite(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }

        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Slug Cat', 'parent_id' => $root->id]);
        $this->categoryService->attachToStore($category, $this->store->id, [
            'slug' => 'slug-cat',
            'position' => 1,
        ]);
        $this->categoryService->syncCategoryToUrlRewrite($category, $this->store->id, 'slug-cat');

        $result = $this->service->update($category, $this->store->id, [
            'slug' => 'slug-cat-new',
            'create_redirect' => true,
        ]);

        $category->refresh();
        $this->assertSame('slug-cat-new', $category->getSlugForStore($this->store->id));
        $this->assertNotNull($result['redirect_info']);
        $this->assertTrue($result['redirect_info']['redirect_created'] ?? false);
    }

    public function test_rejects_taken_slug(): void
    {
        $root = Category::where('is_default', true)->first();
        $other = Category::create(['name' => 'Other', 'parent_id' => $root->id]);
        $this->categoryService->attachToStore($other, $this->store->id, ['slug' => 'taken-slug', 'position' => 1]);

        $category = Category::create(['name' => 'Mine', 'parent_id' => $root->id]);
        $this->categoryService->attachToStore($category, $this->store->id, ['slug' => 'mine-slug', 'position' => 2]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->service->update($category, $this->store->id, ['slug' => 'taken-slug']);
    }
}
