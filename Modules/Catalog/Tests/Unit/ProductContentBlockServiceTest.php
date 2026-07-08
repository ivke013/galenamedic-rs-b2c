<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductContentBlockService;
use Tests\TestCase;

class ProductContentBlockServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductContentBlockService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(ProductContentBlockService::class);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Block Edit Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
    }

    public function test_replace_block_at_index_updates_only_target_paragraph(): void
    {
        $html = '<p>First</p><p>Second</p><h2>Title</h2>';
        $updated = $this->service->replaceBlockAtIndex($html, 1, '<p>Second updated</p>');

        $this->assertStringContainsString('First', $updated);
        $this->assertStringContainsString('Second updated', $updated);
        $this->assertStringNotContainsString('>Second<', $updated);
        $this->assertStringContainsString('Title', $updated);
    }

    public function test_update_block_persists_on_product(): void
    {
        $product = $this->createProduct([
            'description' => '<p>Line one</p><p>Line two</p>',
        ]);

        $result = $this->service->updateBlock($product, 'description', 0, '<p>Line one edited</p>');

        $product->refresh();
        $this->assertStringContainsString('Line one edited', (string) $product->description);
        $this->assertStringContainsString('Line two', (string) $product->description);
        $this->assertSame('description', $result['field']);
    }

    public function test_update_block_replaces_whole_list(): void
    {
        $product = $this->createProduct([
            'description' => '<ul><li>One</li><li>Two</li></ul><p>After</p>',
        ]);

        $result = $this->service->updateBlock($product, 'description', 0, '<ul><li>One</li><li>Two</li><li>Three</li></ul>');

        $product->refresh();
        $this->assertStringContainsString('<li>Three</li>', (string) $product->description);
        $this->assertStringContainsString('After', (string) $product->description);
        $this->assertSame('description', $result['field']);
    }

    public function test_update_block_replaces_table(): void
    {
        $product = $this->createProduct([
            'description' => '<table><tr><td>A</td><td>B</td></tr></table>',
        ]);

        $result = $this->service->updateBlock(
            $product,
            'description',
            0,
            '<table><tr><td>A updated</td><td>B</td></tr></table>'
        );

        $product->refresh();
        $this->assertStringContainsString('A updated', (string) $product->description);
        $this->assertSame('description', $result['field']);
    }
}
