<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class UrlRewriteServiceTest extends TestCase
{
    use RefreshDatabase;

    private UrlRewriteService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(UrlRewriteService::class);
    }

    public function test_find_by_path_returns_null_for_empty(): void
    {
        $store = Store::first();
        $this->assertNull($this->service->findByPath('', $store->id));
        $this->assertNull($this->service->findByPath('/', $store->id));
    }

    public function test_upsert_creates_rewrite(): void
    {
        $store = Store::first();
        $cat = Category::where('is_default', false)->first() ?? Category::create(['name' => 'Test', 'parent_id' => Category::where('is_default', true)->first()->id]);

        $rewrite = $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'test-category', $store->id);
        $this->assertSame('test-category', $rewrite->request_path);
        $this->assertSame(UrlRewrite::ENTITY_CATEGORY, $rewrite->entity_type);
    }

    public function test_find_by_path_returns_rewrite(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'my-path', $store->id);

        $found = $this->service->findByPath('my-path', $store->id);
        $this->assertNotNull($found);
        $this->assertSame($cat->id, (int) $found->entity_id);
    }

    public function test_delete_for_entity_removes_rewrite(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'to-delete', $store->id);
        $this->service->deleteForEntity(UrlRewrite::ENTITY_CATEGORY, $cat->id);
        $this->assertNull($this->service->findByPath('to-delete', $store->id));
    }

    public function test_is_path_available_returns_false_when_taken(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'taken', $store->id);
        $this->assertFalse($this->service->isPathAvailable('taken', $store->id));
    }

    public function test_is_path_available_returns_true_when_excluded(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'mine', $store->id);
        $this->assertTrue($this->service->isPathAvailable('mine', $store->id, UrlRewrite::ENTITY_CATEGORY, $cat->id));
    }

    public function test_create_redirect(): void
    {
        $store = Store::first();
        $this->service->createRedirect('old-path', 'new-path', $store->id);
        $found = $this->service->findByPath('old-path', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_301, $found->redirect_type);
        $this->assertSame('new-path', $found->target_path);
    }
}
