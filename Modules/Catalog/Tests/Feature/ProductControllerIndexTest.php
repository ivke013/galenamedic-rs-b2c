<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

/**
 * Unit/Feature tests for product index (listing) page.
 * Covers: display, filters (search, enabled, brand, category, price, sku, type),
 * pagination, sorting, auth, view data.
 */
class ProductControllerIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
    }

    private function createProduct(array $overrides = []): Product
    {
        $defaults = [
            'sku' => 'SKU-' . uniqid(),
            'name' => 'Test Product',
            'type' => 'simple',
            'price' => 10000, // 100.00 in cents
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'availability' => Product::AVAILABILITY_AVAILABLE,
            'visibility' => 'catalog_search',
        ];

        return Product::create(array_merge($defaults, $overrides));
    }

    public function test_index_requires_authentication(): void
    {
        $response = $this->get(route('catalog.products.index'));

        $response->assertRedirect();
        $this->assertTrue(str_contains($response->headers->get('Location'), 'login'));
    }

    public function test_index_displays_products(): void
    {
        $product = $this->createProduct(['name' => 'Acme Widget', 'sku' => 'ACME-001']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $response->assertViewIs('catalog::products.index');
        $response->assertSee('Acme Widget', false);
        $response->assertSee('ACME-001', false);
    }

    public function test_index_displays_empty_state_when_no_products(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(0, $products->total());
    }

    public function test_index_view_data_contains_brands_categories_stores_and_columns(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $response->assertViewHas('brands');
        $response->assertViewHas('categories');
        $response->assertViewHas('stores');
        $response->assertViewHas('availableColumns');
        $response->assertViewHas('visibleColumnsCount');
        $response->assertViewHas('totalColumnsCount');
        $response->assertViewHas('filters');

        $filters = $response->viewData('filters');
        $this->assertArrayHasKey('search', $filters);
        $this->assertArrayHasKey('enabled', $filters);
        $this->assertArrayHasKey('brand_id', $filters);
        $this->assertArrayHasKey('category_id', $filters);
        $this->assertArrayHasKey('store_id', $filters);
        $this->assertArrayHasKey('price_from', $filters);
        $this->assertArrayHasKey('price_to', $filters);
        $this->assertArrayHasKey('sku', $filters);
        $this->assertArrayHasKey('type', $filters);
        $this->assertArrayHasKey('sort_by', $filters);
        $this->assertArrayHasKey('sort_dir', $filters);
        $this->assertArrayHasKey('per_page', $filters);
        $this->assertArrayHasKey('availability', $filters);
        $this->assertArrayHasKey('seo_status', $filters);
    }

    public function test_index_filter_by_availability(): void
    {
        $this->createProduct(['name' => 'Available Product', 'availability' => Product::AVAILABILITY_AVAILABLE]);
        $this->createProduct(['name' => 'On Request Product', 'availability' => Product::AVAILABILITY_ON_REQUEST]);
        $this->createProduct(['name' => 'Out Of Stock Product', 'availability' => Product::AVAILABILITY_UNAVAILABLE]);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['availability' => Product::AVAILABILITY_ON_REQUEST]));

        $response->assertOk();
        $response->assertSee('On Request Product', false);
        $response->assertDontSee('Available Product', false);
        $response->assertDontSee('Out Of Stock Product', false);
    }

    public function test_index_grid_shows_availability_and_seo_status_columns(): void
    {
        $this->createProduct(['name' => 'Any Product']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $response->assertSee('Availability', false);
        $response->assertSee('SEO Status', false);
        $response->assertSee('Issues', false);
    }

    public function test_index_filter_by_search_name(): void
    {
        $this->createProduct(['name' => 'Unique Product Alpha', 'sku' => 'UPA-001']);
        $this->createProduct(['name' => 'Other Product Beta', 'sku' => 'OPB-002']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['search' => 'Alpha']));

        $response->assertOk();
        $response->assertSee('Unique Product Alpha', false);
        $response->assertDontSee('Other Product Beta', false);
    }

    public function test_index_filter_by_search_sku(): void
    {
        $this->createProduct(['name' => 'Product One', 'sku' => 'XYZ-999']);
        $this->createProduct(['name' => 'Product Two', 'sku' => 'ABC-111']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['search' => 'XYZ']));

        $response->assertOk();
        $response->assertSee('XYZ-999', false);
        $response->assertDontSee('ABC-111', false);
    }

    public function test_index_filter_by_search_partial_name(): void
    {
        $this->createProduct(['name' => 'Product A Unique']);
        $this->createProduct(['name' => 'Product B Other']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['search' => 'Unique']));

        $response->assertOk();
        $response->assertSee('Product A Unique', false);
        $response->assertDontSee('Product B Other', false);
    }

    public function test_index_filter_by_enabled_true(): void
    {
        $this->createProduct(['name' => 'Enabled Product', 'enabled' => true]);
        $this->createProduct(['name' => 'Disabled Product', 'enabled' => false]);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['enabled' => '1']));

        $response->assertOk();
        $response->assertSee('Enabled Product', false);
        $response->assertDontSee('Disabled Product', false);
    }

    public function test_index_filter_by_enabled_false(): void
    {
        $this->createProduct(['name' => 'Enabled Product', 'enabled' => true]);
        $this->createProduct(['name' => 'Disabled Product', 'enabled' => false]);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['enabled' => '0']));

        $response->assertOk();
        $response->assertSee('Disabled Product', false);
        $response->assertDontSee('Enabled Product', false);
    }

    public function test_index_filter_by_brand_id(): void
    {
        $brandA = Brand::create(['name' => 'Brand A', 'slug' => 'brand-a', 'status' => 'active']);
        $brandB = Brand::create(['name' => 'Brand B', 'slug' => 'brand-b', 'status' => 'active']);

        $this->createProduct(['name' => 'Product Brand A', 'brand_id' => $brandA->id]);
        $this->createProduct(['name' => 'Product Brand B', 'brand_id' => $brandB->id]);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['brand_id' => $brandA->id]));

        $response->assertOk();
        $response->assertSee('Product Brand A', false);
        $response->assertDontSee('Product Brand B', false);
    }

    public function test_index_filter_by_category_id(): void
    {
        $root = Category::where('is_default', true)->first();
        $catA = Category::create(['name' => 'Cat A', 'parent_id' => $root->id]);
        $catB = Category::create(['name' => 'Cat B', 'parent_id' => $root->id]);

        $p1 = $this->createProduct(['name' => 'Product In Cat A']);
        $p2 = $this->createProduct(['name' => 'Product In Cat B']);

        $p1->categories()->attach($catA->id, ['position' => 0]);
        $p2->categories()->attach($catB->id, ['position' => 0]);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['category_id' => $catA->id]));

        $response->assertOk();
        $response->assertSee('Product In Cat A', false);
        $response->assertDontSee('Product In Cat B', false);
    }

    public function test_index_filter_by_price_from(): void
    {
        $this->createProduct(['name' => 'Cheap Product', 'price' => 5000]);   // 50.00
        $this->createProduct(['name' => 'Expensive Product', 'price' => 15000]); // 150.00

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['price_from' => '100']));

        $response->assertOk();
        $response->assertSee('Expensive Product', false);
        $response->assertDontSee('Cheap Product', false);
    }

    public function test_index_filter_by_price_to(): void
    {
        $this->createProduct(['name' => 'Cheap Product', 'price' => 5000]);   // 50.00
        $this->createProduct(['name' => 'Expensive Product', 'price' => 15000]); // 150.00

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['price_to' => '80']));

        $response->assertOk();
        $response->assertSee('Cheap Product', false);
        $response->assertDontSee('Expensive Product', false);
    }

    public function test_index_filter_by_sku(): void
    {
        $this->createProduct(['name' => 'Product A', 'sku' => 'PART-123-X']);
        $this->createProduct(['name' => 'Product B', 'sku' => 'PART-456-Y']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['sku' => '123']));

        $response->assertOk();
        $response->assertSee('PART-123-X', false);
        $response->assertDontSee('PART-456-Y', false);
    }

    public function test_index_filter_by_type(): void
    {
        $this->createProduct(['name' => 'Alpha Simple Type Product', 'type' => 'simple']);
        $this->createProduct(['name' => 'Beta Configurable Type Product', 'type' => 'configurable']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['type' => 'configurable']));

        $response->assertOk();
        $response->assertSee('Beta Configurable Type Product', false);
        $response->assertDontSee('Alpha Simple Type Product', false);
    }

    public function test_index_filter_by_store_id(): void
    {
        $storeA = Store::create([
            'name' => 'Store A',
            'domain' => 'storea.test',
            'code' => 'STORE_A',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);
        $storeB = Store::create([
            'name' => 'Store B',
            'domain' => 'storeb.test',
            'code' => 'STORE_B',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);

        $pA = $this->createProduct(['name' => 'Product In Store A']);
        $pB = $this->createProduct(['name' => 'Product In Store B']);
        $pA->stores()->attach($storeA->id);
        $pB->stores()->attach($storeB->id);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['store_id' => $storeA->id]));

        $response->assertOk();
        $response->assertSee('Product In Store A', false);
        $response->assertDontSee('Product In Store B', false);
    }

    public function test_index_sort_by_name_asc(): void
    {
        $this->createProduct(['name' => 'Zebra Product', 'sku' => 'Z1']);
        $this->createProduct(['name' => 'Alpha Product', 'sku' => 'A1']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', [
            'sort_by' => 'name',
            'sort_dir' => 'asc',
        ]));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame('Alpha Product', $products->first()->name);
    }

    public function test_index_sort_by_name_desc(): void
    {
        $this->createProduct(['name' => 'Alpha Product', 'sku' => 'A1']);
        $this->createProduct(['name' => 'Zebra Product', 'sku' => 'Z1']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', [
            'sort_by' => 'name',
            'sort_dir' => 'desc',
        ]));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame('Zebra Product', $products->first()->name);
    }

    public function test_index_sort_by_id_default_desc(): void
    {
        $p1 = $this->createProduct(['name' => 'First', 'sku' => 'F1']);
        $p2 = $this->createProduct(['name' => 'Second', 'sku' => 'S2']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame($p2->id, $products->first()->id);
    }

    public function test_index_pagination_per_page_allowed_values(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->createProduct(['name' => "Product $i", 'sku' => "P-$i"]);
        }

        foreach ([10, 20, 30, 50, 100, 200] as $perPage) {
            $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['per_page' => $perPage]));
            $response->assertOk();
            $products = $response->viewData('products');
            $expected = min($perPage, 25);
            $this->assertSame($expected, $products->count(), "per_page=$perPage");
            $this->assertSame(25, $products->total());
        }
    }

    public function test_index_pagination_invalid_per_page_falls_back_to_20(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->createProduct(['name' => "Product $i", 'sku' => "P-$i"]);
        }

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', ['per_page' => 999]));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(20, $products->count());
        $this->assertSame(20, $response->viewData('filters')['per_page']);
    }

    public function test_index_pagination_page_2(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->createProduct(['name' => "Product $i", 'sku' => "P-$i"]);
        }

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', [
            'per_page' => 10,
            'page' => 2,
        ]));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertSame(10, $products->count());
        $this->assertSame(25, $products->total());
        $this->assertSame(2, $products->currentPage());
    }

    public function test_index_preserves_query_string_on_pagination(): void
    {
        $this->createProduct(['name' => 'Filtered Product', 'sku' => 'FP-1']);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index', [
            'search' => 'Filtered',
            'page' => 1,
        ]));

        $response->assertOk();
        $products = $response->viewData('products');
        $this->assertTrue($products->hasPages() || $products->total() > 0);
        $this->assertStringContainsString('search=Filtered', $products->url(1));
    }

    public function test_index_products_eager_load_brand_categories_and_stores(): void
    {
        $brand = Brand::create(['name' => 'Test Brand', 'slug' => 'test-brand', 'status' => 'active']);
        $cat = Category::create(['name' => 'Test Cat', 'parent_id' => Category::where('is_default', true)->first()->id]);
        $store = Store::first();
        $product = $this->createProduct(['brand_id' => $brand->id]);
        $product->categories()->attach($cat->id, ['position' => 0]);
        $product->stores()->attach($store->id);

        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $products = $response->viewData('products');
        $p = $products->first();
        $this->assertTrue($p->relationLoaded('brand'));
        $this->assertTrue($p->relationLoaded('categories'));
        $this->assertTrue($p->relationLoaded('stores'));
    }

    public function test_index_includes_store_change_preloader_with_loading_message(): void
    {
        $response = $this->actingAs($this->admin)->get(route('catalog.products.index'));

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('products-store-preloader', $content);
        $this->assertStringContainsString(__('catalog::catalog.loading_products_for_store'), $content);
    }

    public function test_index_ajax_returns_html_and_includes_store_names_in_websites_column(): void
    {
        $storeA = Store::create([
            'name' => 'My Store Alpha',
            'domain' => 'alpha.test',
            'code' => 'ALPHA',
            'currency' => 'RSD',
            'is_active' => true,
            'is_default' => false,
        ]);
        $product = $this->createProduct(['name' => 'Product With Store']);
        $product->stores()->attach($storeA->id);

        $response = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('catalog.products.index'));

        $response->assertOk();
        $response->assertJsonStructure(['html', 'total']);
        $content = $response->json('html');
        $this->assertStringContainsString('Product With Store', $content);
        $this->assertStringContainsString('My Store Alpha', $content);
    }
}
