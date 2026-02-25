<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductBundleOption;
use Modules\Catalog\App\Models\ProductBundleSelection;
use Modules\Catalog\App\Services\ProductService;
use Tests\TestCase;

class ProductServiceBundleTest extends TestCase
{
    use RefreshDatabase;

    private ProductService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(ProductService::class);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'SKU-' . uniqid(),
            'name' => 'Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
    }

    public function test_sync_bundle_options_creates_options_and_selections(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child1 = $this->createProduct(['sku' => 'B-CHILD-1', 'name' => 'Child One']);
        $child2 = $this->createProduct(['sku' => 'B-CHILD-2', 'name' => 'Child Two']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Choose items',
                'type' => 'checkbox',
                'required' => true,
                'min_selections' => 1,
                'max_selections' => 2,
                'position' => 0,
                'selections' => [
                    ['product_id' => $child1->id, 'qty' => 1, 'is_default' => true, 'position' => 0],
                    ['product_id' => $child2->id, 'qty' => 2, 'is_default' => false, 'position' => 1],
                ],
            ],
        ]);

        $bundle->load(['bundleOptions.selections']);
        $this->assertCount(1, $bundle->bundleOptions);
        $opt = $bundle->bundleOptions->first();
        $this->assertEquals('Choose items', $opt->title['en'] ?? reset($opt->title));
        $this->assertEquals('checkbox', $opt->type);
        $this->assertTrue($opt->required);
        $this->assertEquals(1, $opt->min_selections);
        $this->assertEquals(2, $opt->max_selections);
        $this->assertCount(2, $opt->selections);
        $this->assertEquals($child1->id, $opt->selections[0]->product_id);
        $this->assertEquals(1, $opt->selections[0]->qty);
        $this->assertTrue($opt->selections[0]->is_default);
        $this->assertEquals($child2->id, $opt->selections[1]->product_id);
        $this->assertEquals(2, $opt->selections[1]->qty);
        $this->assertFalse($opt->selections[1]->is_default);
    }

    public function test_sync_bundle_options_stores_description(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child = $this->createProduct(['sku' => 'B-DESC']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Option A',
                'description' => 'Pick one item.',
                'type' => 'radio',
                'required' => false,
                'selections' => [['product_id' => $child->id, 'qty' => 1]],
            ],
        ]);

        $opt = $bundle->bundleOptions()->first();
        $this->assertNotNull($opt->description);
        $this->assertEquals('Pick one item.', $opt->description['en'] ?? reset($opt->description));
    }

    public function test_sync_bundle_options_ignores_self_product_id(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child = $this->createProduct(['sku' => 'B-OTHER']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Opt',
                'type' => 'select',
                'selections' => [
                    ['product_id' => $child->id, 'qty' => 1],
                    ['product_id' => $bundle->id, 'qty' => 1],
                    ['product_id' => 0, 'qty' => 1],
                ],
            ],
        ]);

        $bundle->load('bundleOptions.selections');
        $this->assertCount(1, $bundle->bundleOptions->first()->selections);
        $this->assertEquals($child->id, $bundle->bundleOptions->first()->selections->first()->product_id);
    }

    public function test_sync_bundle_options_corrects_min_max_when_min_gt_max(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $c1 = $this->createProduct(['sku' => 'B-M1']);
        $c2 = $this->createProduct(['sku' => 'B-M2']);
        $c3 = $this->createProduct(['sku' => 'B-M3']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Opt',
                'min_selections' => 3,
                'max_selections' => 1,
                'selections' => [
                    ['product_id' => $c1->id, 'qty' => 1],
                    ['product_id' => $c2->id, 'qty' => 1],
                    ['product_id' => $c3->id, 'qty' => 1],
                ],
            ],
        ]);

        $opt = $bundle->bundleOptions()->first();
        $this->assertEquals(3, $opt->min_selections);
        $this->assertEquals(3, $opt->max_selections);
    }

    public function test_sync_bundle_options_caps_max_to_selection_count(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $c1 = $this->createProduct(['sku' => 'B-C1']);
        $c2 = $this->createProduct(['sku' => 'B-C2']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Opt',
                'min_selections' => 0,
                'max_selections' => 10,
                'selections' => [
                    ['product_id' => $c1->id, 'qty' => 1],
                    ['product_id' => $c2->id, 'qty' => 1],
                ],
            ],
        ]);

        $opt = $bundle->bundleOptions()->first();
        $this->assertEquals(2, $opt->max_selections);
    }

    public function test_sync_bundle_options_clears_existing(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child = $this->createProduct(['sku' => 'B-OLD']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'First',
                'selections' => [['product_id' => $child->id, 'qty' => 1]],
            ],
        ]);

        $this->assertCount(1, $bundle->bundleOptions);
        $this->assertCount(1, $bundle->bundleOptions->first()->selections);

        $this->service->syncBundleOptions($bundle, []);

        $bundle->load('bundleOptions');
        $this->assertCount(0, $bundle->bundleOptions);
        $this->assertEquals(0, ProductBundleOption::where('product_id', $bundle->id)->count());
        $this->assertEquals(0, ProductBundleSelection::whereIn('bundle_option_id', [])->count());
    }

    public function test_sync_bundle_options_stores_price_delta_and_position(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child = $this->createProduct(['sku' => 'B-DELTA']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Opt',
                'selections' => [
                    ['product_id' => $child->id, 'qty' => 2, 'price_delta' => 50.5, 'position' => 5],
                ],
            ],
        ]);

        $sel = $bundle->bundleOptions->first()->selections->first();
        $this->assertEquals(2, $sel->qty);
        $this->assertEqualsWithDelta(50.5, (float) $sel->price_delta, 0.01);
        $this->assertEquals(5, $sel->position);
    }

    public function test_sync_bundle_options_multiple_options_ordered_by_position(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $c1 = $this->createProduct(['sku' => 'B-M1']);
        $c2 = $this->createProduct(['sku' => 'B-M2']);

        $this->service->syncBundleOptions($bundle, [
            [
                'title' => 'Second',
                'position' => 10,
                'selections' => [['product_id' => $c2->id, 'qty' => 1]],
            ],
            [
                'title' => 'First',
                'position' => 0,
                'selections' => [['product_id' => $c1->id, 'qty' => 1]],
            ],
        ]);

        $opts = $bundle->bundleOptions()->orderBy('position')->get();
        $this->assertCount(2, $opts);
        $this->assertEquals('First', $opts[0]->title['en'] ?? reset($opts[0]->title));
        $this->assertEquals('Second', $opts[1]->title['en'] ?? reset($opts[1]->title));
    }

    public function test_sync_bundle_options_type_radio_and_select(): void
    {
        $bundle = $this->createProduct(['type' => Product::TYPE_BUNDLE]);
        $child = $this->createProduct(['sku' => 'B-TYPE']);

        $this->service->syncBundleOptions($bundle, [
            ['title' => 'Radio', 'type' => 'radio', 'selections' => [['product_id' => $child->id, 'qty' => 1]]],
        ]);
        $opt = $bundle->bundleOptions()->first();
        $this->assertEquals('radio', $opt->type);

        $bundle->bundleOptions()->delete();
        $this->service->syncBundleOptions($bundle, [
            ['title' => 'Select', 'type' => 'select', 'selections' => [['product_id' => $child->id, 'qty' => 1]]],
        ]);
        $opt = $bundle->bundleOptions()->first();
        $this->assertEquals('select', $opt->type);
    }
}
