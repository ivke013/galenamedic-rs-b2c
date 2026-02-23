<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\BrandService;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class BrandServiceTest extends TestCase
{
    use RefreshDatabase;

    private BrandService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->service = $this->app->make(BrandService::class);
    }

    public function test_create_brand_syncs_to_url_rewrite(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $brand = $this->service->create([
            'name' => 'Test Brand',
            'status' => 'active',
        ]);

        $this->assertNotNull($brand);
        $this->assertSame('Test Brand', $brand->getName());
        $this->assertSame('test-brand', $brand->getSlug());

        $store = Store::where('is_active', true)->first();
        if ($store) {
            $rewrite = \Modules\Catalog\App\Services\UrlRewriteService::class;
            $urlService = $this->app->make($rewrite);
            $found = $urlService->findByPath(BrandService::BRAND_PATH_PREFIX . 'test-brand', $store->id);
            $this->assertNotNull($found);
            $this->assertSame(UrlRewrite::ENTITY_BRAND, $found->entity_type);
            $this->assertSame($brand->id, (int) $found->entity_id);
        }
    }

    public function test_create_brand_with_custom_slug(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $brand = $this->service->create([
            'name' => 'My Brand',
            'slug' => 'custom-slug',
            'status' => 'active',
        ]);

        $this->assertSame('custom-slug', $brand->getSlug());
    }

    public function test_update_brand_with_slug_change_creates_redirect(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $brand = $this->service->create([
            'name' => 'Old Name',
            'slug' => 'old-slug',
            'status' => 'active',
        ]);

        $updated = $this->service->update($brand, [
            'slug' => 'new-slug',
            'create_redirect' => true,
        ]);

        $this->assertSame('new-slug', $updated->getSlug());
        $this->assertNotNull($updated->syncRedirectInfo ?? null);
        $this->assertTrue($updated->syncRedirectInfo['redirect_created'] ?? false);
        $this->assertSame(BrandService::BRAND_PATH_PREFIX . 'old-slug', $updated->syncRedirectInfo['redirect_from'] ?? null);
        $this->assertSame(BrandService::BRAND_PATH_PREFIX . 'new-slug', $updated->syncRedirectInfo['redirect_to'] ?? null);

        $store = Store::where('is_active', true)->first();
        if ($store) {
            $urlService = $this->app->make(\Modules\Catalog\App\Services\UrlRewriteService::class);
            $redirect = $urlService->findByPath(BrandService::BRAND_PATH_PREFIX . 'old-slug', $store->id);
            $this->assertNotNull($redirect);
            $this->assertSame(UrlRewrite::REDIRECT_301, $redirect->redirect_type);
        }
    }

    public function test_delete_brand_removes_url_rewrites(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $brand = $this->service->create([
            'name' => 'To Delete',
            'slug' => 'to-delete',
            'status' => 'active',
        ]);

        $brandId = $brand->id;
        $this->service->delete($brand);

        $this->assertNull(Brand::find($brandId));
        $count = UrlRewrite::where('entity_type', UrlRewrite::ENTITY_BRAND)->where('entity_id', $brandId)->count();
        $this->assertSame(0, $count);
    }

    public function test_is_slug_available_returns_true_for_new_slug(): void
    {
        if (!Schema::hasTable('url_rewrite')) {
            $this->markTestSkipped('url_rewrite table not migrated');
        }

        $this->assertTrue($this->service->isSlugAvailable('available-brand'));
    }

    public function test_is_slug_available_returns_false_when_taken(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $this->service->create([
            'name' => 'Taken',
            'slug' => 'taken-slug',
            'status' => 'active',
        ]);

        $this->assertFalse($this->service->isSlugAvailable('taken-slug'));
    }

    public function test_ensure_unique_slug_appends_suffix_when_taken(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $this->service->create([
            'name' => 'First',
            'slug' => 'duplicate',
            'status' => 'active',
        ]);

        $suggested = $this->service->ensureUniqueSlugForSuggestion('duplicate');
        $this->assertSame('duplicate-2', $suggested);
    }

    public function test_create_brand_with_supplier_id(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('suppliers') || !\Illuminate\Support\Facades\Schema::hasColumn('brands', 'supplier_id')) {
            $this->markTestSkipped('suppliers table or supplier_id column not available');
        }

        $supplier = \Modules\Catalog\App\Models\Supplier::create(['name' => 'Test Supplier', 'code' => 'TS01']);

        $brand = $this->service->create([
            'name' => 'Brand With Supplier',
            'slug' => 'brand-with-supplier',
            'status' => 'active',
            'supplier_id' => $supplier->id,
        ]);

        $this->assertSame($supplier->id, $brand->supplier_id);
        $this->assertNotNull($brand->supplier);
        $this->assertSame('Test Supplier', $brand->supplier->name);
    }

    public function test_update_brand_with_supplier_id(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('suppliers') || !\Illuminate\Support\Facades\Schema::hasColumn('brands', 'supplier_id')) {
            $this->markTestSkipped('suppliers table or supplier_id column not available');
        }

        $supplier = \Modules\Catalog\App\Models\Supplier::create(['name' => 'Updated Supplier', 'code' => 'US01']);
        $brand = $this->service->create([
            'name' => 'Brand',
            'slug' => 'brand',
            'status' => 'active',
        ]);

        $this->assertNull($brand->supplier_id);

        $updated = $this->service->update($brand, ['supplier_id' => $supplier->id]);

        $this->assertSame($supplier->id, $updated->supplier_id);
    }

    public function test_update_brand_clears_supplier_when_null(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('suppliers') || !\Illuminate\Support\Facades\Schema::hasColumn('brands', 'supplier_id')) {
            $this->markTestSkipped('suppliers table or supplier_id column not available');
        }

        $supplier = \Modules\Catalog\App\Models\Supplier::create(['name' => 'Supplier', 'code' => 'S1']);
        $brand = $this->service->create([
            'name' => 'Brand',
            'slug' => 'brand',
            'status' => 'active',
            'supplier_id' => $supplier->id,
        ]);

        $updated = $this->service->update($brand, ['supplier_id' => null]);

        $this->assertNull($updated->supplier_id);
    }

    public function test_sync_brand_to_url_rewrite_creates_for_all_active_stores(): void
    {
        if (!Schema::hasTable('url_rewrite') || !Schema::hasTable('brands')) {
            $this->markTestSkipped('Required tables not migrated');
        }

        $storeCount = Store::where('is_active', true)->count();
        if ($storeCount < 1) {
            $this->markTestSkipped('Need at least one active store');
        }

        $brand = Brand::create([
            'name' => 'Multi Store',
            'slug' => 'multi-store',
            'status' => 'active',
        ]);

        $this->service->syncBrandToUrlRewrite($brand);

        $rewriteCount = UrlRewrite::where('entity_type', UrlRewrite::ENTITY_BRAND)
            ->where('entity_id', $brand->id)
            ->where('redirect_type', UrlRewrite::REDIRECT_NONE)
            ->count();

        $this->assertSame($storeCount, $rewriteCount);
    }
}
