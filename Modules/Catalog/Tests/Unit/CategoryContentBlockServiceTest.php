<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryContentBlockService;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Tests\TestCase;

class CategoryContentBlockServiceTest extends TestCase
{
    use RefreshDatabase;

    private CategoryContentBlockService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(CategoryContentBlockService::class);
    }

    public function test_updates_single_block_in_description_above(): void
    {
        $store = Store::first();
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Block Cat', 'parent_id' => $root->id]);
        $html = '<p>First</p><p>Second</p>';
        app(CategoryService::class)->attachToStore($category, $store->id, [
            'slug' => 'block-cat',
            'position' => 1,
            'description_above' => $html,
        ]);

        $result = $this->service->updateBlock($category, $store->id, 'description_above', 1, '<p>Second updated</p>');

        $this->assertSame('description_above', $result['field']);
        $this->assertStringContainsString('Second updated', $result['html']);
        $this->assertStringContainsString('First', $category->fresh()->getDescriptionAbove($store->id));
    }
}
