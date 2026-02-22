<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\CategoryCustomAttribute;
use Modules\Catalog\App\Models\CategoryStore;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_get_slug_for_store_returns_pivot_slug(): void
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

        $slug = $category->getSlugForStore($store->id);

        $this->assertSame('test-slug', $slug);
    }

    public function test_get_slug_for_store_returns_null_when_not_attached(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);

        $slug = $category->getSlugForStore($store->id);

        $this->assertNull($slug);
    }

    public function test_store_pivot_returns_pivot_when_attached(): void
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

        $pivot = $category->storePivot($store->id);

        $this->assertInstanceOf(CategoryStore::class, $pivot);
        $this->assertSame('test', $pivot->slug);
    }

    public function test_store_pivot_returns_null_when_not_attached(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);

        $pivot = $category->storePivot($store->id);

        $this->assertNull($pivot);
    }

    public function test_get_description_above_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'description_above' => '<p>Above content</p>',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('<p>Above content</p>', $category->getDescriptionAbove($store->id));
    }

    public function test_get_meta_title_falls_back_to_name(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Category Name', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('Category Name', $category->getMetaTitle($store->id));
    }

    public function test_get_meta_title_uses_pivot_when_set(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Category', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'meta_title' => 'Custom Meta Title',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('Custom Meta Title', $category->getMetaTitle($store->id));
    }

    public function test_get_include_in_sitemap_defaults_to_true(): void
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

        $this->assertTrue($category->getIncludeInSitemap($store->id));
    }

    public function test_scope_for_store_filters_by_store(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $cat1 = Category::create(['name' => 'Cat 1', 'parent_id' => $root->id]);
        $cat2 = Category::create(['name' => 'Cat 2', 'parent_id' => $root->id]);
        $cat1->stores()->attach($store->id, [
            'slug' => 'cat-1',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $inStore = Category::forStore($store->id)->get();

        $this->assertTrue($inStore->contains('id', $cat1->id));
    }

    public function test_get_default_returns_default_category(): void
    {
        $default = Category::getDefault();

        $this->assertNotNull($default);
        $this->assertTrue($default->is_default);
    }

    public function test_should_show_in_menu_requires_include_in_menu(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => false,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertFalse($category->shouldShowInMenu($store->id));
    }

    public function test_should_show_in_menu_requires_ancestors_include_in_menu(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'include_in_menu' => false,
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

        $this->assertFalse($child->shouldShowInMenu($store->id));
    }

    public function test_is_visible_by_schedule_returns_false_before_visible_from(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $future = now()->addDays(5)->format('Y-m-d H:i:s');
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'visible_from' => $future,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertFalse($category->isVisibleBySchedule($store->id));
    }

    public function test_get_description_below_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'description_below' => '<p>Below content</p>',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('<p>Below content</p>', $category->getDescriptionBelow($store->id));
    }

    public function test_is_visible_by_schedule_returns_false_after_visible_until(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $past = now()->subDays(1)->format('Y-m-d H:i:s');
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'visible_until' => $past,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertFalse($category->isVisibleBySchedule($store->id));
    }

    public function test_get_layout_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'layout' => 'full_width',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('full_width', $category->getLayout($store->id));
    }

    public function test_get_meta_description_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'meta_description' => 'Custom meta desc',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('Custom meta desc', $category->getMetaDescription($store->id));
    }

    public function test_get_meta_robots_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'meta_robots' => 'noindex, follow',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('noindex, follow', $category->getMetaRobots($store->id));
    }

    public function test_get_faq_items_returns_pivot_array(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'faq_items' => [['question' => 'Q1', 'answer' => 'A1']],
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $items = $category->getFaqItems($store->id);
        $this->assertCount(1, $items);
        $this->assertSame('Q1', $items[0]['question']);
    }

    public function test_get_filterable_attribute_ids_returns_pivot_array(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'filterable_attribute_ids' => [1, 2],
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $ids = $category->getFilterableAttributeIds($store->id);
        $this->assertSame([1, 2], $ids);
    }

    public function test_get_is_anchor_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'is_anchor' => false,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertFalse($category->getIsAnchor($store->id));
    }

    public function test_get_subcategory_display_returns_pivot_value(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'subcategory_display' => 'dropdown',
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->assertSame('dropdown', $category->getSubcategoryDisplay($store->id));
    }

    public function test_get_menu_tree_returns_collection(): void
    {
        $store = Store::first();
        $tree = Category::getMenuTree($store->id);
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $tree);
    }
}
