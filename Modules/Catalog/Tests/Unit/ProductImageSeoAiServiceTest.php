<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\ProductImageSeoAiService;
use Tests\TestCase;

class ProductImageSeoAiServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'sku' => 'SKU-'.uniqid(),
            'name' => 'Vitamin C 500mg',
            'type' => 'simple',
            'price' => 100,
            'vat_rate' => 20,
            'enabled' => true,
            'stock_status' => 'in_stock',
            'visibility' => 'catalog_search',
        ], $overrides));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);
        config([
            'catalog.openai.api_key' => 'test-key',
            'catalog.image_seo.ai.enabled' => true,
            'catalog.image_seo.ai.use_vision' => false,
            'catalog.image_seo.ai.text_model' => 'gpt-5.5',
        ]);
    }

    public function test_suggest_returns_alt_and_title_from_openai(): void
    {
        Http::fake([
            'api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'alt' => 'Vitamin C 500mg tablete u beloj ambalaži sa 60 tableta',
                                'title' => 'Vitamin C 500mg — jačanje imuniteta',
                            ]),
                        ],
                    ],
                ],
            ], 200),
        ]);

        $product = $this->createProduct([
            'name' => 'Vitamin C 500mg',
            'sku' => 'VIT-C-500',
            'description' => '<p>Vitamin C 500mg tablete sa 60 tableta za jačanje imuniteta. Prirodan antioksidans.</p>',
            'meta_title' => 'Vitamin C 500mg kupiti online',
        ]);

        $service = app(ProductImageSeoAiService::class);
        $result = $service->suggest(
            $product,
            'content',
            null,
            'description',
            '/storage/products/sample.jpg',
            'sr',
            'Tablete vitamin C za svakodnevnu upotrebu.'
        );

        $this->assertSame('Vitamin C 500mg tablete u beloj ambalaži sa 60 tableta', $result['alt']);
        $this->assertStringContainsString('imunitet', $result['title']);

        Http::assertSent(function ($request) {
            $body = $request->data();
            $content = json_encode($body);
            $this->assertStringContainsString('gpt-5.5', $content);
            $this->assertStringContainsString('Vitamin C 500mg tablete', $content);
            $this->assertStringContainsString('Tablete vitamin C', $content);

            return true;
        });
    }

    public function test_suggest_throws_when_api_key_missing(): void
    {
        config(['catalog.openai.api_key' => '']);

        $product = $this->createProduct();
        $service = app(ProductImageSeoAiService::class);

        $this->expectException(\RuntimeException::class);
        $service->suggest($product, 'content', null, 'description', '/storage/x.jpg');
    }
}
