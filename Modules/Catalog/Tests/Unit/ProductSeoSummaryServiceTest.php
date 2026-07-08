<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductSeoSummaryService;
use Tests\TestCase;

class ProductSeoSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
    }

    public function test_summarize_flags_missing_meta_title(): void
    {
        $product = Product::create([
            'sku' => 'SEO-SUM-1',
            'name' => 'Test proizvod',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
            'meta_title' => '',
            'meta_description' => str_repeat('a', 80),
            'description' => '',
            'short_description' => '',
        ]);

        $summary = app(ProductSeoSummaryService::class)->summarize($product);

        $this->assertSame('error', $summary['status']);
        $this->assertContains('meta_missing_title', $summary['flags']);
    }

    public function test_summarize_ok_when_meta_and_images_fine(): void
    {
        $product = Product::create([
            'sku' => 'SEO-SUM-2',
            'name' => 'Test proizvod dva',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
            'meta_title' => str_repeat('a', 30),
            'meta_description' => str_repeat('b', 80),
            'description' => '',
            'short_description' => '',
        ]);

        $summary = app(ProductSeoSummaryService::class)->summarize($product);

        $this->assertSame('ok', $summary['status']);
        $this->assertSame([], $summary['flags']);
    }
}
