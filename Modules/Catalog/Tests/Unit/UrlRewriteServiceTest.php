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

    public function test_create_redirect_with_302(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from-302', 'to-302', $store->id, UrlRewrite::REDIRECT_302);
        $found = $this->service->findByPath('from-302', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_302, $found->redirect_type);
        $this->assertSame('to-302', $found->target_path);
    }

    public function test_create_redirect_with_307(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from-307', 'to-307', $store->id, UrlRewrite::REDIRECT_307);
        $found = $this->service->findByPath('from-307', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_307, $found->redirect_type);
        $this->assertSame('to-307', $found->target_path);
    }

    public function test_create_redirect_with_308(): void
    {
        $store = Store::first();
        $this->service->createRedirect('from-308', 'to-308', $store->id, UrlRewrite::REDIRECT_308);
        $found = $this->service->findByPath('from-308', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_308, $found->redirect_type);
        $this->assertSame('to-308', $found->target_path);
    }

    public function test_create_redirect_404_status_only(): void
    {
        $store = Store::first();
        $this->service->createRedirect('gone-page', null, $store->id, UrlRewrite::REDIRECT_404);
        $found = $this->service->findByPath('gone-page', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_404, $found->redirect_type);
        $this->assertSame('gone-page', $found->target_path);
    }

    public function test_create_redirect_410_status_only(): void
    {
        $store = Store::first();
        $this->service->createRedirect('removed-page', null, $store->id, UrlRewrite::REDIRECT_410);
        $found = $this->service->findByPath('removed-page', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_410, $found->redirect_type);
        $this->assertSame('removed-page', $found->target_path);
    }

    public function test_delete_redirect_by_id(): void
    {
        $store = Store::first();
        $this->service->createRedirect('to-remove', 'target', $store->id);
        $found = $this->service->findByPath('to-remove', $store->id);
        $this->assertNotNull($found);

        $deleted = $this->service->deleteRedirectById($found->id);
        $this->assertTrue($deleted);
        $this->assertNull($this->service->findByPath('to-remove', $store->id));
    }

    public function test_delete_redirect_by_id_returns_false_for_non_redirect(): void
    {
        $store = Store::first();
        $cat = Category::first();
        $rewrite = $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'category-path', $store->id);

        $deleted = $this->service->deleteRedirectById($rewrite->id);
        $this->assertFalse($deleted);
        $this->assertNotNull($this->service->findByPath('category-path', $store->id));
    }

    public function test_delete_redirect_by_store_and_path(): void
    {
        $store = Store::first();
        $this->service->createRedirect('old', 'new', $store->id);
        $this->assertTrue($this->service->deleteRedirect($store->id, 'old'));
        $this->assertNull($this->service->findByPath('old', $store->id));
    }

    public function test_delete_redirect_by_path_returns_false_when_not_found(): void
    {
        $store = Store::first();
        $this->assertFalse($this->service->deleteRedirect($store->id, 'non-existent'));
    }

    public function test_update_redirect_clears_cache_for_old_and_new_path(): void
    {
        $store = Store::first();
        $this->service->createRedirect('old-path', 'target', $store->id);
        $row = UrlRewrite::where('request_path', 'old-path')->first();

        $updated = $this->service->updateRedirect($row->id, 'new-path', 'new-target', $store->id, UrlRewrite::REDIRECT_302);
        $this->assertTrue($updated);

        $this->assertNull($this->service->findByPath('old-path', $store->id));
        $found = $this->service->findByPath('new-path', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::REDIRECT_302, $found->redirect_type);
        $this->assertSame('new-target', $found->target_path);
    }

    public function test_update_redirect_clears_cache_when_store_changes(): void
    {
        $stores = Store::all();
        if ($stores->count() < 2) {
            $this->markTestSkipped('Need at least 2 stores');
        }
        $this->service->createRedirect('movable', 'target', $stores[0]->id);
        $row = UrlRewrite::where('request_path', 'movable')->first();

        $updated = $this->service->updateRedirect($row->id, 'movable', 'target', $stores[1]->id, UrlRewrite::REDIRECT_301);
        $this->assertTrue($updated);

        $this->assertNull($this->service->findByPath('movable', $stores[0]->id));
        $this->assertNotNull($this->service->findByPath('movable', $stores[1]->id));
    }

    public function test_consolidate_redirects_updates_chain_to_direct_target(): void
    {
        $store = Store::first();

        // Chain: aparati -> aparati1
        $this->service->createRedirect('aparati', 'aparati1', $store->id);

        $r1 = $this->service->findByPath('aparati', $store->id);
        $this->assertNotNull($r1);
        $this->assertSame('aparati1', $r1->target_path);

        // Consolidate: redirects pointing to aparati1 should now point to aparati2
        $this->service->consolidateRedirectsToTarget($store->id, 'aparati1', 'aparati2');

        $r1After = UrlRewrite::where('store_id', $store->id)->where('request_path', 'aparati')->first();
        $this->assertNotNull($r1After);
        $this->assertSame('aparati2', $r1After->target_path);
    }

    public function test_consolidate_redirects_updates_multiple_redirects_pointing_to_same_target(): void
    {
        $store = Store::first();

        $this->service->createRedirect('old-a', 'intermediate', $store->id);
        $this->service->createRedirect('old-b', 'intermediate', $store->id);

        $this->service->consolidateRedirectsToTarget($store->id, 'intermediate', 'final');

        $ra = UrlRewrite::where('store_id', $store->id)->where('request_path', 'old-a')->first();
        $rb = UrlRewrite::where('store_id', $store->id)->where('request_path', 'old-b')->first();
        $this->assertNotNull($ra);
        $this->assertNotNull($rb);
        $this->assertSame('final', $ra->target_path);
        $this->assertSame('final', $rb->target_path);
    }

    public function test_consolidate_redirects_does_nothing_when_no_matches(): void
    {
        $store = Store::first();
        $this->service->createRedirect('some-path', 'some-target', $store->id);

        $this->service->consolidateRedirectsToTarget($store->id, 'other-target', 'new-target');

        $row = UrlRewrite::where('store_id', $store->id)->where('request_path', 'some-path')->first();
        $this->assertSame('some-target', $row->target_path);
    }

    /**
     * Slug revert: when reverting to a previous URL, that path may be owned by a redirect.
     * Deleting the redirect first frees the path so the category can reclaim it.
     */
    public function test_delete_redirect_allows_category_to_claim_path_on_slug_revert(): void
    {
        $store = Store::first();
        $cat = Category::where('is_default', false)->first()
            ?? Category::create(['name' => 'Test', 'parent_id' => Category::where('is_default', true)->first()->id]);

        // After slug change A→B: category at B, redirect A→B
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'aparati1', $store->id);
        $this->service->createRedirect('aparati', 'aparati1', $store->id);

        $this->assertNotNull($this->service->findByPath('aparati', $store->id));
        $this->assertSame('redirect', $this->service->findByPath('aparati', $store->id)->entity_type ?? null);

        // Revert: category will claim 'aparati'. Delete redirect first.
        $this->service->deleteRedirect($store->id, 'aparati');
        $this->assertNull($this->service->findByPath('aparati', $store->id));

        // Upsert category at 'aparati' succeeds (no unique constraint violation)
        $this->service->upsert(UrlRewrite::ENTITY_CATEGORY, $cat->id, 'aparati', $store->id);
        $found = $this->service->findByPath('aparati', $store->id);
        $this->assertNotNull($found);
        $this->assertSame(UrlRewrite::ENTITY_CATEGORY, $found->entity_type);
        $this->assertSame('aparati', $found->request_path);
    }
}
