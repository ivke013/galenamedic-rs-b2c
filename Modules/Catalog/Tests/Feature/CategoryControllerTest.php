<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $root = Category::where('is_default', true)->first();
        $this->category = Category::create(['name' => 'Test Category', 'parent_id' => $root->id]);
        $store = Store::first();
        $this->category->stores()->attach($store->id, [
            'slug' => 'test-category',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
    }

    public function test_update_with_all_store_views_applies_fields_to_all_stores(): void
    {
        $store2 = Store::create([
            'name' => 'Store 2',
            'domain' => 'store2.local',
            'code' => 'S2',
            'is_active' => true,
        ]);
        $this->category->stores()->attach($store2->id, [
            'slug' => 'test-category',
            'is_active' => true,
            'include_in_menu' => false,
            'position' => 2,
            'display_mode' => 'products',
            'sort_by' => 'name',
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.update', $this->category),
            [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Test Category Updated',
                'store_id' => '',
                'slug' => 'updated-slug',
                'enabled' => '1',
                'include_in_menu' => '1',
                'description_above' => '<p>Desc above</p>',
                'description_below' => '<p>Desc below</p>',
                'display_mode' => 'page',
                'sort_by' => 'price',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['saved' => true]);

        $this->category->refresh();
        foreach ($this->category->stores as $store) {
            $pivot = $this->category->stores()->where('stores.id', $store->id)->first()->pivot;
            $this->assertSame('updated-slug', $pivot->slug);
            $this->assertTrue((bool) $pivot->include_in_menu);
            $this->assertSame('page', $pivot->display_mode);
            $this->assertSame('price', $pivot->sort_by);
        }
    }

    public function test_update_with_slug_taken_by_another_category_returns_422(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $other = Category::create(['name' => 'Other', 'parent_id' => $root->id]);
        app(\Modules\Catalog\App\Services\CategoryService::class)->attachToStore($other, $store->id, ['slug' => 'taken-slug', 'position' => 2]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.update', $this->category),
            [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Test Category',
                'store_id' => (string) $store->id,
                'slug' => 'taken-slug',
                'enabled' => '1',
                'include_in_menu' => '1',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['errors' => ['slug']]);
    }

    public function test_update_with_specific_store_updates_only_that_store(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.update', $this->category),
            [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Test Category Updated',
                'store_id' => (string) $store->id,
                'slug' => 'store-specific-slug',
                'enabled' => '1',
                'include_in_menu' => '1',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['saved' => true]);

        $pivot = $this->category->stores()->where('stores.id', $store->id)->first()->pivot;
        $this->assertSame('store-specific-slug', $pivot->slug);
    }

    public function test_create_category(): void
    {
        $root = Category::where('is_default', true)->first();
        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.store'),
            [
                '_token' => csrf_token(),
                'parent_id' => $root->id,
                'name' => 'New Category',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJsonStructure(['id']);
        $this->assertDatabaseHas('categories', ['name' => 'New Category', 'parent_id' => $root->id]);
    }

    public function test_delete_category_soft_deletes(): void
    {
        $response = $this->actingAs($this->admin)->deleteJson(
            route('catalog.categories.destroy', $this->category),
            ['_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['deleted' => true]);
        $this->assertSoftDeleted('categories', ['id' => $this->category->id]);
    }

    public function test_delete_category_with_products_returns_422(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'DEL-SKU',
            'type' => 'simple',
            'price' => 1000,
            'enabled' => true,
        ]);
        $this->category->products()->attach($product->id, ['position' => 1]);

        $response = $this->actingAs($this->admin)->deleteJson(
            route('catalog.categories.destroy', $this->category),
            ['_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_restore_category(): void
    {
        $this->category->delete();
        $this->assertSoftDeleted('categories', ['id' => $this->category->id]);

        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.restore', ['id' => $this->category->id]),
            ['_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['restored' => true]);
        $this->assertDatabaseHas('categories', ['id' => $this->category->id, 'deleted_at' => null]);
    }

    public function test_move_category(): void
    {
        $parent = Category::create(['name' => 'Parent', 'parent_id' => Category::where('is_default', true)->first()->id]);
        $store = Store::first();
        $parent->stores()->attach($store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 0,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.move', $this->category),
            [
                '_token' => csrf_token(),
                'parent_id' => $parent->id,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['moved' => true]);
        $this->category->refresh();
        $this->assertSame($parent->id, $this->category->parent_id);
    }

    public function test_move_store_root_returns_422(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $store->update(['root_category_id' => $root->id]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.move', $root),
            [
                '_token' => csrf_token(),
                'parent_id' => $this->category->id,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_move_to_different_root_returns_422(): void
    {
        $root1 = Category::where('is_default', true)->first();
        $root2 = Category::create(['name' => 'Second Root', 'parent_id' => null]);
        $store1 = Store::first();
        $store2 = Store::create(['name' => 'Store 2', 'domain' => 's2.local', 'code' => 'S2', 'is_active' => true]);
        $store1->update(['root_category_id' => $root1->id]);
        $store2->update(['root_category_id' => $root2->id]);
        $root2->stores()->attach($store2->id, [
            'slug' => 'second-root',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 0,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $childInTree2 = Category::create(['name' => 'Child Tree 2', 'parent_id' => $root2->id]);
        $childInTree2->stores()->attach($store2->id, [
            'slug' => 'child-tree-2',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.move', $this->category),
            [
                '_token' => csrf_token(),
                'parent_id' => $childInTree2->id,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_move_creates_cycle_returns_422(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $root->id]);
        $parent->stores()->attach($store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 0,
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

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.move', $parent),
            [
                '_token' => csrf_token(),
                'parent_id' => $child->id,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['error']);
    }

    public function test_duplicate_with_options(): void
    {
        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.duplicate-with-options'),
            [
                '_token' => csrf_token(),
                'category_id' => $this->category->id,
                'with_children' => false,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJsonStructure(['id']);
        $this->assertDatabaseHas('categories', ['name' => 'Test Category (copy)']);
    }

    public function test_import_csv_creates_categories(): void
    {
        $csv = "name,slug\nFoo Category,foo-category\nBar Category,bar-category";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);

        $response = $this->actingAs($this->admin)->post(
            route('catalog.categories.import-csv'),
            [
                '_token' => csrf_token(),
                'file' => $file,
                'mappings' => ['name' => 'name', 'slug' => 'slug'],
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['imported' => true, 'created' => 2]);
        $this->assertDatabaseHas('categories', ['name' => 'Foo Category']);
        $this->assertDatabaseHas('categories', ['name' => 'Bar Category']);
    }

    public function test_index_returns_view_with_config(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.categories.index'));

        $response->assertOk();
        $response->assertViewIs('catalog::categories.index');
        $response->assertViewHas(['defaultCategoryId', 'stores', 'categoriesConfig']);
        $config = $response->viewData('categoriesConfig');
        $this->assertIsArray($config);
        $this->assertArrayHasKey('urls', $config);
        $this->assertArrayHasKey('t', $config);
        $urls = $config['urls'];
        $this->assertArrayHasKey('tree', $urls);
        $this->assertArrayHasKey('store', $urls);
        $this->assertArrayHasKey('checkSlug', $urls);
        $this->assertArrayHasKey('suggestSlug', $urls);
    }

    public function test_index_denied_without_permission(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('Manager');

        $response = $this->actingAs($viewer)->get(route('catalog.categories.index'));

        $response->assertForbidden();
    }

    public function test_tree_returns_json_nodes(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.tree'));

        $response->assertOk();
        $data = $response->json();
        $this->assertIsArray($data);
    }

    public function test_tree_with_store_id_returns_store_root(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.tree', ['store_id' => $store->id]));

        $response->assertOk();
        $data = $response->json();
        $this->assertIsArray($data);
    }

    public function test_show_returns_category_json(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.show', [
            'category' => $this->category,
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayHasKey('id', $data);
        $this->assertSame($this->category->id, $data['id']);
        $this->assertArrayHasKey('name', $data);
    }

    public function test_suggest_slug_returns_slug(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.suggest-slug', [
            'name' => 'My New Category',
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $response->assertJson(['slug' => 'my-new-category']);
    }

    public function test_suggest_slug_without_store_returns_simple_slug(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.suggest-slug', [
            'name' => 'Test Name',
        ]));

        $response->assertOk();
        $response->assertJsonStructure(['slug']);
    }

    public function test_check_slug_returns_available_when_free(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.check-slug', [
            'slug' => 'unique-slug-xyz',
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_check_slug_returns_not_available_when_taken(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.check-slug', [
            'slug' => 'test-category',
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $response->assertJson(['available' => false]);
    }

    public function test_check_slug_returns_available_when_excluded_category(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.check-slug', [
            'slug' => 'test-category',
            'store_id' => $store->id,
            'exclude_category_id' => $this->category->id,
        ]));

        $response->assertOk();
        $response->assertJson(['available' => true]);
    }

    public function test_products_returns_paginated_list(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.products.index', [
            'category' => $this->category,
            'store_id' => $store->id,
        ]));

        $response->assertOk();
        $response->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_products_filters_by_search(): void
    {
        $p1 = Product::create(['name' => 'Foo Product', 'sku' => 'FOO-1', 'type' => 'simple', 'price' => 100, 'enabled' => true]);
        $p2 = Product::create(['name' => 'Bar Item', 'sku' => 'BAR-2', 'type' => 'simple', 'price' => 200, 'enabled' => true]);
        $this->category->products()->attach([$p1->id => ['position' => 0], $p2->id => ['position' => 1]]);

        $store = Store::first();
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.products.index', [
            'category' => $this->category,
            'store_id' => $store->id,
            'search' => 'Foo',
        ]));

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('Foo Product', $data[0]['name']);
    }

    public function test_add_product_attaches_product(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-SKU',
            'type' => 'simple',
            'price' => 1000,
            'enabled' => true,
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.products.add', $this->category),
            ['product_id' => $product->id, '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['added' => true]);
        $this->assertTrue($this->category->products()->where('products.id', $product->id)->exists());
    }

    public function test_remove_product_detaches_product(): void
    {
        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-SKU-2',
            'type' => 'simple',
            'price' => 1000,
            'enabled' => true,
        ]);
        $this->category->products()->attach($product->id, ['position' => 1]);

        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.products.remove', [$this->category, $product]),
            ['_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['removed' => true]);
        $this->assertFalse($this->category->products()->where('products.id', $product->id)->exists());
    }

    public function test_reorder_products_updates_positions(): void
    {
        $p1 = Product::create(['name' => 'P1', 'sku' => 'P1', 'type' => 'simple', 'price' => 100, 'enabled' => true]);
        $p2 = Product::create(['name' => 'P2', 'sku' => 'P2', 'type' => 'simple', 'price' => 200, 'enabled' => true]);
        $this->category->products()->attach($p1->id, ['position' => 0]);
        $this->category->products()->attach($p2->id, ['position' => 1]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.products.reorder', $this->category),
            ['product_ids' => [$p2->id, $p1->id], '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['reordered' => true]);
        $this->assertSame(0, $this->category->products()->where('products.id', $p2->id)->first()->pivot->position);
        $this->assertSame(1, $this->category->products()->where('products.id', $p1->id)->first()->pivot->position);
    }

    public function test_add_product_with_invalid_product_id_returns_422(): void
    {
        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.products.add', $this->category),
            ['product_id' => 999999, '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
    }

    public function test_reorder_products_with_invalid_product_ids_returns_422(): void
    {
        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.products.reorder', $this->category),
            ['product_ids' => [999999], '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertStatus(422);
    }

    public function test_redirects_returns_json(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.redirects', $this->category));

        $response->assertOk();
        $response->assertJsonStructure(['redirects']);
    }

    public function test_revisions_returns_json(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.revisions', $this->category));

        $response->assertOk();
        $response->assertJsonStructure(['revisions', 'meta' => ['total', 'page', 'per_page', 'has_more']]);
    }

    public function test_revert_with_invalid_activity_returns_404(): void
    {
        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.revert', ['category' => $this->category, 'activityId' => 999999]),
            ['_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertNotFound();
    }

    public function test_rename_updates_name(): void
    {
        $response = $this->actingAs($this->admin)->patchJson(
            route('catalog.categories.rename', $this->category),
            ['name' => 'Renamed Category', '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['renamed' => true, 'name' => 'Renamed Category']);
        $this->category->refresh();
        $this->assertSame('Renamed Category', $this->category->name);
    }

    public function test_export_tree_returns_json(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('catalog.categories.export-tree'));

        $response->assertOk();
        $data = $response->json();
        $this->assertIsArray($data);
    }

    public function test_import_csv_preview_returns_headers(): void
    {
        $csv = "name,slug,parent\nFoo,foo,Root";
        $file = UploadedFile::fake()->createWithContent('preview.csv', $csv);

        $response = $this->actingAs($this->admin)->post(
            route('catalog.categories.import-csv-preview'),
            ['file' => $file, '_token' => csrf_token()],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJsonStructure(['headers']);
        $this->assertContains('name', $response->json('headers'));
    }

    public function test_import_tree_creates_categories(): void
    {
        $root = Category::where('is_default', true)->first();
        $response = $this->actingAs($this->admin)->postJson(
            route('catalog.categories.import-tree'),
            [
                '_token' => csrf_token(),
                'tree' => [
                    ['name' => 'Level 1', 'children' => [
                        ['name' => 'Level 2', 'children' => []],
                    ]],
                ],
                'parent_id' => $root->id,
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['imported' => true]);
        $this->assertGreaterThanOrEqual(1, $response->json('count'));
        $this->assertDatabaseHas('categories', ['name' => 'Level 1']);
    }
}
