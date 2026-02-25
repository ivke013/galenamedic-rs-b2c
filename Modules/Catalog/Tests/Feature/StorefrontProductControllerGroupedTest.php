<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class StorefrontProductControllerGroupedTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->store = Store::create([
            'name' => 'Shop Test',
            'domain' => 'shop.local',
            'code' => 'SHOP',
            'is_active' => true,
            'root_category_id' => Category::where('is_default', true)->first()->id,
        ]);
    }

    public function test_grouped_product_page_loads_with_grouped_children(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $child1 = Product::create([
            'sku' => 'GP-CHILD-1',
            'name' => 'Grouped Child One',
            'type' => 'simple',
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child1->stores()->attach($this->store->id);
        $child1->categories()->sync($categoryIds);

        $child2 = Product::create([
            'sku' => 'GP-CHILD-2',
            'name' => 'Grouped Child Two',
            'type' => 'simple',
            'price' => 2000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child2->stores()->attach($this->store->id);
        $child2->categories()->sync($categoryIds);

        $grouped = Product::create([
            'sku' => 'GP-MAIN',
            'name' => 'Grouped Product',
            'type' => Product::TYPE_GROUPED,
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $grouped->stores()->attach($this->store->id);
        $grouped->categories()->sync($categoryIds);
        $grouped->groupedProducts()->attach($child1->id, ['position' => 0, 'qty' => 1]);
        $grouped->groupedProducts()->attach($child2->id, ['position' => 1, 'qty' => 2]);

        $response = $this->get('http://shop.local/product/' . $grouped->id);

        $response->assertOk();
        $response->assertViewIs('product');
        $response->assertViewHas('product', fn ($p) => $p->id === $grouped->id && $p->isGrouped());

        $product = $response->viewData('product');
        $this->assertTrue($product->isGrouped());
        $this->assertTrue($product->relationLoaded('groupedProductsList') || $product->relationLoaded('groupedProducts'));
        $children = $product->groupedProductsList ?? $product->groupedProducts;
        $this->assertNotNull($children);
        $this->assertCount(2, $children);
        $names = $children->pluck('name')->toArray();
        $this->assertContains('Grouped Child One', $names);
        $this->assertContains('Grouped Child Two', $names);
    }

    public function test_grouped_product_page_contains_grouped_table_markup(): void
    {
        $categoryIds = Category::limit(1)->pluck('id')->toArray();
        if (empty($categoryIds)) {
            $this->markTestSkipped('Category required');
        }

        $child = Product::create([
            'sku' => 'GP-SINGLE',
            'name' => 'Single Child',
            'type' => 'simple',
            'price' => 500,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $child->stores()->attach($this->store->id);
        $child->categories()->sync($categoryIds);

        $grouped = Product::create([
            'sku' => 'GP-ONE',
            'name' => 'Grouped One Child',
            'type' => Product::TYPE_GROUPED,
            'price' => 0,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        $grouped->stores()->attach($this->store->id);
        $grouped->categories()->sync($categoryIds);
        $grouped->groupedProducts()->attach($child->id, ['position' => 0, 'qty' => 1]);

        $response = $this->get('http://shop.local/product/' . $grouped->id);

        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('grouped-add-form', $content);
        $this->assertStringContainsString('Single Child', $content);
        $this->assertStringContainsString('method="post"', $content);
    }
}
