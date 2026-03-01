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

/**
 * Unit tests for RedirectSettingsService.
 * Uses RefreshDatabase – runs migrations only on testing DB (b2c_testing).
 */
class RedirectSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private RedirectSettingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', config('database.default'), 'Tests must use testing DB connection');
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

    public function test_get_redirect_returns_null_for_invalid_id(): void
    {
        $redirect = $this->service->getRedirect(999999);
        $this->assertNull($redirect);
    }

    public function test_get_redirect_returns_redirect_for_valid_id(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('lookup-me', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'lookup-me')->first();

        $redirect = $this->service->getRedirect($row->id);
        $this->assertNotNull($redirect);
        $this->assertSame('lookup-me', $redirect->request_path);
    }

    public function test_update_redirect_modifies_existing(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('before', 'old-target', $store->id);
        $row = UrlRewrite::where('request_path', 'before')->first();

        $result = $this->service->updateRedirect($row->id, 'after', 'new-target', $store->id, UrlRewrite::REDIRECT_302);
        $this->assertTrue($result);

        $this->assertNull($urlService->findByPath('before', $store->id));
        $found = $urlService->findByPath('after', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(302, $found->redirect_type);
        $this->assertSame('new-target', $found->target_path);
    }

    public function test_update_redirect_returns_false_for_invalid_id(): void
    {
        $store = Store::first();
        $result = $this->service->updateRedirect(999999, 'from', 'to', $store->id, UrlRewrite::REDIRECT_301);
        $this->assertFalse($result);
    }

    public function test_delete_redirect_returns_false_for_invalid_id(): void
    {
        $result = $this->service->deleteRedirect(999999);
        $this->assertFalse($result);
    }

    public function test_get_redirects_excludes_non_redirect_entity_types(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'category-slug', $store->id);
        $urlService->createRedirect('redirect-path', 'target', $store->id);

        $redirects = $this->service->getRedirects();
        $this->assertSame(1, $redirects->total());
        $this->assertSame('redirect-path', $redirects->first()->request_path);
    }

    public function test_create_redirect_307(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from-307', 'to-307', $store->id, UrlRewrite::REDIRECT_307);

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('from-307', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(307, $found->redirect_type);
    }

    public function test_create_redirect_308(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from-308', 'to-308', $store->id, UrlRewrite::REDIRECT_308);

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('from-308', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(308, $found->redirect_type);
    }

    public function test_create_redirect_410_with_null_to_path(): void
    {
        $store = Store::first();
        $this->service->createRedirect('dead-410', null, $store->id, UrlRewrite::REDIRECT_410);

        $urlService = $this->app->make(UrlRewriteService::class);
        $found = $urlService->findByPath('dead-410', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(410, $found->redirect_type);
    }

    public function test_get_redirects_orders_by_request_path(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        $urlService->createRedirect('zebra', 'target-z', $store->id);
        $urlService->createRedirect('alpha', 'target-a', $store->id);

        $redirects = $this->service->getRedirects();
        $this->assertSame(2, $redirects->total());
        $this->assertSame('alpha', $redirects->first()->request_path);
    }

    public function test_get_redirects_respects_per_page(): void
    {
        $store = Store::first();
        $urlService = $this->app->make(UrlRewriteService::class);
        for ($i = 1; $i <= 5; $i++) {
            $urlService->createRedirect("path-{$i}", "target-{$i}", $store->id);
        }

        $redirects = $this->service->getRedirects(null, 2);
        $this->assertSame(5, $redirects->total());
        $this->assertSame(2, $redirects->count());
    }
}
