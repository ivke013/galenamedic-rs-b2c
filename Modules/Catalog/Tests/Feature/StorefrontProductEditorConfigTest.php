<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Product;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class StorefrontProductEditorConfigTest extends TestCase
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

    public function test_guest_cannot_load_storefront_editor_config(): void
    {
        $product = $this->createProduct();

        $this->getJson(route('catalog.products.storefront-editor-config', $product))
            ->assertUnauthorized();
    }

    public function test_admin_can_load_storefront_editor_config(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $product = $this->createProduct();

        $response = $this->actingAs($admin)
            ->getJson(route('catalog.products.storefront-editor-config', $product));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('config.productId', $product->id);
        $response->assertJsonStructure([
            'config' => [
                'urls' => ['quickUpdate', 'adminEdit'],
                'general' => ['name', 'sku', 'slug'],
            ],
        ]);
    }

    private function createProduct(): Product
    {
        return Product::create([
            'sku' => 'CFG-'.uniqid(),
            'name' => 'Config Test Product',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ]);
    }
}
