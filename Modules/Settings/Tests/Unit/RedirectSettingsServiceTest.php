<?php

namespace Modules\Settings\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\Settings\App\Services\RedirectSettingsService;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RedirectSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private RedirectSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        Permission::firstOrCreate(['name' => 'settings.redirects.*', 'guard_name' => 'web']);
        $this->service = $this->app->make(RedirectSettingsService::class);
    }

    public function test_get_redirects_returns_paginated_list(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('old', 'new', $store->id);

        $redirects = $this->service->getRedirects();
        $this->assertSame(1, $redirects->total());
        $this->assertSame('old', $redirects->first()->request_path);
    }

    public function test_get_redirects_filters_by_store(): void
    {
        $stores = Store::all();
        if ($stores->count() < 2) {
            $this->markTestSkipped('Need at least 2 stores');
        }
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('path-a', 'target-a', $stores[0]->id);
        $urlService->createRedirect('path-b', 'target-b', $stores[1]->id);

        $redirects = $this->service->getRedirects($stores[0]->id);
        $this->assertSame(1, $redirects->total());
        $this->assertSame('path-a', $redirects->first()->request_path);
    }

    public function test_create_redirect(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from', 'to', $store->id, UrlRewrite::REDIRECT_301);

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('from', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_301, $found->redirect_type);
        $this->assertSame('to', $found->target_path);
    }

    public function test_create_redirect_404_with_null_to_path(): void
    {
        $store = Store::first();
        $this->service->createRedirect('dead-page', null, $store->id, UrlRewrite::REDIRECT_404);

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('dead-page', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_404, $found->redirect_type);
    }

    public function test_delete_redirect(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('to-del', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'to-del')->first();

        $deleted = $this->service->deleteRedirect($row->id);
        $this->assertTrue($deleted);
        $this->assertNull($urlService->findByPath('to-del', $store->id));
    }

    public function test_is_path_available_for_redirect_returns_true_when_free(): void
    {
        $store = Store::first();
        $this->assertTrue($this->service->isPathAvailableForRedirect('free-path', $store->id));
    }

    public function test_is_path_available_for_redirect_returns_true_when_used_by_redirect(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('existing-redirect', 'target', $store->id);

        $this->assertTrue($this->service->isPathAvailableForRedirect('existing-redirect', $store->id));
    }

    public function test_is_path_available_for_redirect_returns_false_when_used_by_category(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'category-slug', $store->id);

        $this->assertFalse($this->service->isPathAvailableForRedirect('category-slug', $store->id));
    }

    public function test_get_stores_returns_active_stores(): void
    {
        $stores = $this->service->getStores();
        $this->assertGreaterThanOrEqual(1, $stores->count());
        $this->assertTrue($stores->first()->is_active);
    }
}
