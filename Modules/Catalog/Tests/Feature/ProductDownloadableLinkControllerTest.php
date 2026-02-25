<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductDownloadableLink;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class ProductDownloadableLinkControllerTest extends TestCase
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

    public function test_index_returns_links_for_downloadable_product(): void
    {
        $product = Product::create([
            'sku' => 'DL-INDEX',
            'name' => 'Downloadable',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
        ProductDownloadableLink::create([
            'product_id' => $product->id,
            'link_type' => 'url',
            'label' => 'Link One',
            'file_path' => 'https://example.com/one',
            'position' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('catalog.products.downloadable-links.index', $product));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonCount(1, 'links');
        $response->assertJsonPath('links.0.label', 'Link One');
    }

    public function test_store_creates_url_link(): void
    {
        $product = Product::create([
            'sku' => 'DL-STORE',
            'name' => 'Downloadable',
            'type' => Product::TYPE_DOWNLOADABLE,
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson(route('catalog.products.downloadable-links.store', $product), [
                '_token' => csrf_token(),
                'link_type' => 'url',
                'label' => 'Google',
                'url' => 'https://google.rs',
                'position' => 0,
            ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('link.label', 'Google');
        $response->assertJsonPath('link.link_type', 'url');
        $this->assertDatabaseHas('product_downloadable_links', [
            'product_id' => $product->id,
            'label' => 'Google',
            'file_path' => 'https://google.rs',
        ]);
    }

    public function test_destroy_deletes_link(): void
    {
        $product = Product::create([
            'sku' => 'DL-DEL',
            'name' => 'Downloadable',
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
            'label' => 'To Delete',
            'file_path' => 'https://example.com/del',
            'position' => 0,
        ]);

        $response = $this->actingAs($this->admin)
            ->deleteJson(route('catalog.products.downloadable-links.destroy', [$product, $link]));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $this->assertDatabaseMissing('product_downloadable_links', ['id' => $link->id]);
    }
}
