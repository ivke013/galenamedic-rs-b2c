<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductDownloadableLink;
use Tests\TestCase;

class ProductDownloadableTest extends TestCase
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

    public function test_product_downloadable_has_download_rules_attributes(): void
    {
        $product = Product::create([
            'sku' => 'DL-1',
            'name' => 'Downloadable Product',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 1000,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
            'download_limit' => 5,
            'download_expires_in_days' => 30,
            'download_requires_login' => true,
        ]);

        $this->assertSame(5, $product->download_limit);
        $this->assertSame(30, $product->download_expires_in_days);
        $this->assertTrue($product->download_requires_login);
    }

    public function test_product_is_downloadable(): void
    {
        $product = Product::create([
            'sku' => 'DL-2',
            'name' => 'E-book',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 500,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $this->assertTrue($product->isDownloadable());
    }

    public function test_product_has_downloadable_links_relationship(): void
    {
        $product = Product::create([
            'sku' => 'DL-3',
            'name' => 'Digital Product',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $link = ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => 'url',
            'label' => 'Manual PDF',
            'file_path' => 'https://example.com/manual.pdf',
            'position' => 0,
        ]);

        $product->load('downloadableLinks');
        $this->assertCount(1, $product->downloadableLinks);
        $this->assertTrue($product->downloadableLinks->first()->isFile() === false);
    }

    public function test_downloadable_link_is_file(): void
    {
        $product = Product::create([
            'sku' => 'DL-4',
            'name' => 'Product',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $link = ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => 'file',
            'label' => 'File.pdf',
            'file_path' => 'downloadables/file.pdf',
            'position' => 0,
        ]);

        $this->assertTrue($link->isFile());
    }

    public function test_downloadable_link_get_display_label_uses_label(): void
    {
        $product = Product::create([
            'sku' => 'DL-5',
            'name' => 'Product',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $link = ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => 'url',
            'label' => 'Uputstvo.pdf',
            'file_path' => 'https://example.com/uputstvo.pdf',
            'position' => 0,
        ]);

        $this->assertSame('Uputstvo.pdf', $link->getDisplayLabel());
    }
}
