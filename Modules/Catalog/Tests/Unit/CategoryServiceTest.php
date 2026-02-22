<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private CategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(CategoryService::class);
    }

    public function test_normalize_slug_preserves_slashes_for_nested_path(): void
    {
        $result = $this->service->normalizeSlug('medicinska-oprema/aparati');
        $this->assertSame('medicinska-oprema/aparati', $result);
    }

    public function test_normalize_slug_slugifies_each_segment(): void
    {
        $result = $this->service->normalizeSlug('Medicinska Oprema/Aparati');
        $this->assertSame('medicinska-oprema/aparati', $result);
    }

    public function test_normalize_slug_returns_category_for_empty(): void
    {
        $this->assertSame('category', $this->service->normalizeSlug(''));
        $this->assertSame('category', $this->service->normalizeSlug('   '));
    }

    public function test_ensure_unique_slug_for_store_with_simple_slug(): void
    {
        $store = Store::first();
        $slug = $this->service->ensureUniqueSlugForStore('electronics', $store->id);
        $this->assertSame('electronics', $slug);
    }

    public function test_ensure_unique_slug_for_store_appends_suffix_when_taken(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $this->service->attachToStore(
            Category::create(['name' => 'Existing', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'electronics', 'position' => 1]
        );

        $slug = $this->service->ensureUniqueSlugForStore('electronics', $store->id);
        $this->assertSame('electronics-2', $slug);
    }

    public function test_ensure_unique_slug_for_store_with_nested_slug_appends_suffix(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $this->service->attachToStore(
            Category::create(['name' => 'Aparati', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'medicinska-oprema/aparati', 'position' => 1]
        );

        $slug = $this->service->ensureUniqueSlugForStore('medicinska-oprema/aparati', $store->id);
        $this->assertSame('medicinska-oprema/aparati-2', $slug);
    }

    public function test_ensure_unique_slug_for_store_returns_incremented_suffix_when_multiple_taken(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $this->service->attachToStore(
            Category::create(['name' => 'Test 1', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'multi-slug', 'position' => 1]
        );
        $this->service->attachToStore(
            Category::create(['name' => 'Test 2', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'multi-slug-2', 'position' => 2]
        );
        $this->service->attachToStore(
            Category::create(['name' => 'Test 3', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'multi-slug-3', 'position' => 3]
        );

        $slug = $this->service->ensureUniqueSlugForStore('multi-slug', $store->id);
        $this->assertSame('multi-slug-4', $slug);
    }

    public function test_suggest_slug_for_store_root_without_parent(): void
    {
        $store = Store::first();
        $slug = $this->service->suggestSlugForStore(null, 'Electronics', $store->id);
        $this->assertSame('electronics', $slug);
    }

    public function test_suggest_slug_for_store_with_parent_returns_nested_slug(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Medicinska Oprema', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'medicinska-oprema',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
        ]);

        $slug = $this->service->suggestSlugForStore($parent->id, 'Aparati', $store->id);
        $this->assertSame('medicinska-oprema/aparati', $slug);
    }

    public function test_generate_nested_slug_for_store_root_category(): void
    {
        $store = Store::first();
        $root = Category::create(['name' => 'Root Cat', 'parent_id' => null]);

        $slug = $this->service->generateNestedSlugForStore($root, $store->id);
        $this->assertSame('root-cat', $slug);
    }

    public function test_attach_to_store_uses_nested_slug_when_has_parent(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent Cat', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'parent-cat',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
        ]);

        $child = Category::create(['name' => 'Child Cat', 'parent_id' => $parent->id]);
        $this->service->attachToStore($child, $store->id);

        $pivot = DB::table('category_store')
            ->where('category_id', $child->id)
            ->where('store_id', $store->id)
            ->first();

        $this->assertSame('parent-cat/child-cat', $pivot->slug);
    }

    public function test_suggest_slug_excludes_category_when_provided(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
        ]);

        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);
        $child->stores()->attach($store->id, [
            'slug' => 'parent/child',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
        ]);

        // Suggesting for same category (editing) should return same slug (excluded from uniqueness)
        $slug = $this->service->suggestSlugForStore($parent->id, 'Child', $store->id, $child->id);
        $this->assertSame('parent/child', $slug);
    }

    public function test_full_path_from_root_to_deep_nested_child(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);
        $subChild = Category::create(['name' => 'Sub Child', 'parent_id' => $child->id]);
        $subSubChild = Category::create(['name' => 'Sub Sub Child', 'parent_id' => $subChild->id]);

        $this->service->attachToStore($parent, $store->id);
        $this->service->attachToStore($child, $store->id);
        $this->service->attachToStore($subChild, $store->id);
        $this->service->attachToStore($subSubChild, $store->id);

        $pivot = DB::table('category_store')
            ->where('category_id', $subSubChild->id)
            ->where('store_id', $store->id)
            ->first();

        $this->assertSame('parent/child/sub-child/sub-sub-child', $pivot->slug);
    }

    public function test_sync_category_to_url_rewrite_slug_revert_deletes_redirect_before_claiming_path(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $cat = Category::create(['name' => 'Aparati', 'parent_id' => $root->id]);
        $this->service->attachToStore($cat, $store->id);

        // Step 1: initial slug aparati
        $this->service->syncCategoryToUrlRewrite($cat, $store->id, 'aparati', null, true);
        $row1 = UrlRewrite::where('store_id', $store->id)->where('entity_type', 'category')->where('entity_id', $cat->id)->first();
        $this->assertNotNull($row1);
        $this->assertSame('aparati', $row1->request_path);

        // Step 2: change slug aparati -> aparati1 (creates redirect aparati -> aparati1)
        $this->service->syncCategoryToUrlRewrite($cat, $store->id, 'aparati1', 'aparati', true);
        $row2 = UrlRewrite::where('store_id', $store->id)->where('entity_type', 'category')->where('entity_id', $cat->id)->first();
        $this->assertSame('aparati1', $row2->request_path);
        $redirect = UrlRewrite::where('store_id', $store->id)->where('request_path', 'aparati')->first();
        $this->assertNotNull($redirect);
        $this->assertSame('aparati1', $redirect->target_path);

        // Step 3: revert slug aparati1 -> aparati (must delete redirect first to avoid unique constraint)
        $result = $this->service->syncCategoryToUrlRewrite($cat, $store->id, 'aparati', 'aparati1', true);
        $this->assertNotNull($result);
        $this->assertTrue($result['redirect_created']);
        $this->assertSame('aparati1', $result['redirect_from']);
        $this->assertSame('aparati', $result['redirect_to']);

        $row3 = UrlRewrite::where('store_id', $store->id)->where('entity_type', 'category')->where('entity_id', $cat->id)->first();
        $this->assertNotNull($row3);
        $this->assertSame('aparati', $row3->request_path);

        $redirectOld = UrlRewrite::where('store_id', $store->id)->where('request_path', 'aparati')->where('entity_type', 'redirect')->first();
        $this->assertNull($redirectOld);

        $redirectNew = UrlRewrite::where('store_id', $store->id)->where('request_path', 'aparati1')->first();
        $this->assertNotNull($redirectNew);
        $this->assertSame('aparati', $redirectNew->target_path);
    }

    public function test_is_descendant_of_returns_true_when_descendant_in_subtree(): void
    {
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);
        $subChild = Category::create(['name' => 'SubChild', 'parent_id' => $child->id]);

        $this->assertTrue($this->service->isDescendantOf($subChild, $parent));
        $this->assertTrue($this->service->isDescendantOf($child, $parent));
        $this->assertTrue($this->service->isDescendantOf($subChild, $root));
    }

    public function test_is_descendant_of_returns_false_when_not_in_subtree(): void
    {
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);
        $sibling = Category::create(['name' => 'Sibling', 'parent_id' => $root->id]);

        $this->assertFalse($this->service->isDescendantOf($child, $sibling));
        $this->assertFalse($this->service->isDescendantOf($parent, $child));
    }

    public function test_get_tree_root_for_category_returns_root(): void
    {
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);

        $result = $this->service->getTreeRootForCategory($child);
        $this->assertNotNull($result);
        $this->assertSame($root->id, $result->id);
    }

    public function test_get_tree_root_for_root_category_returns_self(): void
    {
        $root = Category::where('is_default', true)->first();
        $result = $this->service->getTreeRootForCategory($root);
        $this->assertNotNull($result);
        $this->assertSame($root->id, $result->id);
    }

    public function test_get_breadcrumb_returns_ordered_chain(): void
    {
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $child = Category::create(['name' => 'Child', 'parent_id' => $parent->id]);

        $breadcrumb = $this->service->getBreadcrumb($child);
        $this->assertCount(3, $breadcrumb);
        $this->assertSame($root->id, $breadcrumb[0]['id']);
        $this->assertSame($root->name, $breadcrumb[0]['name']);
        $this->assertSame($parent->id, $breadcrumb[1]['id']);
        $this->assertSame($child->id, $breadcrumb[2]['id']);
    }

    public function test_get_store_ids_for_new_category_with_parent(): void
    {
        $store = Store::first();
        $store->update(['root_category_id' => Category::where('is_default', true)->first()->id]);
        $root = Category::where('is_default', true)->first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);

        $storeIds = $this->service->getStoreIdsForNewCategory($parent->id);
        $this->assertContains($store->id, $storeIds);
    }

    public function test_get_store_ids_for_new_category_without_parent_returns_stores_with_root(): void
    {
        $storeIds = $this->service->getStoreIdsForNewCategory(null);
        $this->assertIsArray($storeIds);
    }

    public function test_duplicate_creates_copy_with_same_stores(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $source = Category::create(['name' => 'Source', 'parent_id' => $root->id]);
        $source->stores()->attach($store->id, [
            'slug' => 'source',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $copy = $this->service->duplicate($source, false);

        $this->assertNotSame($source->id, $copy->id);
        $this->assertSame('Source (copy)', $copy->name);
        $this->assertSame($source->parent_id, $copy->parent_id);
        $this->assertTrue($copy->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_duplicate_with_children_recursively_creates_children(): void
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

        $copy = $this->service->duplicate($parent, true);

        $this->assertSame('Parent (copy)', $copy->name);
        $copiedChild = Category::where('parent_id', $copy->id)->first();
        $this->assertNotNull($copiedChild);
        $this->assertSame('Child (copy)', $copiedChild->name);
    }

    public function test_move_updates_parent_and_regenerates_slug(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $oldParent = Category::create(['name' => 'Old Parent', 'parent_id' => $root->id]);
        $oldParent->stores()->attach($store->id, [
            'slug' => 'old-parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $newParent = Category::create(['name' => 'New Parent', 'parent_id' => $root->id]);
        $newParent->stores()->attach($store->id, [
            'slug' => 'new-parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 2,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $category = Category::create(['name' => 'Child', 'parent_id' => $oldParent->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'old-parent/child',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $this->service->move($category, ['parent_id' => $newParent->id]);

        $category->refresh();
        $this->assertSame($newParent->id, $category->parent_id);
        $pivot = DB::table('category_store')
            ->where('category_id', $category->id)
            ->where('store_id', $store->id)
            ->first();
        $this->assertSame('new-parent/child', $pivot->slug);
    }

    public function test_attach_to_store_skips_if_already_attached(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Already Attached', 'parent_id' => $root->id]);
        $this->service->attachToStore($category, $store->id);

        $countBefore = DB::table('category_store')
            ->where('category_id', $category->id)
            ->where('store_id', $store->id)
            ->count();
        $this->service->attachToStore($category, $store->id);
        $countAfter = DB::table('category_store')
            ->where('category_id', $category->id)
            ->where('store_id', $store->id)
            ->count();

        $this->assertSame(1, $countBefore);
        $this->assertSame(1, $countAfter);
    }

    public function test_is_slug_available_for_store_returns_true_when_free(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $available = $this->service->isSlugAvailableForStore('free-slug', $store->id);
        $this->assertTrue($available);
    }

    public function test_is_slug_available_for_store_returns_false_when_taken(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $this->service->attachToStore(
            Category::create(['name' => 'Taken', 'parent_id' => $root->id]),
            $store->id,
            ['slug' => 'taken-slug', 'position' => 1]
        );
        $available = $this->service->isSlugAvailableForStore('taken-slug', $store->id);
        $this->assertFalse($available);
    }

    public function test_get_tree_returns_roots_with_children(): void
    {
        $tree = $this->service->getTree();
        $this->assertNotNull($tree);
        $roots = Category::whereNull('parent_id')->get();
        $this->assertCount($roots->count(), $tree);
    }
}
