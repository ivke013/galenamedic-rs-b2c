<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryConfigService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryConfigServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_get_categories_index_config_returns_urls_and_translations(): void
    {
        $defaultCategory = Category::getDefault();
        $service = $this->app->make(CategoryConfigService::class);

        $config = $service->getCategoriesIndexConfig($defaultCategory?->id);

        $this->assertArrayHasKey('urls', $config);
        $this->assertArrayHasKey('t', $config);
        $this->assertArrayHasKey('locale', $config);
        $this->assertArrayHasKey('defaultCategoryId', $config);
        $urls = $config['urls'];
        $this->assertArrayHasKey('tree', $urls);
        $this->assertArrayHasKey('store', $urls);
        $this->assertArrayHasKey('checkSlug', $urls);
        $this->assertArrayHasKey('suggestSlug', $urls);
        $translations = $config['t'];
        $this->assertArrayHasKey('saved', $translations);
        $this->assertArrayHasKey('slugAvailable', $translations);
    }

    public function test_get_categories_index_config_includes_media_folders_when_media_available(): void
    {
        $service = $this->app->make(CategoryConfigService::class);
        $config = $service->getCategoriesIndexConfig(null);

        $this->assertArrayHasKey('mediaFolders', $config);
        $folders = $config['mediaFolders'];
        if (!empty($folders)) {
            $this->assertArrayHasKey('hero', $folders);
            $this->assertArrayHasKey('gallery', $folders);
        }
    }
}
